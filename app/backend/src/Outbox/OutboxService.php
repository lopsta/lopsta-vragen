<?php
declare(strict_types=1);

namespace Survey\Outbox;

use Survey\Audit\AuditService;
use Survey\Config;
use Survey\Http\ApiException;
use Survey\Participant\ParticipantService;
use Survey\Security\Crypto;
use Survey\Storage\AtomicJsonWriter;
use Survey\Storage\Paths;
use Survey\Support\Util;

final class OutboxService
{
    public function __construct(private readonly Config $config,private readonly Paths $paths,private readonly AtomicJsonWriter $writer,private readonly Crypto $crypto,private readonly ParticipantService $participants,private readonly AuditService $audit){}

    public function invitations(array $survey): array
    {
        $result=[];
        foreach($this->participants->list($survey) as $p){
            unset($p['status']);
            $file=$this->paths->outboxDir((string)$survey['id'],'invitations').'/'.$p['participantId'].'.md';
            if(is_file($file)){$result[]=['participantId'=>$p['participantId'],'file'=>basename($file),'existing'=>true];continue;}
            $token=$this->crypto->invitationToken();$password=$this->crypto->invitationPassword();$key=$this->crypto->tokenVerifier($token);
            $ent=['schemaVersion'=>'1.0','surveyId'=>$survey['id'],'mode'=>$survey['mode'],'passwordHash'=>password_hash($password,PASSWORD_DEFAULT)];
            if($survey['mode']==='anonymous')$ent['consumed']=false;else{$ent['participantId']=$p['participantId'];$ent['status']='not_started';}
            $this->writer->write($this->paths->entitlementDir((string)$survey['id']).'/'.$key.'.json',$ent,true);
            $inviteUrl=$this->config->baseUrl.'/s/'.$survey['slug'].'/join#t='.$token;
            $vars=$this->vars($survey,$p,$inviteUrl,$password);
            $body=$this->render((string)$survey['texts']['invitation'],$vars);
            $yaml=$this->yaml(['type'=>'invitation','surveyId'=>$survey['id'],'participantId'=>$p['participantId'],'email'=>$p['email'],'generatedAt'=>Util::now(),'inviteUrl'=>$inviteUrl,'password'=>$password]);
            $this->writeMarkdown($file,$yaml.$body."\n");
            $result[]=['participantId'=>$p['participantId'],'file'=>basename($file),'existing'=>false];
        }
        $this->audit->log($survey,'INVITATIONS_GENERATED',['count'=>count($result)]);
        return $result;
    }

    public function reminders(array $survey,string $scope): array
    {
        if($survey['mode']==='anonymous' && $scope!=='all')throw new ApiException(400,'ANONYMOUS_STATUS_FILTER_FORBIDDEN','Bei anonymen Umfragen sind personenbezogene Statusfilter unzulässig.');
        if(!in_array($scope,['all','not_started','started','not_completed'],true))throw new ApiException(400,'REMINDER_SCOPE_INVALID','Ungültiger Reminder-Scope.');
        $result=[];
        foreach($this->participants->list($survey) as $p){
            $status=$p['status']??null;
            if($survey['mode']==='personal' && !$this->statusMatches($status,$scope))continue;
            $inviteFile=$this->paths->outboxDir((string)$survey['id'],'invitations').'/'.$p['participantId'].'.md';
            if(!is_file($inviteFile))continue;
            $secret=$this->frontmatter($inviteFile);
            $vars=$this->vars($survey,$p,(string)($secret['inviteUrl']??''),(string)($secret['password']??''));
            $body=$this->render((string)$survey['texts']['reminder'],$vars);
            $file=$this->paths->outboxDir((string)$survey['id'],'reminders').'/'.date('Ymd-His').'-'.$p['participantId'].'.md';
            $this->writeMarkdown($file,$this->yaml(['type'=>'reminder','surveyId'=>$survey['id'],'participantId'=>$p['participantId'],'email'=>$p['email'],'generatedAt'=>Util::now(),'inviteUrl'=>$secret['inviteUrl']??'','password'=>$secret['password']??'']).$body."\n");
            $result[]=['participantId'=>$p['participantId'],'file'=>basename($file)];
        }
        $this->audit->log($survey,'REMINDERS_GENERATED',['scope'=>$scope,'count'=>count($result)]);
        return $result;
    }

    public function thanks(array $survey): array
    {
        if($survey['mode']!=='personal')throw new ApiException(400,'THANKS_ANONYMOUS_FORBIDDEN','Danksagungs-E-Mails sind nur bei persönlichen Umfragen vorgesehen.');
        $tpl=$survey['texts']['personalThanksEmail']??null;if(!$tpl)return [];$result=[];
        foreach($this->participants->list($survey) as $p){if(($p['status']??'')!=='completed')continue;$file=$this->paths->outboxDir((string)$survey['id'],'thanks').'/'.$p['participantId'].'.md';if(is_file($file))continue;$vars=$this->vars($survey,$p,'','');$this->writeMarkdown($file,$this->yaml(['type'=>'thanks','surveyId'=>$survey['id'],'participantId'=>$p['participantId'],'email'=>$p['email'],'generatedAt'=>Util::now()]).$this->render((string)$tpl,$vars)."\n");$result[]=['participantId'=>$p['participantId'],'file'=>basename($file)];}
        $this->audit->log($survey,'THANKS_GENERATED',['count'=>count($result)]);return $result;
    }

    public function list(array $survey): array
    {
        $out=[];foreach(['invitations','reminders','thanks'] as $kind){foreach(glob($this->paths->outboxDir((string)$survey['id'],$kind).'/*.md')?:[] as $file)$out[]=['kind'=>$kind,'file'=>basename($file),'size'=>filesize($file),'modifiedAt'=>date(DATE_ATOM,filemtime($file))];}return $out;
    }

    private function vars(array $survey,array $p,string $url,string $password): array
    {
        $salutation=trim(((string)($p['title']??'')) . ' ' . ((string)($p['firstName']??'')) . ' ' . ((string)($p['lastName']??'')));
        return ['salutation'=>$salutation?:'Teilnehmer/in','surveyTitle'=>$survey['title'],'expiresAt'=>$survey['expiresAt'],'inviteUrl'=>$url,'password'=>$password,'firstName'=>$p['firstName']??'','lastName'=>$p['lastName']??'','title'=>$p['title']??''];
    }
    private function render(string $template,array $vars): string{foreach($vars as $k=>$v)$template=str_replace('{{'.$k.'}}',(string)$v,$template);return $template;}
    private function yaml(array $data): string{$lines=['---'];foreach($data as $k=>$v)$lines[]=$k.': '.json_encode((string)$v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$lines[]='---';$lines[]='';return implode("\n",$lines);}
    private function writeMarkdown(string $file,string $content): void{$dir=dirname($file);if(!is_dir($dir))mkdir($dir,0770,true);$tmp=tempnam($dir,'.tmp-');file_put_contents($tmp,$content,LOCK_EX);chmod($tmp,0660);rename($tmp,$file);}
    private function frontmatter(string $file): array{$raw=(string)file_get_contents($file);$out=[];if(preg_match('/^---\R(.*?)\R---\R/s',$raw,$m)){foreach(preg_split('/\R/',$m[1]) as $line){[$k,$v]=array_pad(explode(':',$line,2),2,'');$k=trim($k);$v=trim($v);if($k!==''){$decoded=json_decode($v,true);$out[$k]=is_string($decoded)?$decoded:trim($v,'"');}}}return $out;}
    private function statusMatches(?string $status,string $scope): bool{return $scope==='all'||$scope==='not_completed'&&$status!=='completed'||$scope===$status;}
}
