<?php
declare(strict_types=1);

namespace Survey\Access;

use Survey\Audit\AuditService;
use Survey\Http\ApiException;
use Survey\Security\Crypto;
use Survey\Security\SessionManager;
use Survey\Storage\AtomicJsonWriter;
use Survey\Storage\Paths;
use Survey\Survey\SurveyRepository;

final class AccessService
{
    public function __construct(
        private readonly Paths $paths,
        private readonly AtomicJsonWriter $writer,
        private readonly Crypto $crypto,
        private readonly SessionManager $sessions,
        private readonly SurveyRepository $surveys,
        private readonly AuditService $audit,
    ) {}

    public function verify(string $slug,string $token,string $password): array
    {
        if(strlen($token)<32 || strlen($password)<8) throw new ApiException(401,'ACCESS_INVALID','Zugangsdaten sind ungültig.');
        $survey=$this->surveys->bySlug($slug);
        if(($survey['state']??'')!=='published') throw new ApiException(404,'SURVEY_NOT_FOUND','Umfrage nicht gefunden.');
        $runtime=$this->surveys->runtimeStatus($survey);
        if($runtime==='scheduled') throw new ApiException(409,'SURVEY_SCHEDULED','Die Umfrage hat noch nicht begonnen.');
        if($runtime==='expired') throw new ApiException(410,'SURVEY_EXPIRED',(string)($survey['texts']['expired']??'Die Umfrage ist beendet.'));
        $hmac=$this->crypto->tokenVerifier($token);
        $path=$this->paths->entitlementDir((string)$survey['id']).'/'.$hmac.'.json';
        if(!is_file($path)){$this->fakePasswordVerify($password);throw new ApiException(401,'ACCESS_INVALID','Zugangsdaten sind ungültig.');}
        $e=$this->writer->read($path);
        if(!password_verify($password,(string)($e['passwordHash']??''))) throw new ApiException(401,'ACCESS_INVALID','Zugangsdaten sind ungültig.');
        if(($survey['mode']??'')==='anonymous' && ($e['consumed']??false)) throw new ApiException(409,'ACCESS_CONSUMED',(string)($survey['texts']['alreadyCompleted']??'Bereits abgeschlossen.'));
        if(($survey['mode']??'')==='personal' && ($e['status']??'')==='completed') throw new ApiException(409,'ACCESS_CONSUMED',(string)($survey['texts']['alreadyCompleted']??'Bereits abgeschlossen.'));

        if(($survey['mode']??'')==='personal' && ($e['status']??'not_started')==='not_started'){
            $e['status']='started'; $this->writer->write($path,$e); $this->audit->log($survey,'PARTICIPANT_STARTED',['participantId'=>$e['participantId']??null]);
        }
        $payload=['surveyId'=>$survey['id'],'slug'=>$survey['slug'],'mode'=>$survey['mode'],'entitlementKey'=>$hmac];
        if(isset($e['participantId']))$payload['participantId']=$e['participantId'];
        $this->sessions->participantLogin($payload);
        return ['ok'=>true,'mode'=>$survey['mode'],'runtimeStatus'=>$runtime,'surveyId'=>$survey['id']];
    }

    public function entitlementPath(string $surveyId,string $key): string
    {
        return $this->paths->entitlementDir($surveyId).'/'.$this->paths->safeId($key).'.json';
    }

    public function current(): array { return $this->sessions->participant(); }

    private function fakePasswordVerify(string $password): void
    {
        static $hash=null; $hash??=password_hash('invalid-placeholder',PASSWORD_DEFAULT); password_verify($password,$hash);
    }
}
