<?php
declare(strict_types=1);

namespace Survey\Storage;

use Survey\Config;
use Survey\Http\ApiException;

final class Paths
{
    public function __construct(private readonly Config $config) {}

    public function root(): string { return $this->config->dataRoot; }

    public function ensureRoot(): void
    {
        foreach (['surveys','access','responses','outbox','reports','audit','runtime/locks','runtime/transactions','runtime/rate-limit','system'] as $dir) {
            $path = $this->root() . '/' . $dir;
            if (!is_dir($path) && !mkdir($path, 0770, true) && !is_dir($path)) {
                throw new \RuntimeException('Verzeichnis konnte nicht erstellt werden: ' . $path);
            }
        }
    }

    public function safeId(string $id): string
    {
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{1,127}$/', $id)) {
            throw new ApiException(400, 'ID_INVALID', 'Ungültiger Bezeichner.');
        }
        return $id;
    }

    public function surveyDir(string $surveyId): string { return $this->root() . '/surveys/' . $this->safeId($surveyId); }
    public function surveyFile(string $surveyId): string { return $this->surveyDir($surveyId) . '/survey.json'; }
    public function surveyDigestFile(string $surveyId): string { return $this->surveyDir($surveyId) . '/survey.sha256'; }
    public function participantDir(string $surveyId): string { return $this->root() . '/access/' . $this->safeId($surveyId) . '/participants'; }
    public function entitlementDir(string $surveyId): string { return $this->root() . '/access/' . $this->safeId($surveyId) . '/entitlements'; }
    public function responseDir(string $surveyId): string { return $this->root() . '/responses/' . $this->safeId($surveyId); }
    public function outboxDir(string $surveyId, string $kind = ''): string {
        $base = $this->root() . '/outbox/' . $this->safeId($surveyId);
        return $kind === '' ? $base : $base . '/' . $this->safeId($kind);
    }
    public function reportDir(string $surveyId): string { return $this->root() . '/reports/' . $this->safeId($surveyId); }
    public function auditFile(string $surveyId): string { return $this->root() . '/audit/' . $this->safeId($surveyId) . '/audit.jsonl'; }
    public function lockFile(string $name): string { return $this->root() . '/runtime/locks/' . hash('sha256', $name) . '.lock'; }
    public function transactionDir(): string { return $this->root() . '/runtime/transactions'; }
    public function adminFile(): string { return $this->root() . '/system/admin.json'; }
}
