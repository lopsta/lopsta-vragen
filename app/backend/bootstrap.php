<?php
declare(strict_types=1);

$base=__DIR__;
spl_autoload_register(static function(string $class) use($base): void {
    $prefix='Survey\\';if(!str_starts_with($class,$prefix))return;$relative=substr($class,strlen($prefix));$file=$base.'/src/'.str_replace('\\','/',$relative).'.php';if(is_file($file))require_once $file;
});

use Survey\Access\AccessService;
use Survey\Audit\AuditService;
use Survey\Config;
use Survey\Maintenance\RetentionService;
use Survey\Outbox\OutboxService;
use Survey\Participant\ParticipantService;
use Survey\Report\ReportService;
use Survey\Response\ResponseService;
use Survey\Security\Crypto;
use Survey\Security\SessionManager;
use Survey\Statistics\StatisticsService;
use Survey\Storage\AtomicJsonWriter;
use Survey\Storage\Paths;
use Survey\Survey\LogicEvaluator;
use Survey\Survey\SurveyRepository;
use Survey\Survey\SurveyValidator;

$config=Config::fromEnvironment();$paths=new Paths($config);$paths->ensureRoot();$writer=new AtomicJsonWriter();$sessions=new SessionManager($config,$paths,$writer);$crypto=new Crypto($config);$validator=new SurveyValidator();$logic=new LogicEvaluator();$surveys=new SurveyRepository($paths,$writer,$validator);$audit=new AuditService($paths);$participants=new ParticipantService($paths,$writer,$audit);$access=new AccessService($paths,$writer,$crypto,$sessions,$surveys,$audit);$outbox=new OutboxService($config,$paths,$writer,$crypto,$participants,$audit);$responses=new ResponseService($paths,$writer,$surveys,$validator,$logic,$access,$crypto,$audit);$statistics=new StatisticsService();$reports=new ReportService($paths,$writer,$surveys,$responses,$statistics,$audit);$retention=new RetentionService($paths);

return compact('config','paths','writer','sessions','crypto','validator','logic','surveys','audit','participants','access','outbox','responses','statistics','reports','retention');
