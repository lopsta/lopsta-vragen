<?php
declare(strict_types=1);

namespace Survey\Survey;

use Survey\Http\ApiException;
use Survey\Storage\AtomicJsonWriter;
use Survey\Storage\Paths;
use Survey\Support\Util;

final class SurveyRepository
{
    public function __construct(private readonly Paths $paths, private readonly AtomicJsonWriter $writer, private readonly SurveyValidator $validator) {}

    public function list(): array
    {
        $base = $this->paths->root() . '/surveys';
        if (!is_dir($base)) return [];
        $items=[];
        foreach (glob($base . '/*/survey.json') ?: [] as $file) {
            try { $s = $this->writer->read($file); $items[] = $this->summary($s); } catch (\Throwable) {}
        }
        usort($items, static fn($a,$b) => strcmp($b['id'],$a['id']));
        return $items;
    }

    public function get(string $id, bool $verifyDigest = true): array
    {
        $s = $this->writer->read($this->paths->surveyFile($id));
        if ($verifyDigest && ($s['state'] ?? '') === 'published') {
            $digestFile = $this->paths->surveyDigestFile($id);
            if (!is_file($digestFile)) throw new ApiException(500,'SURVEY_DIGEST_MISSING','Digest der veröffentlichten Umfrage fehlt.');
            $expected = trim((string)file_get_contents($digestFile));
            $actual = hash_file('sha256', $this->paths->surveyFile($id));
            if (!hash_equals($expected, $actual)) throw new ApiException(500,'SURVEY_INTEGRITY_FAILED','Integritätsprüfung der Umfrage ist fehlgeschlagen.');
        }
        return $s;
    }

    public function bySlug(string $slug): array
    {
        foreach ($this->list() as $summary) {
            if (($summary['slug'] ?? '') === $slug) return $this->get((string)$summary['id']);
        }
        throw new ApiException(404,'SURVEY_NOT_FOUND','Umfrage nicht gefunden.');
    }

    public function create(array $input): array
    {
        $id = Util::slugify((string)($input['id'] ?? ('survey-' . date('Ymd-His'))));
        if (is_file($this->paths->surveyFile($id))) throw new ApiException(409,'SURVEY_EXISTS','Survey-ID existiert bereits.');
        $title = trim((string)($input['title'] ?? 'Neue Umfrage'));
        $mode = in_array($input['mode'] ?? '', ['anonymous','personal'], true) ? $input['mode'] : 'anonymous';
        $slug = Util::slugify((string)($input['slug'] ?? $title));
        $now = new \DateTimeImmutable('now');
        $s = $this->template($id,$slug,$title,$mode,$now);
        $this->writer->write($this->paths->surveyFile($id), $s, true);
        return $s;
    }

    public function save(string $id, array $survey): array
    {
        $existing = $this->get($id, false);
        if (($existing['state'] ?? '') !== 'draft') throw new ApiException(409,'SURVEY_IMMUTABLE','Veröffentlichte Umfragen sind unveränderlich.');
        if (($survey['id'] ?? '') !== $id) throw new ApiException(400,'SURVEY_ID_MISMATCH','Survey-ID darf nicht geändert werden.');
        if (($survey['state'] ?? '') !== 'draft') throw new ApiException(400,'STATE_CHANGE_FORBIDDEN','state kann nur durch Publish geändert werden.');
        $result = $this->validator->validate($survey);
        if ($result['errors']) throw new ApiException(422,'SURVEY_INVALID','Umfrage ist nicht valide.',['validation'=>$result]);
        $this->writer->write($this->paths->surveyFile($id), $survey);
        return $survey;
    }

    public function publish(string $id): array
    {
        $survey = $this->get($id, false);
        if (($survey['state'] ?? '') !== 'draft') throw new ApiException(409,'SURVEY_IMMUTABLE','Umfrage ist bereits veröffentlicht.');
        $validation = $this->validator->validate($survey);
        if ($validation['errors']) throw new ApiException(422,'SURVEY_INVALID','Umfrage kann nicht veröffentlicht werden.',['validation'=>$validation]);
        $survey['state']='published'; $survey['publishedAt']=Util::now();
        $this->writer->write($this->paths->surveyFile($id), $survey);
        file_put_contents($this->paths->surveyDigestFile($id), hash_file('sha256', $this->paths->surveyFile($id)) . "\n", LOCK_EX);
        return $survey;
    }

    public function duplicate(string $id): array
    {
        $source = $this->get($id);
        $newId = Util::slugify($id . '-copy-' . date('His'));
        $copy = Util::deepCopy($source);
        $copy['id']=$newId; $copy['slug']=Util::slugify(($source['slug'] ?? $id) . '-copy-' . date('His')); $copy['state']='draft'; $copy['publishedAt']=null;
        $this->writer->write($this->paths->surveyFile($newId),$copy,true);
        return $copy;
    }

    public function runtimeStatus(array $survey): string
    {
        $now=time(); $start=strtotime((string)$survey['startAt']); $end=strtotime((string)$survey['expiresAt']);
        if ($now < $start) return 'scheduled'; if ($now >= $end) return 'expired'; return 'open';
    }

    public function digest(array|string $survey): string
    {
        $id=is_array($survey)?(string)$survey['id']:$survey;
        return hash_file('sha256',$this->paths->surveyFile($id));
    }

    private function summary(array $s): array { return ['id'=>$s['id'],'slug'=>$s['slug'],'title'=>$s['title'],'state'=>$s['state'],'mode'=>$s['mode'],'startAt'=>$s['startAt'],'expiresAt'=>$s['expiresAt'],'runtimeStatus'=>$s['state']==='published'?$this->runtimeStatus($s):'draft']; }

    private function template(string $id,string $slug,string $title,string $mode,\DateTimeImmutable $now): array
    {
        return [
            'schemaVersion'=>'1.0','id'=>$id,'slug'=>$slug,'state'=>'draft','mode'=>$mode,'title'=>$title,'description'=>'','startAt'=>$now->modify('+1 day')->format(DATE_ATOM),'expiresAt'=>$now->modify('+31 days')->format(DATE_ATOM),'publishedAt'=>null,
            'privacy'=>['controller'=>['name'=>''],'purpose'=>'','legalBasis'=>['type'=>'other','reference'=>''],'specialCategoryData'=>false,'privacyNotice'=>'','dataSubjectContact'=>''],
            'retention'=>['participantDataDays'=>90,'responseDataDays'=>365,'outboxDataDays'=>60,'reportDataDays'=>365,'auditDataDays'=>$mode==='anonymous'?null:180],
            'methodology'=>['population'=>['type'=>'unknown','size'=>null],'sampling'=>['type'=>'unknown'],'pretest'=>['performed'=>false,'notes'=>'']],
            'sections'=>[['id'=>'sec-01','title'=>'Abschnitt 1','description'=>'','order'=>1,'questionIds'=>['q01']]],
            'questions'=>[['id'=>'q01','type'=>'single_choice','text'=>'Beispielfrage','required'=>true,'measurementLevel'=>'nominal','analysis'=>['frequencies'=>true,'percentages'=>true],'comment'=>['enabled'=>false,'required'=>false,'maxLength'=>1000,'includeInReports'=>false],'options'=>[['value'=>'a','label'=>'Antwort A'],['value'=>'b','label'=>'Antwort B']],'randomizeOptions'=>false]],
            'logic'=>[],'scales'=>[],'analysis'=>['defaults'=>['confidenceLevel'=>0.95,'missingPolicy'=>'exclude_pairwise'],'questions'=>[],'correlations'=>[],'crossTables'=>[],'comparisons'=>[]],
            'participantFields'=>[['id'=>'email','label'=>'E-Mail','type'=>'email','required'=>true],['id'=>'lastName','label'=>'Nachname','type'=>'string','required'=>true],['id'=>'firstName','label'=>'Vorname','type'=>'string','required'=>true],['id'=>'title','label'=>'Titel','type'=>'string','required'=>false]],
            'texts'=>['invitation'=>"Sehr geehrte/r {{salutation}},\n\nwir laden Sie zu „{{surveyTitle}}“ ein. Teilnahme bis {{expiresAt}}.\n\nLink: {{inviteUrl}}\nPasswort: {{password}}",'reminder'=>"Sehr geehrte/r {{salutation}},\n\nwir erinnern an „{{surveyTitle}}“. Ende: {{expiresAt}}.\n\nLink: {{inviteUrl}}\nPasswort: {{password}}",'personalThanksEmail'=>$mode==='personal'?"Sehr geehrte/r {{salutation}},\n\nvielen Dank für Ihre Teilnahme an „{{surveyTitle}}“.":null,'surveyDescription'=>'','completionThanks'=>'Vielen Dank. Ihre Antworten wurden gespeichert.','resultsInformation'=>'Informationen zu den Ergebnissen erhalten Sie gesondert.','alreadyCompleted'=>'Diese Umfrage wurde mit diesem Zugang bereits abgeschlossen.','expired'=>'Diese Umfrage ist beendet.']
        ];
    }
}
