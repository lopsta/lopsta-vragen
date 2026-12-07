<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$services = require $root . '/backend/bootstrap.php';
$paths = $services['paths'];
$writer = $services['writer'];
$participants = $services['participants'];
$outbox = $services['outbox'];
$validator = $services['validator'];

$source = $root . '/testdata/survey-5x5-verteidigung.json';
$survey = json_decode((string)file_get_contents($source), true, 512, JSON_THROW_ON_ERROR);
$now = new DateTimeImmutable('now');
$survey['startAt'] = $now->modify('-1 day')->format(DATE_ATOM);
$survey['expiresAt'] = $now->modify('+180 days')->setTime(18, 0)->format(DATE_ATOM);
$survey['publishedAt'] = $now->format(DATE_ATOM);
$survey['state'] = 'published';

$validation = $validator->validate($survey);
if (count($validation['errors']) > 0) {
    fwrite(STDERR, "5X5-Survey ist fachlich nicht valide:\n" . json_encode($validation['errors'], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) . "\n");
    exit(2);
}

$surveyFile = $paths->surveyFile((string)$survey['id']);
if (!is_file($surveyFile)) {
    @mkdir(dirname($surveyFile), 0770, true);
    $writer->write($surveyFile, $survey, true);
    file_put_contents($paths->surveyDigestFile((string)$survey['id']), hash_file('sha256', $surveyFile) . "\n", LOCK_EX);
    echo "5X5-Verteidigung installiert.\n";
} else {
    $survey = $writer->read($surveyFile);
    echo "5X5-Verteidigung ist bereits vorhanden; Survey-Datei bleibt unverändert.\n";
}

$dummy = [
    ['email'=>'dummy01@example.test','lastName'=>'Eins','firstName'=>'Dummy','title'=>'Dr.','customFields'=>[]],
    ['email'=>'dummy02@example.test','lastName'=>'Zwei','firstName'=>'Dummy','title'=>'','customFields'=>[]],
    ['email'=>'dummy03@example.test','lastName'=>'Drei','firstName'=>'Dummy','title'=>'','customFields'=>[]],
];
$existing = [];
foreach ($participants->list($survey) as $p) $existing[strtolower((string)$p['email'])] = true;
foreach ($dummy as $row) {
    if (!isset($existing[strtolower($row['email'])])) $participants->add($survey, $row);
}
$outbox->invitations($survey);

$credentialFile = $root . '/5X5-CREDENTIALS.md';
$text = "# 5X5-Verteidigung – Dummy-Zugänge\n\n";
$text .= "Diese Datei enthält ausschließlich die drei synthetischen Testzugänge. Die Umfrage selbst ist anonym: Einladungsdaten und finale Antworten werden technisch getrennt gespeichert. Vor dem produktiven Versand sind die Dummy-Zugänge zu löschen bzw. nicht zu verwenden.\n\n";
foreach (glob($paths->outboxDir((string)$survey['id'], 'invitations') . '/*.md') ?: [] as $file) {
    $raw = (string)file_get_contents($file);
    if (str_contains($raw, 'dummy01@example.test') || str_contains($raw, 'dummy02@example.test') || str_contains($raw, 'dummy03@example.test')) {
        $text .= "## " . basename($file) . "\n\n```text\n" . $raw . "```\n\n";
    }
}
file_put_contents($credentialFile, $text, LOCK_EX);
echo "Drei anonyme Dummy-Einladungen erzeugt. Zugangsdaten: {$credentialFile}\n";
