<?php
declare(strict_types=1);

namespace Survey\Maintenance;

use Survey\Storage\Paths;

final class RetentionService
{
    public function __construct(private readonly Paths $paths){}

    public function due(array $surveys): array
    {
        $actions=[];$now=time();
        foreach($surveys as $survey){$end=strtotime((string)$survey['expiresAt']);if(!$end||$end>$now)continue;$id=(string)$survey['id'];$ret=$survey['retention']??[];
            foreach([['participants','participantDataDays',$this->paths->participantDir($id)],['responses','responseDataDays',$this->paths->responseDir($id)],['outbox','outboxDataDays',$this->paths->outboxDir($id)],['reports','reportDataDays',$this->paths->reportDir($id)]] as [$kind,$field,$dir]){$days=$ret[$field]??null;if($days!==null&&$now>=$end+(int)$days*86400&&is_dir($dir))$actions[]=['surveyId'=>$id,'kind'=>$kind,'path'=>$dir,'dueSince'=>date(DATE_ATOM,$end+(int)$days*86400)];}
            if(($survey['mode']??'')==='personal'&&isset($ret['auditDataDays'])&&$ret['auditDataDays']!==null){$dir=dirname($this->paths->auditFile($id));if($now>=$end+(int)$ret['auditDataDays']*86400&&is_dir($dir))$actions[]=['surveyId'=>$id,'kind'=>'audit','path'=>$dir,'dueSince'=>date(DATE_ATOM,$end+(int)$ret['auditDataDays']*86400)];}
        }return $actions;
    }

    public function run(array $actions): array{$done=[];foreach($actions as $a){$path=$a['path']??'';if(!is_string($path)||!str_starts_with($path,$this->paths->root().'/'))continue;$this->deleteTree($path);$done[]=['surveyId'=>$a['surveyId'],'kind'=>$a['kind']];}return $done;}
    private function deleteTree(string $path): void{if(is_file($path)){@unlink($path);return;}if(!is_dir($path))return;foreach(scandir($path)?:[] as $x){if($x==='.'||$x==='..')continue;$this->deleteTree($path.'/'.$x);}@rmdir($path);}
}
