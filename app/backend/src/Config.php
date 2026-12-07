<?php
declare(strict_types=1);

namespace Survey;

final class Config
{
    public function __construct(
        public readonly string $dataRoot,
        public readonly string $baseUrl,
        public readonly string $invitationPepper,
        public readonly string $journalKey,
        public readonly bool $requireHttps,
        public readonly int $participantSessionTtl,
    ) {}

    public static function fromEnvironment(): self
    {
        $file = (string) (getenv('SURVEY_CONFIG_FILE') ?: '/etc/survey-system/config.php');
        $fileConfig = [];
        if (is_file($file)) {
            $loaded = require $file;
            if (is_array($loaded)) $fileConfig = $loaded;
        }
        $get = static function (string $env, string $key, mixed $default) use ($fileConfig): mixed {
            $value = getenv($env);
            if ($value !== false && $value !== '') return $value;
            return $fileConfig[$key] ?? $default;
        };

        $root = rtrim((string) $get('SURVEY_DATA_ROOT', 'dataRoot', dirname(__DIR__, 2) . '/data'), '/');
        $baseUrl = rtrim((string) $get('SURVEY_BASE_URL', 'baseUrl', 'http://localhost:8080'), '/');
        $pepper = (string) $get('SURVEY_INVITATION_PEPPER', 'invitationPepper', 'development-only-change-me-invitation-pepper');
        $journalKey = (string) $get('SURVEY_JOURNAL_KEY', 'journalKey', 'development-only-change-me-journal-key');
        $requireHttps = filter_var((string) $get('SURVEY_REQUIRE_HTTPS', 'requireHttps', '0'), FILTER_VALIDATE_BOOL);
        $ttl = max(900, (int) $get('SURVEY_PARTICIPANT_SESSION_TTL', 'participantSessionTtl', 14400));

        return new self($root, $baseUrl, $pepper, $journalKey, $requireHttps, $ttl);
    }
}
