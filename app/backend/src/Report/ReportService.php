<?php
declare(strict_types=1);

namespace Survey\Report;

use Survey\Audit\AuditService;
use Survey\Http\ApiException;
use Survey\Response\ResponseService;
use Survey\Statistics\StatisticsService;
use Survey\Storage\AtomicJsonWriter;
use Survey\Storage\Paths;
use Survey\Survey\SurveyRepository;

final class ReportService
{
    public function __construct(private readonly Paths $paths,private readonly AtomicJsonWriter $writer,private readonly SurveyRepository $surveys,private readonly ResponseService $responses,private readonly StatisticsService $statistics,private readonly AuditService $audit){}

    public function calculate(array $survey): array
    {
        $report=$this->statistics->calculate($survey,$this->responses->finalResponses($survey),$this->surveys->digest($survey));
        $dir=$this->paths->reportDir((string)$survey['id']);if(!is_dir($dir))mkdir($dir,0770,true);
        $this->writer->write($dir.'/'.$report['reportId'].'.json',$report,true);
        file_put_contents($dir.'/latest.txt',$report['reportId']."\n",LOCK_EX);
        $this->audit->log($survey,'REPORT_CALCULATED',['reportId'=>$report['reportId']]);
        return $report;
    }

    public function latest(array $survey): array
    {
        $latest=$this->paths->reportDir((string)$survey['id']).'/latest.txt';if(!is_file($latest))throw new ApiException(404,'REPORT_NOT_FOUND','Noch kein Report berechnet.');$id=trim((string)file_get_contents($latest));return $this->writer->read($this->paths->reportDir((string)$survey['id']).'/'.$this->paths->safeId($id).'.json');
    }

    public function render(array $survey,array $formats): array
    {
        $report=$this->latest($survey);$dir=$this->paths->reportDir((string)$survey['id']);$generated=[];
        foreach(array_values(array_unique($formats)) as $format){
            $path=$dir.'/'.$report['reportId'].'.'.$format;
            $content=match($format){
                'json'=>json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n",
                'md'=>$this->markdown($survey,$report),
                'xml'=>$this->xml($survey,$report),
                'html'=>$this->html($survey,$report),
                default=>throw new ApiException(400,'REPORT_FORMAT_INVALID','Unbekanntes Reportformat.'),
            };
            file_put_contents($path,$content,LOCK_EX);@chmod($path,0660);$generated[]=['format'=>$format,'file'=>basename($path),'reportId'=>$report['reportId']];
        }
        $this->audit->log($survey,'REPORT_RENDERED',['reportId'=>$report['reportId'],'formats'=>$formats]);return $generated;
    }

    public function download(array $survey,string $reportId,string $format): array
    {
        if(!in_array($format,['json','md','xml','html'],true))throw new ApiException(400,'REPORT_FORMAT_INVALID','Unbekanntes Reportformat.');$path=$this->paths->reportDir((string)$survey['id']).'/'.$this->paths->safeId($reportId).'.'.$format;if(!is_file($path))throw new ApiException(404,'REPORT_FILE_NOT_FOUND','Reportdatei nicht gefunden.');return ['path'=>$path,'contentType'=>match($format){'json'=>'application/json; charset=utf-8','md'=>'text/markdown; charset=utf-8','xml'=>'application/xml; charset=utf-8','html'=>'text/html; charset=utf-8'},'name'=>basename($path)];
    }

    private function markdown(array $survey,array $r): string
    {
        $s="# Auswertung: {$survey['title']}\n\n";$s.="Report-ID: `{$r['reportId']}`  \nGeneriert: {$r['generatedAt']}  \nFinale Antworten: {$r['sample']['finalResponses']}\n\n";$s.="## Ergebnisse je Frage\n\n";
        foreach($r['questionResults'] as $q){$s.="### {$q['questionId']} – {$q['text']}\n\nN: {$q['n']}; fehlend: {$q['missing']}\n\n";if(isset($q['frequencies'])){foreach($q['frequencies'] as $f)$s.="- {$f['label']}: {$f['count']} (".round($f['percent']*100,1)." %)\n";$s.="\n";}foreach(['mean'=>'Mittelwert','median'=>'Median','standardDeviation'=>'Standardabweichung'] as $k=>$label)if(array_key_exists($k,$q)&&$q[$k]!==null)$s.="{$label}: ".round((float)$q[$k],3)."  \n";$s.="\n";}
        if($r['scaleResults']){$s.="## Skalen\n\n";foreach($r['scaleResults'] as $x)$s.="- **{$x['label']}**: n={$x['n']}, Mittelwert=".($x['mean']===null?'–':round($x['mean'],3)).", Cronbach α=".($x['cronbachAlpha']===null?'–':round($x['cronbachAlpha'],3))."\n";}
        $s.="\n> Es erfolgt keine automatische inhaltliche Interpretation. Kommentare sind von der automatischen Auswertung ausgeschlossen.\n";return $s;
    }
    private function xml(array $survey,array $r): string{$e=fn($v)=>htmlspecialchars((string)$v,ENT_XML1|ENT_QUOTES,'UTF-8');$x="<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<surveyReport id=\"".$e($r['reportId'])."\">\n<title>".$e($survey['title'])."</title>\n<generatedAt>".$e($r['generatedAt'])."</generatedAt>\n<finalResponses>".$e($r['sample']['finalResponses'])."</finalResponses>\n<questions>\n";foreach($r['questionResults'] as $q){$x.="<question id=\"".$e($q['questionId'])."\"><text>".$e($q['text'])."</text><n>".$e($q['n'])."</n>";foreach($q['frequencies']??[] as $f)$x.="<frequency value=\"".$e(json_encode($f['value']))."\" count=\"".$e($f['count'])."\" percent=\"".$e($f['percent'])."\">".$e($f['label'])."</frequency>";$x.="</question>\n";}return $x."</questions>\n</surveyReport>\n";}
    private function html(array $survey,array $r): string{$title=htmlspecialchars((string)$survey['title'],ENT_QUOTES,'UTF-8');$body='<h1>Auswertung: '.$title.'</h1><p>Finale Antworten: '.(int)$r['sample']['finalResponses'].'</p>';foreach($r['questionResults'] as $q){$body.='<section><h2>'.htmlspecialchars($q['questionId'].' – '.$q['text'],ENT_QUOTES,'UTF-8').'</h2><p>N: '.(int)$q['n'].'</p>';if(isset($q['frequencies'])){$body.='<table><thead><tr><th>Antwort</th><th>Anzahl</th><th>%</th></tr></thead><tbody>';foreach($q['frequencies'] as $f)$body.='<tr><td>'.htmlspecialchars((string)$f['label'],ENT_QUOTES,'UTF-8').'</td><td>'.(int)$f['count'].'</td><td>'.number_format($f['percent']*100,1,',','.').'</td></tr>';$body.='</tbody></table>';}$body.='</section>';}
        return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$title.'</title><style>body{font:16px system-ui;max-width:1000px;margin:40px auto;padding:0 20px;color:#202124}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:8px;text-align:left}section{margin:32px 0}</style></head><body>'.$body.'<p><em>Keine automatische inhaltliche Interpretation.</em></p></body></html>';
    }
}
