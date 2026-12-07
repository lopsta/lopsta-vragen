<?php
declare(strict_types=1);

$root=dirname(__DIR__);$services=require $root.'/backend/bootstrap.php';
$surveys=$services['surveys'];$writer=$services['writer'];$paths=$services['paths'];$participants=$services['participants'];$outbox=$services['outbox'];

function installSurvey(string $source,array $services): array{
    $s=json_decode(file_get_contents($source),true,512,JSON_THROW_ON_ERROR);$now=new DateTimeImmutable('now');$s['startAt']=$now->modify('-1 day')->format(DATE_ATOM);$s['expiresAt']=$now->modify('+180 days')->setTime(18,0)->format(DATE_ATOM);$s['publishedAt']=$now->format(DATE_ATOM);
    $file=$services['paths']->surveyFile($s['id']);@mkdir(dirname($file),0770,true);$services['writer']->write($file,$s);file_put_contents($services['paths']->surveyDigestFile($s['id']),hash_file('sha256',$file)."\n",LOCK_EX);return $s;
}
$anon=installSurvey($root.'/testdata/survey-anon-2026.json',$services);$personal=installSurvey($root.'/testdata/survey-personal-2026.json',$services);

$names=[['Dr.','Anna','Adler'],['','Bernd','Berg'],['Prof. Dr.','Clara','Christ'],['','Daniel','Dorn'],['Dr.','Eva','Engel'],['','Felix','Falk'],['','Greta','Graf'],['Dr.','Hannes','Hahn'],['','Ida','Ivers'],['','Jonas','Jung'],['','Klara','Koch'],['Dr.','Lars','Lang'],['','Miriam','Meyer'],['','Nora','Neu'],['Prof.','Oliver','Ort'],['','Paula','Peters'],['','Ralf','Roth'],['','Sarah','Stein'],['Dr.','Theo','Thal'],['','Ulrike','Urban']];
foreach($names as $i=>[$title,$first,$last]){$participants->add($anon,['email'=>'anon'.sprintf('%02d',$i+1).'@example.test','lastName'=>$last,'firstName'=>$first,'title'=>$title,'customFields'=>[]]);}
foreach(array_slice($names,0,8) as $i=>[$title,$first,$last]){$participants->add($personal,['email'=>'personal'.sprintf('%02d',$i+1).'@example.test','lastName'=>$last,'firstName'=>$first,'title'=>$title,'customFields'=>['organization'=>'Testorganisation '.($i+1)]]);}
$anonInv=$outbox->invitations($anon);$personalInv=$outbox->invitations($personal);
$cred=$root.'/DEMO-CREDENTIALS.md';$text="# Demo-Zugangsdaten\n\nDiese Datei wird beim Seed erzeugt und ist nur für die Testinstallation bestimmt. Vor produktivem Einsatz löschen.\n\n## Anonyme Testumfrage\n\n";
foreach(array_slice(glob($paths->outboxDir($anon['id'],'invitations').'/*.md')?:[],0,3) as $f)$text.="### ".basename($f)."\n\n```text\n".file_get_contents($f)."```\n\n";
$text.="## Persönliche Testumfrage\n\n";foreach(array_slice(glob($paths->outboxDir($personal['id'],'invitations').'/*.md')?:[],0,3) as $f)$text.="### ".basename($f)."\n\n```text\n".file_get_contents($f)."```\n\n";
file_put_contents($cred,$text);echo "Demo installiert. Zugangsdaten: {$cred}\n";
