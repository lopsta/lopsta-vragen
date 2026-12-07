<?php
declare(strict_types=1);

namespace Survey\Participant;

use Survey\Audit\AuditService;
use Survey\Http\ApiException;
use Survey\Storage\AtomicJsonWriter;
use Survey\Storage\Paths;
use Survey\Support\Util;

final class ParticipantService
{
    public function __construct(private readonly Paths $paths, private readonly AtomicJsonWriter $writer, private readonly AuditService $audit) {}

    public function list(array $survey): array
    {
        $dir = $this->paths->participantDir((string)$survey['id']);
        $items=[];
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            $p=$this->writer->read($file);
            if (($survey['mode'] ?? '') === 'personal') $p['status']=$this->personalStatus((string)$survey['id'],(string)$p['participantId']);
            $items[]=$p;
        }
        usort($items, static fn($a,$b)=>strcasecmp(($a['lastName']??'').($a['firstName']??''),($b['lastName']??'').($b['firstName']??'')));
        return $items;
    }

    public function add(array $survey, array $input): array
    {
        $this->validate($survey,$input);
        $existing=$this->list($survey);
        foreach($existing as $p) if(strcasecmp((string)$p['email'],(string)$input['email'])===0) throw new ApiException(409,'PARTICIPANT_DUPLICATE','E-Mail-Adresse ist bereits vorhanden.');
        $participantId='p-' . bin2hex(random_bytes(8));
        $p=['schemaVersion'=>'1.0','surveyId'=>$survey['id'],'participantId'=>$participantId,'email'=>trim((string)$input['email']),'lastName'=>trim((string)$input['lastName']),'firstName'=>trim((string)$input['firstName']),'title'=>trim((string)($input['title']??'')),'customFields'=>(array)($input['customFields']??[])];
        $this->writer->write($this->paths->participantDir((string)$survey['id']).'/'.$participantId.'.json',$p,true);
        $this->audit->log($survey,'PARTICIPANT_CREATED',['participantId'=>$participantId]);
        return $p;
    }

    public function importRows(array $survey, array $rows, bool $commit): array
    {
        $errors=[];$normalized=[];$seen=[];
        foreach($this->list($survey) as $p) $seen[strtolower((string)$p['email'])]=true;
        foreach($rows as $i=>$row){
            try{
                if(!is_array($row)) throw new ApiException(422,'ROW_INVALID','Zeile ist ungültig.');
                $this->validate($survey,$row);
                $email=strtolower(trim((string)$row['email']));
                if(isset($seen[$email])) throw new ApiException(409,'PARTICIPANT_DUPLICATE','E-Mail-Adresse ist doppelt.');
                $seen[$email]=true;$normalized[]=$row;
            }catch(ApiException $e){$errors[]=['row'=>$i+1,'code'=>$e->errorCode,'message'=>$e->getMessage()];}
        }
        if($errors) return ['valid'=>false,'errors'=>$errors,'created'=>[]];
        $created=[];
        if($commit) foreach($normalized as $row) $created[]=$this->add($survey,$row);
        if($commit) $this->audit->log($survey,'PARTICIPANTS_IMPORTED',['count'=>count($created)]);
        return ['valid'=>true,'errors'=>[],'created'=>$created,'previewCount'=>count($normalized)];
    }

    public function get(string $surveyId,string $participantId): array
    {
        return $this->writer->read($this->paths->participantDir($surveyId).'/'.$this->paths->safeId($participantId).'.json');
    }

    private function validate(array $survey,array $input): void
    {
        foreach(['email','lastName','firstName'] as $f) if(trim((string)($input[$f]??''))==='') throw new ApiException(422,'PARTICIPANT_INVALID',"Pflichtfeld fehlt: {$f}");
        if(!filter_var($input['email']??'',FILTER_VALIDATE_EMAIL)) throw new ApiException(422,'EMAIL_INVALID','E-Mail-Adresse ist ungültig.');
        $custom=(array)($input['customFields']??[]);
        foreach(($survey['participantFields']??[]) as $field){
            $id=(string)$field['id']; if(in_array($id,['email','lastName','firstName','title'],true)) continue;
            if(($field['required']??false) && trim((string)($custom[$id]??''))==='') throw new ApiException(422,'PARTICIPANT_FIELD_REQUIRED','Teilnehmerfeld fehlt: '.$id);
        }
    }

    private function personalStatus(string $surveyId,string $participantId): string
    {
        foreach(glob($this->paths->entitlementDir($surveyId).'/*.json')?:[] as $file){$e=$this->writer->read($file);if(($e['participantId']??null)===$participantId)return (string)($e['status']??'not_started');}
        return 'not_invited';
    }
}
