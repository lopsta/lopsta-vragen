<?php
declare(strict_types=1);

namespace Survey\Support;

final class Util
{
    public static function randomId(string $prefix = '', int $bytes = 16): string
    {
        return $prefix . bin2hex(random_bytes($bytes));
    }

    public static function base64urlEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    public static function now(): string
    {
        return (new \DateTimeImmutable('now'))->format(DATE_ATOM);
    }

    public static function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?: 'survey';
        return trim($value, '-') ?: 'survey';
    }

    public static function deepCopy(array $value): array
    {
        return json_decode(json_encode($value, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
