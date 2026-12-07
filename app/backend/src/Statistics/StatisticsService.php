<?php
declare(strict_types=1);

namespace Survey\Statistics;

final class StatisticsService
{
    public function calculate(array $survey,array $responses,string $surveyDigest): array
    {
        $questionResults=[];$qmap=[];foreach($survey['questions']??[] as $q)$qmap[$q['id']]=$q;
        foreach($survey['questions']??[] as $q)$questionResults[]=$this->questionResult($q,$responses);
        $scaleResults=[];foreach($survey['scales']??[] as $scale)$scaleResults[]=$this->scaleResult($scale,$qmap,$responses);
        $cross=[];foreach($survey['analysis']['crossTables']??[] as $def)$cross[]=$this->crossTable($def,$responses);
        $corr=[];foreach($survey['analysis']['correlations']??[] as $def)$corr[]=$this->correlation($def,$responses);
        $charts=[];foreach($questionResults as $qr){if(in_array($qr['type'],['boolean','single_choice','multiple_choice','likert'],true))$charts[]=['id'=>'chart-'.$qr['questionId'],'type'=>$qr['type']==='likert'?'likert':'bar','title'=>$qr['text'],'labels'=>array_column($qr['frequencies']??[],'label'),'values'=>array_column($qr['frequencies']??[],'count')];elseif($qr['type']==='numeric_scale')$charts[]=['id'=>'chart-'.$qr['questionId'],'type'=>'bar','title'=>$qr['text'],'labels'=>array_map('strval',array_column($qr['frequencies']??[],'value')),'values'=>array_column($qr['frequencies']??[],'count')];}
        return ['schemaVersion'=>'1.0','reportId'=>'report-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)),'surveyId'=>$survey['id'],'surveyDigest'=>$surveyDigest,'generatedAt'=>(new \DateTimeImmutable('now'))->format(DATE_ATOM),'sample'=>['finalResponses'=>count($responses),'population'=>$survey['methodology']['population']??null,'sampling'=>$survey['methodology']['sampling']??null],'methodology'=>['confidenceLevel'=>$survey['analysis']['defaults']['confidenceLevel']??0.95,'missingPolicy'=>$survey['analysis']['defaults']['missingPolicy']??'exclude_pairwise','automaticInterpretation'=>false],'questionResults'=>$questionResults,'scaleResults'=>$scaleResults,'crossTables'=>$cross,'correlations'=>$corr,'comparisons'=>[],'charts'=>$charts];
    }

    private function questionResult(array $q,array $responses): array
    {
        $values=[];foreach($responses as $r)if(array_key_exists($q['id'],$r['answers']??[]))$values[]=$r['answers'][$q['id']];
        $base=['questionId'=>$q['id'],'text'=>$q['text'],'type'=>$q['type'],'measurementLevel'=>$q['measurementLevel'],'n'=>count($values),'missing'=>count($responses)-count($values)];
        if($q['type']==='matrix'){$rows=[];foreach($q['rows']??[] as $row){$vals=[];foreach($values as $v)if(is_array($v)&&array_key_exists($row['value'],$v))$vals[]=$v[$row['value']];$rows[]=['rowId'=>$row['value'],'label'=>$row['label'],'frequencies'=>$this->frequencyOptions($q['columns']??[],$vals)];}$base['rows']=$rows;return $base;}
        if($q['type']==='ranking'){$positions=[];$opts=$q['options']??[];foreach($opts as $o){$ranks=[];foreach($values as $ranking){if(is_array($ranking)){ $idx=array_search($o['value'],$ranking,true);if($idx!==false)$ranks[]=$idx+1;}}$positions[]=['value'=>$o['value'],'label'=>$o['label'],'meanRank'=>$this->mean($ranks),'medianRank'=>$this->median($ranks),'n'=>count($ranks)];}$base['ranking']=$positions;return $base;}
        if($q['type']==='multiple_choice'){$flat=[];foreach($values as $arr)foreach(is_array($arr)?$arr:[] as $v)$flat[]=$v;$base['frequencies']=$this->frequencyOptions($q['options']??[],$flat,count($values));return $base;}
        if(in_array($q['type'],['boolean','single_choice','likert'],true)){$base['frequencies']=$this->frequencyOptions($q['options']??[],$values);$numeric=array_values(array_filter($values,'is_numeric'));if($q['measurementLevel']!=='nominal'&&$numeric){$base['median']=$this->median($numeric);if(in_array($q['measurementLevel'],['interval_like','metric'],true)){$base+=$this->numericStats($numeric);}}return $base;}
        if($q['type']==='numeric_scale'){$numeric=array_map('floatval',array_filter($values,'is_numeric'));$freq=[];foreach(array_count_values(array_map('strval',$numeric)) as $v=>$c)$freq[]=['value'=>(float)$v,'count'=>$c,'percent'=>count($numeric)?$c/count($numeric):0];usort($freq,fn($a,$b)=>$a['value']<=>$b['value']);$base['frequencies']=$freq;$base+=$this->numericStats($numeric);return $base;}
        return $base;
    }

    private function frequencyOptions(array $options,array $values,?int $denominator=null): array
    {
        $den=$denominator??count($values);$out=[];foreach($options as $o){$c=0;foreach($values as $v)if($v===$o['value'])$c++;$ci=$this->wilson($c,$den);$out[]=['value'=>$o['value'],'label'=>$o['label'],'count'=>$c,'percent'=>$den?$c/$den:0.0,'ci95'=>$ci];}return $out;
    }

    private function numericStats(array $values): array
    {
        $n=count($values);if(!$n)return ['mean'=>null,'median'=>null,'standardDeviation'=>null,'ci95'=>null];$mean=$this->mean($values);$sd=$this->sd($values);$ci=null;if($n>1&&$sd!==null){$t=$this->tCritical($n-1);$margin=$t*$sd/sqrt($n);$ci=['low'=>$mean-$margin,'high'=>$mean+$margin];}return ['mean'=>$mean,'median'=>$this->median($values),'standardDeviation'=>$sd,'ci95'=>$ci,'min'=>min($values),'max'=>max($values)];
    }

    private function scaleResult(array $scale,array $qmap,array $responses): array
    {
        $scores=[];$matrix=[];
        foreach($responses as $r){$vals=[];$row=[];foreach($scale['items']??[] as $item){$qid=$item['questionId'];$v=$r['answers'][$qid]??null;if(!is_numeric($v)){$row[]=null;continue;}$v=(float)$v;if($item['reverse']??false){$q=$qmap[$qid]??[];$nums=array_values(array_filter(array_map(fn($o)=>$o['value']??null,$q['options']??[]),'is_numeric'));if($nums)$v=min($nums)+max($nums)-$v;}$vals[]=$v;$row[]=$v;} $ratio=count($scale['items'])?count($vals)/count($scale['items']):0;if($ratio>=($scale['score']['minimumAnsweredRatio']??1)){ $scores[]=$scale['score']['method']==='sum'?array_sum($vals):$this->mean($vals);}$matrix[]=$row;}
        return ['scaleId'=>$scale['id'],'label'=>$scale['label'],'n'=>count($scores),'scoreMethod'=>$scale['score']['method']??'mean','mean'=>$this->mean($scores),'median'=>$this->median($scores),'standardDeviation'=>$this->sd($scores),'cronbachAlpha'=>$this->cronbachAlpha($matrix)];
    }

    private function crossTable(array $def,array $responses): array
    {
        $table=[];$rows=[];$cols=[];foreach($responses as $r){$a=$r['answers'][$def['row']]??null;$b=$r['answers'][$def['column']]??null;if(is_array($a)||is_array($b)||$a===null||$b===null)continue;$rk=json_encode($a);$ck=json_encode($b);$rows[$rk]=$a;$cols[$ck]=$b;$table[$rk][$ck]=($table[$rk][$ck]??0)+1;}
        $matrix=[];foreach($rows as $rk=>$rv){$cells=[];foreach($cols as $ck=>$cv)$cells[]=$table[$rk][$ck]??0;$matrix[]=['value'=>$rv,'cells'=>$cells];}$n=array_sum(array_map(fn($r)=>array_sum($r['cells']),$matrix));$v=$this->cramersV($matrix,$n,count($rows),count($cols));return ['id'=>$def['id']??null,'row'=>$def['row'],'column'=>$def['column'],'columnValues'=>array_values($cols),'rows'=>$matrix,'n'=>$n,'cramersV'=>$v];
    }

    private function correlation(array $def,array $responses): array
    {
        $x=[];$y=[];foreach($responses as $r){$a=$r['answers'][$def['left']]??null;$b=$r['answers'][$def['right']]??null;if(is_numeric($a)&&is_numeric($b)){$x[]=(float)$a;$y[]=(float)$b;}}$method=$def['method']??'spearman';$value=$method==='pearson'?$this->pearson($x,$y):$this->pearson($this->ranks($x),$this->ranks($y));return ['id'=>$def['id']??null,'left'=>$def['left'],'right'=>$def['right'],'method'=>$method,'n'=>count($x),'value'=>$value];
    }

    private function wilson(int $success,int $n): ?array{if($n<=0)return null;$z=1.959963984540054;$p=$success/$n;$d=1+$z*$z/$n;$c=($p+$z*$z/(2*$n))/$d;$m=$z*sqrt(($p*(1-$p)/$n)+($z*$z/(4*$n*$n)))/$d;return ['low'=>max(0,$c-$m),'high'=>min(1,$c+$m)];}
    private function mean(array $v): ?float{return count($v)?array_sum($v)/count($v):null;}
    private function median(array $v): ?float{if(!$v)return null;sort($v,SORT_NUMERIC);$n=count($v);$m=intdiv($n,2);return $n%2?(float)$v[$m]:((float)$v[$m-1]+(float)$v[$m])/2;}
    private function sd(array $v): ?float{$n=count($v);if($n<2)return null;$m=$this->mean($v);return sqrt(array_sum(array_map(fn($x)=>(($x-$m)**2),$v))/($n-1));}
    private function tCritical(int $df): float{$t=[1=>12.706,2=>4.303,3=>3.182,4=>2.776,5=>2.571,6=>2.447,7=>2.365,8=>2.306,9=>2.262,10=>2.228,11=>2.201,12=>2.179,13=>2.160,14=>2.145,15=>2.131,16=>2.120,17=>2.110,18=>2.101,19=>2.093,20=>2.086,21=>2.080,22=>2.074,23=>2.069,24=>2.064,25=>2.060,26=>2.056,27=>2.052,28=>2.048,29=>2.045,30=>2.042];return $df<=30?($t[max(1,$df)]??1.96):($df<=60?2.000:($df<=120?1.98:1.96));}
    private function pearson(array $x,array $y): ?float{$n=count($x);if($n<3||$n!==count($y))return null;$mx=$this->mean($x);$my=$this->mean($y);$num=$dx=$dy=0.0;for($i=0;$i<$n;$i++){$a=$x[$i]-$mx;$b=$y[$i]-$my;$num+=$a*$b;$dx+=$a*$a;$dy+=$b*$b;}return $dx>0&&$dy>0?$num/sqrt($dx*$dy):null;}
    private function ranks(array $v): array{$idx=array_keys($v);usort($idx,fn($a,$b)=>$v[$a]<=>$v[$b]);$r=array_fill(0,count($v),0.0);$i=0;while($i<count($idx)){$j=$i;while($j+1<count($idx)&&$v[$idx[$j+1]]==$v[$idx[$i]])$j++;$rank=(($i+1)+($j+1))/2;for($k=$i;$k<=$j;$k++)$r[$idx[$k]]=$rank;$i=$j+1;}return $r;}
    private function cramersV(array $matrix,int $n,int $r,int $c): ?float{if($n<=0||min($r-1,$c-1)<=0)return null;$colTotals=array_fill(0,$c,0);$rowTotals=[];foreach($matrix as $ri=>$row){$rowTotals[$ri]=array_sum($row['cells']);foreach($row['cells'] as $ci=>$v)$colTotals[$ci]+=$v;}$chi=0.0;foreach($matrix as $ri=>$row)foreach($row['cells'] as $ci=>$obs){$exp=$rowTotals[$ri]*$colTotals[$ci]/$n;if($exp>0)$chi+=(($obs-$exp)**2)/$exp;}return sqrt(($chi/$n)/min($r-1,$c-1));}
    private function cronbachAlpha(array $rows): ?float{if(!$rows)return null;$complete=array_values(array_filter($rows,fn($r)=>count($r)>=2&&!in_array(null,$r,true)));if(count($complete)<2)return null;$k=count($complete[0]);if($k<2)return null;$itemVars=[];for($j=0;$j<$k;$j++)$itemVars[]=(($this->sd(array_column($complete,$j)) ?? 0.0)**2);$totals=array_map('array_sum',$complete);$totalVar=($this->sd($totals)??0)**2;if($totalVar<=0)return null;return ($k/($k-1))*(1-(array_sum($itemVars)/$totalVar));}
}
