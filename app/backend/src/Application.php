<?php
declare(strict_types=1);

namespace Survey;

use Survey\Access\AccessService;
use Survey\Http\ApiException;
use Survey\Http\Request;
use Survey\Http\Response;
use Survey\Maintenance\RetentionService;
use Survey\Outbox\OutboxService;
use Survey\Participant\ParticipantService;
use Survey\Report\ReportService;
use Survey\Response\ResponseService;
use Survey\Security\SessionManager;
use Survey\Survey\SurveyRepository;
use Survey\Survey\SurveyValidator;

final class Application
{
    public function __construct(
        private readonly Config $config,
        private readonly SessionManager $sessions,
        private readonly SurveyRepository $surveys,
        private readonly SurveyValidator $validator,
        private readonly ParticipantService $participants,
        private readonly OutboxService $outbox,
        private readonly AccessService $access,
        private readonly ResponseService $responses,
        private readonly ReportService $reports,
        private readonly RetentionService $retention,
    ) {}

    public function run(): never
    {
        $this->securityHeaders();
        if ($this->config->requireHttps && !$this->isHttps()) Response::json(['error'=>['code'=>'HTTPS_REQUIRED','message'=>'HTTPS ist erforderlich.','requestId'=>$this->requestId()]],426);
        $request=new Request();
        try{$this->dispatch($request);}catch(ApiException $e){Response::json(['error'=>['code'=>$e->errorCode,'message'=>$e->getMessage(),'details'=>$e->details?:null,'requestId'=>$this->requestId()]],$e->status);}catch(\Throwable $e){error_log('[survey] '.$e::class.': '.$e->getMessage());Response::json(['error'=>['code'=>'INTERNAL_ERROR','message'=>'Interner Serverfehler.','requestId'=>$this->requestId()]],500);}
    }

    private function dispatch(Request $r): never
    {
        if($r->method==='GET'&&$r->path==='/api/health')Response::json(['ok'=>true,'service'=>'survey-system','time'=>(new \DateTimeImmutable('now'))->format(DATE_ATOM)]);

        if($r->method==='POST'&&$r->path==='/api/admin/login'){$b=$r->json();$csrf=$this->sessions->login((string)($b['username']??''),(string)($b['password']??''));Response::json(['authenticated'=>true,'csrfToken'=>$csrf]);}
        if($r->method==='GET'&&$r->path==='/api/admin/session'){try{$this->sessions->requireAdmin();Response::json(['authenticated'=>true,'csrfToken'=>$this->sessions->csrf()]);}catch(ApiException){Response::json(['authenticated'=>false]);}}
        if($r->method==='POST'&&$r->path==='/api/admin/logout'){$this->sessions->requireCsrf();$this->sessions->logout();Response::json(['authenticated'=>false]);}

        if(str_starts_with($r->path,'/api/admin/')){$this->sessions->requireAdmin();if(in_array($r->method,['POST','PUT','PATCH','DELETE'],true))$this->sessions->requireCsrf();$this->dispatchAdmin($r);}
        if(str_starts_with($r->path,'/api/public/'))$this->dispatchPublic($r);
        throw new ApiException(404,'ROUTE_NOT_FOUND','API-Endpunkt nicht gefunden.');
    }

    private function dispatchAdmin(Request $r): never
    {
        if($r->method==='GET'&&$r->path==='/api/admin/surveys')Response::json(['surveys'=>$this->surveys->list()]);
        if($r->method==='POST'&&$r->path==='/api/admin/surveys')Response::json(['survey'=>$this->surveys->create($r->json())],201);

        if(preg_match('#^/api/admin/surveys/([^/]+)$#',$r->path,$m)){
            if($r->method==='GET')Response::json(['survey'=>$this->surveys->get($m[1])]);
            if($r->method==='PUT')Response::json(['survey'=>$this->surveys->save($m[1],$r->json())]);
        }
        if(preg_match('#^/api/admin/surveys/([^/]+)/validate$#',$r->path,$m)&&$r->method==='POST')Response::json($this->validator->validate($this->surveys->get($m[1],false)));
        if(preg_match('#^/api/admin/surveys/([^/]+)/publish$#',$r->path,$m)&&$r->method==='POST')Response::json(['survey'=>$this->surveys->publish($m[1])]);
        if(preg_match('#^/api/admin/surveys/([^/]+)/duplicate$#',$r->path,$m)&&$r->method==='POST')Response::json(['survey'=>$this->surveys->duplicate($m[1])],201);
        if(preg_match('#^/api/admin/surveys/([^/]+)/preview$#',$r->path,$m)&&$r->method==='GET')Response::json(['survey'=>$this->surveys->get($m[1],false),'preview'=>true]);

        if(preg_match('#^/api/admin/surveys/([^/]+)/participants$#',$r->path,$m)){$survey=$this->surveys->get($m[1],false);if($r->method==='GET')Response::json(['participants'=>$this->participants->list($survey)]);if($r->method==='POST')Response::json(['participant'=>$this->participants->add($survey,$r->json())],201);}
        if(preg_match('#^/api/admin/surveys/([^/]+)/participants/import/validate$#',$r->path,$m)&&$r->method==='POST'){$survey=$this->surveys->get($m[1],false);$b=$r->json();Response::json($this->participants->importRows($survey,(array)($b['rows']??[]),false));}
        if(preg_match('#^/api/admin/surveys/([^/]+)/participants/import$#',$r->path,$m)&&$r->method==='POST'){$survey=$this->surveys->get($m[1],false);$b=$r->json();Response::json($this->participants->importRows($survey,(array)($b['rows']??[]),true),201);}

        if(preg_match('#^/api/admin/surveys/([^/]+)/outbox$#',$r->path,$m)&&$r->method==='GET'){$survey=$this->surveys->get($m[1],false);Response::json(['files'=>$this->outbox->list($survey)]);}
        if(preg_match('#^/api/admin/surveys/([^/]+)/outbox/invitations$#',$r->path,$m)&&$r->method==='POST'){$survey=$this->surveys->get($m[1]);Response::json(['files'=>$this->outbox->invitations($survey)]);}
        if(preg_match('#^/api/admin/surveys/([^/]+)/outbox/reminders$#',$r->path,$m)&&$r->method==='POST'){$survey=$this->surveys->get($m[1]);$b=$r->json();Response::json(['files'=>$this->outbox->reminders($survey,(string)($b['scope']??'all'))]);}
        if(preg_match('#^/api/admin/surveys/([^/]+)/outbox/thanks$#',$r->path,$m)&&$r->method==='POST'){$survey=$this->surveys->get($m[1]);Response::json(['files'=>$this->outbox->thanks($survey)]);}

        if(preg_match('#^/api/admin/surveys/([^/]+)/progress$#',$r->path,$m)&&$r->method==='GET'){$survey=$this->surveys->get($m[1]);Response::json($this->responses->progress($survey));}
        if(preg_match('#^/api/admin/surveys/([^/]+)/results/calculate$#',$r->path,$m)&&$r->method==='POST'){$survey=$this->surveys->get($m[1]);Response::json(['report'=>$this->reports->calculate($survey)]);}
        if(preg_match('#^/api/admin/surveys/([^/]+)/results/latest$#',$r->path,$m)&&$r->method==='GET'){$survey=$this->surveys->get($m[1]);Response::json(['report'=>$this->reports->latest($survey)]);}
        if(preg_match('#^/api/admin/surveys/([^/]+)/reports$#',$r->path,$m)&&$r->method==='POST'){$survey=$this->surveys->get($m[1]);$b=$r->json();Response::json(['files'=>$this->reports->render($survey,(array)($b['formats']??[]))]);}
        if(preg_match('#^/api/admin/surveys/([^/]+)/reports/([^/]+)/(json|md|xml|html)$#',$r->path,$m)&&$r->method==='GET'){$survey=$this->surveys->get($m[1]);$f=$this->reports->download($survey,$m[2],$m[3]);Response::file($f['path'],$f['contentType'],$f['name']);}

        if($r->path==='/api/admin/maintenance/retention'&&$r->method==='GET'){$surveys=[];foreach($this->surveys->list() as $s)$surveys[]=$this->surveys->get($s['id']);Response::json(['actions'=>$this->retention->due($surveys)]);}
        if($r->path==='/api/admin/maintenance/retention/run'&&$r->method==='POST'){$surveys=[];foreach($this->surveys->list() as $s)$surveys[]=$this->surveys->get($s['id']);$due=$this->retention->due($surveys);Response::json(['deleted'=>$this->retention->run($due)]);}
        throw new ApiException(404,'ROUTE_NOT_FOUND','Admin-Endpunkt nicht gefunden.');
    }

    private function dispatchPublic(Request $r): never
    {
        if(preg_match('#^/api/public/surveys/([^/]+)$#',$r->path,$m)&&$r->method==='GET'){$s=$this->surveys->bySlug($m[1]);$runtime=$this->surveys->runtimeStatus($s);Response::json(['survey'=>$this->publicSurvey($s),'runtimeStatus'=>$runtime]);}
        if($r->path==='/api/public/access/verify'&&$r->method==='POST'){$b=$r->json();Response::json($this->access->verify((string)($b['surveySlug']??''),(string)($b['token']??''),(string)($b['password']??'')));}
        if($r->path==='/api/public/session'&&$r->method==='GET'){$p=$this->access->current();Response::json(['active'=>true,'surveyId'=>$p['surveyId'],'mode'=>$p['mode'],'slug'=>$p['slug']]);}
        if($r->path==='/api/public/response/draft'&&$r->method==='GET')Response::json(['draft'=>$this->responses->loadDraft()]);
        if($r->path==='/api/public/response/draft'&&$r->method==='PUT')Response::json($this->responses->saveDraft($r->json()));
        if($r->path==='/api/public/response/final'&&$r->method==='POST')Response::json($this->responses->final($r->json()));
        throw new ApiException(404,'ROUTE_NOT_FOUND','Public-Endpunkt nicht gefunden.');
    }

    private function publicSurvey(array $s): array
    {
        $keys=['schemaVersion','id','slug','mode','title','description','startAt','expiresAt','privacy','methodology','sections','questions','logic','texts'];$out=[];foreach($keys as $k)$out[$k]=$s[$k]??null;return $out;
    }
    private function securityHeaders(): void{header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header('Permissions-Policy: camera=(), microphone=(), geolocation=()');header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; font-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");}
    private function isHttps(): bool{return ($_SERVER['HTTPS']??'')==='on'||($_SERVER['SERVER_PORT']??'')==='443';}
    private function requestId(): string{return 'req_'.substr(bin2hex(random_bytes(8)),0,12);}
}
