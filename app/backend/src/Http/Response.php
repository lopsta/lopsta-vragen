<?php
declare(strict_types=1);

namespace Survey\Http;

final class Response
{
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    public static function file(string $path, string $contentType, string $downloadName): never
    {
        if (!is_file($path)) {
            throw new ApiException(404, 'FILE_NOT_FOUND', 'Datei nicht gefunden.');
        }
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . addslashes($downloadName) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
