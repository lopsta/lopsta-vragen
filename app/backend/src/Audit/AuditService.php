<?php
declare(strict_types=1);

namespace Survey\Audit;

use Survey\Storage\Paths;
use Survey\Support\Util;

final class AuditService
{
    public function __construct(private readonly Paths $paths) {}

    public function log(array $survey, string $event, array $meta = []): void
    {
        if (($survey['mode'] ?? '') === 'anonymous') { return; }
        $path = $this->paths->auditFile((string)$survey['id']);
        $dir = dirname($path);
        if (!is_dir($dir)) { mkdir($dir, 0770, true); }
        $entry = ['at' => Util::now(), 'event' => $event, 'meta' => $this->sanitize($meta)];
        file_put_contents($path, json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
    }

    private function sanitize(array $meta): array
    {
        unset($meta['answers'], $meta['comments'], $meta['token'], $meta['password'], $meta['ip'], $meta['userAgent']);
        return $meta;
    }
}
