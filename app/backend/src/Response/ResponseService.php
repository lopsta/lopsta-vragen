<?php
declare(strict_types=1);

namespace Survey\Response;

use Survey\Access\AccessService;
use Survey\Audit\AuditService;
use Survey\Http\ApiException;
use Survey\Security\Crypto;
use Survey\Storage\AtomicJsonWriter;
use Survey\Storage\Paths;
use Survey\Support\Util;
use Survey\Survey\LogicEvaluator;
use Survey\Survey\SurveyRepository;
use Survey\Survey\SurveyValidator;

final class ResponseService
{
    public function __construct(
        private readonly Paths $paths,
        private readonly AtomicJsonWriter $writer,
        private readonly SurveyRepository $surveys,
        private readonly SurveyValidator $validator,
        private readonly LogicEvaluator $logic,
        private readonly AccessService $access,
        private readonly Crypto $crypto,
        private readonly AuditService $audit,
    ) {}

    public function loadDraft(): array
    {
        $session=$this->access->current();
        if(($session['mode']??'')!=='personal')throw new ApiException(405,'DRAFT_ANONYMOUS_FORBIDDEN','Anonyme Zwischenstände werden ausschließlich lokal gespeichert.');
        $path=$this->paths->responseDir((string)$session['surveyId']).'/'.$this->paths->safeId((string)$session['participantId']).'.json';
        if(!is_file($path))return ['state'=>'empty','answers'=>new \stdClass(),'comments'=>new \stdClass(),'presentationSeed'=>bin2hex(random_bytes(12)),'currentSectionId'=>null];
        $data=$this->writer->read($path);
        if(($data['state']??'')==='final')throw new ApiException(409,'ACCESS_CONSUMED','Die Befragung wurde bereits abgeschlossen.');
        return $data;
    }

    public function saveDraft(array $input): array
    {
        $session=$this->access->current();
        if(($session['mode']??'')!=='personal')throw new ApiException(405,'DRAFT_ANONYMOUS_FORBIDDEN','Anonyme Zwischenstände werden ausschließlich lokal gespeichert.');
        $survey=$this->surveys->get((string)$session['surveyId']);
        $this->assertOpen($survey);
        $answers=(array)($input['answers']??[]);$comments=(array)($input['comments']??[]);
        [$answers,$comments]=$this->sanitizeVisible($survey,$answers,$comments);
        $errors=$this->validator->validateAnswers($survey,$answers,$comments,$this->logic);
        // Drafts may be incomplete; only type errors should block. Required-field errors are ignored here.
        $errors=array_filter($errors,static fn($m)=>!str_contains((string)$m,'muss beantwortet')&&!str_contains((string)$m,'alle Matrixzeilen')&&!str_contains((string)$m,'alle Elemente'));
        if($errors)throw new ApiException(422,'ANSWER_INVALID','Zwischenstand enthält ungültige Antworten.',['fields'=>$errors]);
        $payload=['schemaVersion'=>'1.0','surveyId'=>$survey['id'],'mode'=>'personal','state'=>'draft','participantId'=>$session['participantId'],'answers'=>$answers,'comments'=>$comments,'presentationSeed'=>(string)($input['presentationSeed']??bin2hex(random_bytes(12))),'currentSectionId'=>$input['currentSectionId']??null,'updatedAt'=>Util::now(),'completedAt'=>null];
        $this->writer->write($this->paths->responseDir((string)$survey['id']).'/'.$this->paths->safeId((string)$session['participantId']).'.json',$payload);
        return ['saved'=>true,'updatedAt'=>$payload['updatedAt']];
    }

    public function final(array $input): array
    {
        $session=$this->access->current();$survey=$this->surveys->get((string)$session['surveyId']);$this->assertOpen($survey);
        $answers=(array)($input['answers']??[]);$comments=(array)($input['comments']??[]);
        [$answers,$comments]=$this->sanitizeVisible($survey,$answers,$comments);
        $errors=$this->validator->validateAnswers($survey,$answers,$comments,$this->logic);
        if($errors)throw new ApiException(422,'ANSWER_INVALID','Antworten sind nicht vollständig oder ungültig.',['fields'=>$errors]);
        return $survey['mode']==='anonymous'?$this->finalAnonymous($survey,$session,$answers,$comments):$this->finalPersonal($survey,$session,$answers,$comments,$input);
    }

    public function finalResponses(array $survey): array
    {
        $out=[];foreach(glob($this->paths->responseDir((string)$survey['id']).'/*.json')?:[] as $file){$r=$this->writer->read($file);if(($r['state']??'')==='final')$out[]=$r;}return $out;
    }

    public function progress(array $survey): array
    {
        $participants=count(glob($this->paths->participantDir((string)$survey['id']).'/*.json')?:[]);
        if($survey['mode']==='anonymous'){
            $completed=count($this->finalResponses($survey));
            return ['invited'=>$participants,'completed'=>$completed,'responseRate'=>$participants?($completed/$participants):0.0];
        }
        $counts=['notStarted'=>0,'started'=>0,'completed'=>0];
        foreach(glob($this->paths->entitlementDir((string)$survey['id']).'/*.json')?:[] as $file){$e=$this->writer->read($file);$s=$e['status']??'not_started';if($s==='not_started')$counts['notStarted']++;elseif($s==='started')$counts['started']++;elseif($s==='completed')$counts['completed']++;}
        $invited=array_sum($counts);
        return ['invited'=>$invited]+$counts+['responseRate'=>$invited?($counts['completed']/$invited):0.0];
    }

    public function recoverAnonymousTransactions(): array
    {
        $recovered=[];
        foreach(glob($this->paths->transactionDir().'/*.txn')?:[] as $file){
            try{$payload=$this->crypto->decryptJournal((string)file_get_contents($file));$responsePath=(string)($payload['responsePath']??'');$entitlementPath=(string)($payload['entitlementPath']??'');if($responsePath===''||$entitlementPath==='')throw new \RuntimeException('Journal unvollständig');
                if(is_file($responsePath)&&is_file($entitlementPath)){$e=$this->writer->read($entitlementPath);if(!($e['consumed']??false)){$e['consumed']=true;$this->writer->write($entitlementPath,$e);} $recovered[]=basename($file);@unlink($file);}
                elseif(!is_file($responsePath)){@unlink($file);} // Commit had not reached the durable response write.
            }catch(\Throwable){ /* Leave unreadable journal for administrator intervention. */ }
        }
        return $recovered;
    }

    private function finalAnonymous(array $survey,array $session,array $answers,array $comments): array
    {
        $entitlementPath=$this->access->entitlementPath((string)$survey['id'],(string)$session['entitlementKey']);
        $lockPath=$this->paths->lockFile('anonymous-final-'.$survey['id'].'-'.$session['entitlementKey']);$lock=fopen($lockPath,'c+');
        if($lock===false||!flock($lock,LOCK_EX))throw new ApiException(503,'COMMIT_LOCK_FAILED','Finalisierung konnte nicht gesperrt werden.');
        try{
            $e=$this->writer->read($entitlementPath);if($e['consumed']??false)throw new ApiException(409,'ACCESS_CONSUMED',(string)($survey['texts']['alreadyCompleted']??'Bereits abgeschlossen.'));
            $responseId='r-'.bin2hex(random_bytes(18));$responsePath=$this->paths->responseDir((string)$survey['id']).'/'.$responseId.'.json';
            $payload=['schemaVersion'=>'1.0','surveyId'=>$survey['id'],'mode'=>'anonymous','state'=>'final','responseId'=>$responseId,'answers'=>$answers,'comments'=>$comments];
            $journal=$this->paths->transactionDir().'/anon-'.bin2hex(random_bytes(12)).'.txn';
            file_put_contents($journal,$this->crypto->encryptJournal(['responsePath'=>$responsePath,'entitlementPath'=>$entitlementPath]),LOCK_EX);@chmod($journal,0660);
            $this->writer->write($responsePath,$payload,true);
            $e['consumed']=true;$this->writer->write($entitlementPath,$e);
            @unlink($journal);
            return ['completed'=>true];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }

    private function finalPersonal(array $survey,array $session,array $answers,array $comments,array $input): array
    {
        $entitlementPath=$this->access->entitlementPath((string)$survey['id'],(string)$session['entitlementKey']);$e=$this->writer->read($entitlementPath);
        if(($e['status']??'')==='completed')throw new ApiException(409,'ACCESS_CONSUMED',(string)($survey['texts']['alreadyCompleted']??'Bereits abgeschlossen.'));
        $path=$this->paths->responseDir((string)$survey['id']).'/'.$this->paths->safeId((string)$session['participantId']).'.json';
        $payload=['schemaVersion'=>'1.0','surveyId'=>$survey['id'],'mode'=>'personal','state'=>'final','participantId'=>$session['participantId'],'answers'=>$answers,'comments'=>$comments,'presentationSeed'=>(string)($input['presentationSeed']??bin2hex(random_bytes(12))),'currentSectionId'=>null,'updatedAt'=>Util::now(),'completedAt'=>Util::now()];
        $this->writer->write($path,$payload);$e['status']='completed';$this->writer->write($entitlementPath,$e);$this->audit->log($survey,'PARTICIPANT_COMPLETED',['participantId'=>$session['participantId']]);return ['completed'=>true];
    }

    private function sanitizeVisible(array $survey,array $answers,array $comments): array
    {
        $visibleSections=[];
        foreach(($survey['sections']??[]) as $section){
            if($this->logic->isVisible('section',(string)$section['id'],$survey,$answers))$visibleSections[(string)$section['id']]=true;
        }
        $questionSection=[];foreach(($survey['sections']??[]) as $section)foreach(($section['questionIds']??[]) as $qid)$questionSection[(string)$qid]=(string)$section['id'];
        $cleanAnswers=[];$cleanComments=[];
        foreach(($survey['questions']??[]) as $q){$id=(string)$q['id'];$sid=$questionSection[$id]??null;if($sid!==null&&!isset($visibleSections[$sid]))continue;if(!$this->logic->isVisible('question',$id,$survey,$answers))continue;if(array_key_exists($id,$answers))$cleanAnswers[$id]=$answers[$id];if(array_key_exists($id,$comments))$cleanComments[$id]=$comments[$id];}
        return [$cleanAnswers,$cleanComments];
    }

    private function assertOpen(array $survey): void
    {
        if(($survey['state']??'')!=='published')throw new ApiException(409,'SURVEY_NOT_PUBLISHED','Umfrage ist nicht veröffentlicht.');$s=$this->surveys->runtimeStatus($survey);if($s==='scheduled')throw new ApiException(409,'SURVEY_SCHEDULED','Umfrage hat noch nicht begonnen.');if($s==='expired')throw new ApiException(410,'SURVEY_EXPIRED',(string)($survey['texts']['expired']??'Umfrage ist beendet.'));
    }
}
