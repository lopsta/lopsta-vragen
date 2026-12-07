<?php
declare(strict_types=1);

namespace Survey\Storage;

use Survey\Http\ApiException;

final class AtomicJsonWriter
{
    public function write(string $path, array $data, bool $writeOnce = false): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
            throw new ApiException(500, 'STORAGE_CREATE_FAILED', 'Speicherverzeichnis konnte nicht erstellt werden.');
        }
        if ($writeOnce && file_exists($path)) {
            throw new ApiException(409, 'IMMUTABLE', 'Die Datei ist unveränderlich.');
        }

        $lockPath = $path . '.lock';
        $lock = fopen($lockPath, 'c+');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new ApiException(503, 'STORAGE_LOCK_FAILED', 'Speicher konnte nicht gesperrt werden.');
        }
        try {
            if ($writeOnce && file_exists($path)) {
                throw new ApiException(409, 'IMMUTABLE', 'Die Datei ist unveränderlich.');
            }
            $tmp = tempnam($dir, '.tmp-');
            if ($tmp === false) {
                throw new ApiException(500, 'STORAGE_TEMP_FAILED', 'Temporäre Datei konnte nicht erzeugt werden.');
            }
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
            $fh = fopen($tmp, 'wb');
            if ($fh === false) {
                @unlink($tmp);
                throw new ApiException(500, 'STORAGE_WRITE_FAILED', 'Datei konnte nicht geöffnet werden.');
            }
            fwrite($fh, $json);
            fflush($fh);
            if (function_exists('fsync')) { @fsync($fh); }
            fclose($fh);
            @chmod($tmp, 0660);
            if (!rename($tmp, $path)) {
                @unlink($tmp);
                throw new ApiException(500, 'STORAGE_RENAME_FAILED', 'Atomarer Schreibvorgang ist fehlgeschlagen.');
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function read(string $path): array
    {
        if (!is_file($path)) {
            throw new ApiException(404, 'NOT_FOUND', 'Datensatz nicht gefunden.');
        }
        $raw = file_get_contents($path);
        try {
            $data = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException(500, 'STORAGE_CORRUPT', 'Gespeicherte JSON-Datei ist beschädigt.');
        }
        if (!is_array($data)) {
            throw new ApiException(500, 'STORAGE_CORRUPT', 'Gespeicherter Datensatz ist ungültig.');
        }
        return $data;
    }
}
