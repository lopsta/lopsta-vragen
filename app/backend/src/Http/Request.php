<?php
declare(strict_types=1);

namespace Survey\Http;

final class Request
{
    public readonly string $method;
    public readonly string $path;
    public readonly array $query;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $this->query = $_GET;
    }

    public function json(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException(400, 'JSON_INVALID', 'Der Request enthält kein gültiges JSON.');
        }
        if (!is_array($decoded)) {
            throw new ApiException(400, 'JSON_OBJECT_REQUIRED', 'Es wird ein JSON-Objekt erwartet.');
        }
        return $decoded;
    }
}
