<?php
declare(strict_types=1);

namespace Survey\Survey;

final class SurveyValidator
{
    private const TYPES = ['boolean','single_choice','multiple_choice','likert','numeric_scale','ranking','matrix'];
    private const LEVELS = ['nominal','ordinal','interval_like','metric'];
    private const OPS = ['equals','notEquals','in','notIn','contains','greaterThan','greaterOrEqual','lessThan','lessOrEqual','answered','notAnswered'];

    public function validate(array $survey): array
    {
        $errors = []; $warnings = []; $info = [];
        foreach (['schemaVersion','id','slug','state','mode','title','description','startAt','expiresAt','privacy','retention','methodology','sections','questions','logic','scales','analysis','participantFields','texts'] as $field) {
            if (!array_key_exists($field, $survey)) { $errors[] = $this->msg('MISSING_FIELD', "Pflichtfeld fehlt: {$field}", $field); }
        }
        if (($survey['state'] ?? null) !== 'draft' && ($survey['state'] ?? null) !== 'published') $errors[] = $this->msg('STATE_INVALID','state muss draft oder published sein.','state');
        if (!in_array($survey['mode'] ?? null, ['anonymous','personal'], true)) $errors[] = $this->msg('MODE_INVALID','mode muss anonymous oder personal sein.','mode');
        if (!preg_match('/^[a-z0-9][a-z0-9-]{2,63}$/', (string)($survey['id'] ?? ''))) $errors[] = $this->msg('ID_INVALID','Ungültige Survey-ID.','id');
        if (!preg_match('/^[a-z0-9][a-z0-9-]{2,63}$/', (string)($survey['slug'] ?? ''))) $errors[] = $this->msg('SLUG_INVALID','Ungültiger Slug.','slug');
        $start = strtotime((string)($survey['startAt'] ?? '')); $end = strtotime((string)($survey['expiresAt'] ?? ''));
        if (!$start || !$end || $start >= $end) $errors[] = $this->msg('DATE_RANGE_INVALID','Beginn muss vor Ablauf liegen.','startAt');

        $privacy = $survey['privacy'] ?? [];
        if (trim((string)($privacy['controller']['name'] ?? '')) === '') $errors[] = $this->msg('PRIVACY_CONTROLLER_MISSING','Verantwortliche Stelle fehlt.','privacy.controller.name');
        if (trim((string)($privacy['purpose'] ?? '')) === '') $errors[] = $this->msg('PRIVACY_PURPOSE_MISSING','Verarbeitungszweck fehlt.','privacy.purpose');
        if (trim((string)($privacy['legalBasis']['reference'] ?? '')) === '') $errors[] = $this->msg('PRIVACY_LEGAL_BASIS_MISSING','Rechtsgrundlage muss konkret bezeichnet werden.','privacy.legalBasis.reference');
        if (trim((string)($privacy['privacyNotice'] ?? '')) === '') $errors[] = $this->msg('PRIVACY_NOTICE_MISSING','Datenschutzhinweis fehlt.','privacy.privacyNotice');
        if (trim((string)($privacy['dataSubjectContact'] ?? '')) === '') $errors[] = $this->msg('PRIVACY_CONTACT_MISSING','Kontakt für Betroffenenrechte fehlt.','privacy.dataSubjectContact');
        foreach (['invitation','reminder','surveyDescription','completionThanks','resultsInformation','alreadyCompleted','expired'] as $textKey) {
            if (trim((string)($survey['texts'][$textKey] ?? '')) === '') $errors[] = $this->msg('TEXT_MISSING',"Textbaustein fehlt: {$textKey}","texts.{$textKey}");
        }
        if (($survey['mode'] ?? '') === 'personal' && trim((string)($survey['texts']['personalThanks'] ?? '')) === '') $warnings[] = $this->msg('PERSONAL_THANKS_MISSING','Für persönliche Umfragen sollte ein Danksagungstext hinterlegt sein.','texts.personalThanks');

        $questions = $survey['questions'] ?? [];
        if (!is_array($questions) || count($questions) < 1) $errors[] = $this->msg('QUESTIONS_EMPTY','Mindestens eine Frage ist erforderlich.','questions');
        if (is_array($questions) && (count($questions) < 30 || count($questions) > 50)) $warnings[] = $this->msg('QUESTION_COUNT_TARGET','Der methodische Zielkorridor liegt bei 30–50 Fragen.','questions');
        $qmap = [];
        foreach (is_array($questions) ? $questions : [] as $i => $q) {
            $id = (string)($q['id'] ?? '');
            if ($id === '' || isset($qmap[$id])) { $errors[] = $this->msg('QUESTION_ID_DUPLICATE',"Frage-ID fehlt oder ist doppelt: {$id}","questions.{$i}.id"); continue; }
            $qmap[$id] = $q;
            if (!in_array($q['type'] ?? null, self::TYPES, true)) $errors[] = $this->msg('QUESTION_TYPE_INVALID',"Unbekannter Fragetyp bei {$id}.","questions.{$i}.type");
            if (!in_array($q['measurementLevel'] ?? null, self::LEVELS, true)) $errors[] = $this->msg('LEVEL_INVALID',"Ungültiges Skalenniveau bei {$id}.","questions.{$i}.measurementLevel");
            if (trim((string)($q['text'] ?? '')) === '') $errors[] = $this->msg('QUESTION_TEXT_EMPTY',"Fragetext fehlt bei {$id}.","questions.{$i}.text");
            $type = $q['type'] ?? '';
            if (in_array($type, ['boolean','single_choice','multiple_choice','likert','ranking'], true)) {
                $opts = $q['options'] ?? [];
                if (!is_array($opts) || count($opts) < 2) $errors[] = $this->msg('OPTIONS_REQUIRED',"{$id} benötigt mindestens zwei Optionen.","questions.{$i}.options");
                $values = [];
                foreach (is_array($opts) ? $opts : [] as $o) {
                    $key = json_encode($o['value'] ?? null);
                    if (isset($values[$key])) $errors[] = $this->msg('OPTION_DUPLICATE',"Doppelter Optionswert bei {$id}.","questions.{$i}.options");
                    $values[$key] = true;
                }
            }
            if ($type === 'likert' && ($q['randomizeOptions'] ?? false)) $errors[] = $this->msg('ORDINAL_RANDOMIZATION',"Likert-Skala {$id} darf nicht randomisiert werden.","questions.{$i}.randomizeOptions");
            if ($type === 'numeric_scale') {
                $s = $q['scale'] ?? [];
                if (!isset($s['min'],$s['max'],$s['step']) || !is_numeric($s['min']) || !is_numeric($s['max']) || $s['min'] >= $s['max']) $errors[] = $this->msg('NUMERIC_SCALE_INVALID',"Numerische Skala {$id} ist ungültig.","questions.{$i}.scale");
            }
            if ($type === 'matrix') {
                if (count($q['rows'] ?? []) < 1 || count($q['columns'] ?? []) < 2) $errors[] = $this->msg('MATRIX_INVALID',"Matrix {$id} benötigt Zeilen und mindestens zwei Spalten.","questions.{$i}");
                if (count($q['rows'] ?? []) > 10) $warnings[] = $this->msg('MATRIX_LARGE',"Matrix {$id} hat mehr als zehn Zeilen.","questions.{$i}");
                $rowValues = array_map(static fn($row) => json_encode($row['value'] ?? null), $q['rows'] ?? []);
                $colValues = array_map(static fn($col) => json_encode($col['value'] ?? null), $q['columns'] ?? []);
                if (count($rowValues) !== count(array_unique($rowValues))) $errors[] = $this->msg('MATRIX_ROW_DUPLICATE',"Matrix {$id} enthält doppelte Zeilenwerte.","questions.{$i}.rows");
                if (count($colValues) !== count(array_unique($colValues))) $errors[] = $this->msg('MATRIX_COLUMN_DUPLICATE',"Matrix {$id} enthält doppelte Spaltenwerte.","questions.{$i}.columns");
            }
            if (($q['comment']['required'] ?? false) === true) $warnings[] = $this->msg('COMMENT_REQUIRED',"Kommentar bei {$id} sollte nicht verpflichtend sein.","questions.{$i}.comment.required");
            $text = strtolower((string)($q['text'] ?? ''));
            if (substr_count($text, ' und ') >= 2) $warnings[] = $this->msg('DOUBLE_BARREL_HEURISTIC',"Frage {$id} könnte mehrere Sachverhalte verbinden.","questions.{$i}.text");
            if (str_contains($text, 'offensichtlich') || str_contains($text, 'sicherlich')) $warnings[] = $this->msg('LEADING_HEURISTIC',"Frage {$id} könnte suggestiv formuliert sein.","questions.{$i}.text");
        }

        $sectionIds = [];
        foreach (($survey['sections'] ?? []) as $si => $section) {
            $sid = (string)($section['id'] ?? '');
            if ($sid === '' || isset($sectionIds[$sid])) $errors[] = $this->msg('SECTION_ID_INVALID','Abschnitt-ID fehlt oder ist doppelt.',"sections.{$si}.id");
            $sectionIds[$sid] = true;
            foreach (($section['questionIds'] ?? []) as $qid) if (!isset($qmap[$qid])) $errors[] = $this->msg('SECTION_QUESTION_UNKNOWN',"Abschnitt verweist auf unbekannte Frage {$qid}.","sections.{$si}.questionIds");
        }

        $deps = [];
        foreach (($survey['logic'] ?? []) as $li => $rule) {
            $target = (string)($rule['targetId'] ?? '');
            $tt = (string)($rule['targetType'] ?? '');
            if ($tt === 'question' && !isset($qmap[$target])) $errors[] = $this->msg('LOGIC_TARGET_UNKNOWN',"Unbekanntes Logikziel {$target}.","logic.{$li}.targetId");
            if ($tt === 'section' && !isset($sectionIds[$target])) $errors[] = $this->msg('LOGIC_TARGET_UNKNOWN',"Unbekanntes Logikziel {$target}.","logic.{$li}.targetId");
            $refs = $this->conditionQuestionIds((array)($rule['condition'] ?? []));
            foreach ($refs as $ref) {
                if (!isset($qmap[$ref])) $errors[] = $this->msg('LOGIC_SOURCE_UNKNOWN',"Logik verweist auf unbekannte Frage {$ref}.","logic.{$li}.condition");
                if ($tt === 'question') $deps[$target][] = $ref;
            }
        }
        if ($this->hasCycle($deps)) $errors[] = $this->msg('LOGIC_CYCLE','Survey-Logic enthält eine zyklische Abhängigkeit.','logic');

        foreach (($survey['scales'] ?? []) as $si => $scale) {
            if (count($scale['items'] ?? []) < 2) $errors[] = $this->msg('SCALE_TOO_SHORT','Eine Konstruktsskala benötigt mindestens zwei Items.',"scales.{$si}.items");
            foreach (($scale['items'] ?? []) as $item) if (!isset($qmap[$item['questionId'] ?? ''])) $errors[] = $this->msg('SCALE_ITEM_UNKNOWN','Skala verweist auf unbekannte Frage.',"scales.{$si}.items");
        }

        if (($survey['mode'] ?? '') === 'anonymous' && ($survey['retention']['auditDataDays'] ?? null) !== null) $warnings[] = $this->msg('ANON_AUDIT_RETENTION','Bei anonymer Umfrage wird kein surveybezogenes Audit-Log geführt.','retention.auditDataDays');
        if (($survey['methodology']['pretest']['performed'] ?? false) === false) $warnings[] = $this->msg('PRETEST_MISSING','Für eine produktive Befragung wird ein Pretest empfohlen.','methodology.pretest');
        $info[] = $this->msg('METHOD_LAYER','Methodikprüfung ersetzt keine fachwissenschaftliche Validierung.','methodology');
        return compact('errors','warnings','info');
    }

    public function validateAnswers(array $survey, array $answers, array $comments, LogicEvaluator $logic): array
    {
        $errors = [];
        $questionSection = [];
        foreach (($survey['sections'] ?? []) as $section) {
            foreach (($section['questionIds'] ?? []) as $qid) $questionSection[(string)$qid] = (string)$section['id'];
        }
        foreach (($survey['questions'] ?? []) as $q) {
            $id = (string)$q['id'];
            $sectionId = $questionSection[$id] ?? null;
            if ($sectionId !== null && !$logic->isVisible('section', $sectionId, $survey, $answers)) continue;
            if (!$logic->isVisible('question', $id, $survey, $answers)) continue;
            $has = array_key_exists($id, $answers) && $answers[$id] !== '' && $answers[$id] !== null && (!is_array($answers[$id]) || count($answers[$id]) > 0);
            if (($q['required'] ?? false) && !$has) { $errors[$id] = 'Diese Frage muss beantwortet werden.'; continue; }
            if (!$has) continue;
            $value = $answers[$id]; $type = $q['type'];
            $allowed = array_map(static fn($o) => $o['value'] ?? null, $q['options'] ?? []);
            if (in_array($type, ['boolean','single_choice','likert'], true) && !in_array($value, $allowed, true)) $errors[$id] = 'Ungültige Antwortoption.';
            if ($type === 'multiple_choice') {
                if (!is_array($value) || array_diff($value, $allowed)) $errors[$id] = 'Ungültige Mehrfachauswahl.';
                if (isset($q['minSelections']) && count($value) < (int)$q['minSelections']) $errors[$id] = 'Zu wenige Optionen gewählt.';
                if (isset($q['maxSelections']) && count($value) > (int)$q['maxSelections']) $errors[$id] = 'Zu viele Optionen gewählt.';
            }
            if ($type === 'numeric_scale') {
                $s = $q['scale'];
                if (!is_numeric($value) || $value < $s['min'] || $value > $s['max']) $errors[$id] = 'Wert liegt außerhalb der Skala.';
            }
            if ($type === 'ranking') {
                if (!is_array($value) || count(array_unique($value, SORT_REGULAR)) !== count($value) || array_diff($value, $allowed)) $errors[$id] = 'Ungültige Rangfolge.';
                if (($q['required'] ?? false) && count($value) !== count($allowed)) $errors[$id] = 'Bitte ordnen Sie alle Elemente.';
            }
            if ($type === 'matrix') {
                if (!is_array($value)) { $errors[$id] = 'Ungültige Matrixantwort.'; continue; }
                $rows = array_column($q['rows'] ?? [], 'value');
                $cols = array_map(static fn($c) => $c['value'] ?? null, $q['columns'] ?? []);
                foreach ($rows as $row) {
                    if (($q['required'] ?? false) && !array_key_exists($row, $value)) $errors[$id] = 'Bitte beantworten Sie alle Matrixzeilen.';
                    if (array_key_exists($row, $value) && !in_array($value[$row], $cols, true)) $errors[$id] = 'Ungültiger Matrixwert.';
                }
            }
            if (isset($comments[$id]) && strlen((string)$comments[$id]) > (int)($q['comment']['maxLength'] ?? 2000)) $errors[$id . ':comment'] = 'Kommentar ist zu lang.';
        }
        return $errors;
    }

    private function msg(string $code, string $message, string $path): array { return compact('code','message','path'); }
    private function conditionQuestionIds(array $c): array {
        $ids = [];
        if (isset($c['questionId'])) $ids[] = (string)$c['questionId'];
        if (isset($c['question'])) $ids[] = (string)$c['question'];
        foreach (['all','any'] as $k) foreach (($c[$k] ?? []) as $x) $ids = array_merge($ids, $this->conditionQuestionIds((array)$x));
        if (isset($c['not']) && is_array($c['not'])) $ids = array_merge($ids, $this->conditionQuestionIds($c['not']));
        return array_values(array_unique($ids));
    }
    private function hasCycle(array $deps): bool {
        $vis=[]; $stack=[];
        $visit=function($n) use (&$visit,&$vis,&$stack,$deps): bool { if(isset($stack[$n])) return true; if(isset($vis[$n])) return false; $vis[$n]=true;$stack[$n]=true; foreach($deps[$n]??[] as $d) if($visit($d)) return true; unset($stack[$n]); return false; };
        foreach(array_keys($deps) as $n) if($visit($n)) return true; return false;
    }
}
