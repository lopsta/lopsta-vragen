<?php
declare(strict_types=1);

$services=require dirname(__DIR__).'/backend/bootstrap.php';$fail=0;
function ok(bool $v,string $label): void{global $fail;echo ($v?'PASS':'FAIL')."  {$label}\n";if(!$v)$fail++;}
$surveys=$services['surveys']->list();ok(count($surveys)>=3,'mindestens drei Surveys vorhanden');
foreach($surveys as $summary){$s=$services['surveys']->get($summary['id']);$v=$services['validator']->validate($s);ok(count($v['errors'])===0,'Survey valide: '.$s['id']);ok($services['surveys']->runtimeStatus($s)==='open','Survey offen: '.$s['id']);$p=$services['responses']->progress($s);ok(array_key_exists('completed',$p),'Progress verfügbar: '.$s['id']);if($s['mode']==='anonymous'){ok(!array_key_exists('started',$p)&&!array_key_exists('notStarted',$p),'anonymer Progress ohne Individualstatus');}}
$anonSummary=array_values(array_filter($surveys,fn($s)=>$s['id']==='survey-anon-2026'))[0]??null;if($anonSummary){$s=$services['surveys']->get($anonSummary['id']);$parts=$services['participants']->list($s);ok(count($parts)===20,'20 anonyme Demoteilnehmer');ok(!isset($parts[0]['status']),'anonyme Teilnehmerliste ohne Status');}
$personalSummary=array_values(array_filter($surveys,fn($s)=>$s['id']==='survey-personal-2026'))[0]??null;if($personalSummary){$s=$services['surveys']->get($personalSummary['id']);$parts=$services['participants']->list($s);ok(count($parts)===8,'8 persönliche Demoteilnehmer');ok(isset($parts[0]['status']),'persönliche Teilnehmerliste mit Status');}
$fiveSummary=array_values(array_filter($surveys,fn($s)=>$s['id']==='survey-5x5-verteidigung'))[0]??null;ok($fiveSummary!==null,'5X5-Verteidigung vorhanden');if($fiveSummary){$s=$services['surveys']->get($fiveSummary['id']);$parts=$services['participants']->list($s);ok(($s['mode']??'')==='anonymous','5X5-Verteidigung anonym');ok(count($parts)===3,'drei 5X5-Dummy-Teilnehmer');ok(!isset($parts[0]['status']),'5X5-Teilnehmerliste ohne Individualstatus');$core=array_values(array_filter($s['questions']??[],fn($q)=>preg_match('/^q(?:0[1-9]|1[0-9]|2[0-5])$/',(string)($q['id']??''))));ok(count($core)===25,'5X5 enthält genau 25 Kernfragen');}
exit($fail?1:0);
