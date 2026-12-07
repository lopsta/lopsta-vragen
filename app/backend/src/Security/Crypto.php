<?php
declare(strict_types=1);

namespace Survey\Security;

use Survey\Config;
use Survey\Support\Util;

final class Crypto
{
    private const PASSWORD_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly Config $config) {}

    public function invitationToken(): string
    {
        return Util::base64urlEncode(random_bytes(32));
    }

    public function tokenVerifier(string $token): string
    {
        return hash_hmac('sha256', $token, $this->config->invitationPepper);
    }

    public function invitationPassword(): string
    {
        $parts = [];
        for ($g = 0; $g < 3; $g++) {
            $part = '';
            for ($i = 0; $i < 4; $i++) {
                $part .= self::PASSWORD_ALPHABET[random_int(0, strlen(self::PASSWORD_ALPHABET) - 1)];
            }
            $parts[] = $part;
        }
        return implode('-', $parts);
    }

    public function encryptJournal(array $payload): string
    {
        $key = hash('sha256', $this->config->journalKey, true);
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $cipher = sodium_crypto_secretbox(json_encode($payload, JSON_THROW_ON_ERROR), $nonce, $key);
            return 'sodium:' . base64_encode($nonce . $cipher);
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(json_encode($payload, JSON_THROW_ON_ERROR), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return 'openssl:' . base64_encode($iv . $tag . $cipher);
    }

    public function decryptJournal(string $encoded): array
    {
        [$kind, $body] = array_pad(explode(':', $encoded, 2), 2, '');
        $raw = base64_decode($body, true);
        $key = hash('sha256', $this->config->journalKey, true);
        if ($raw === false) { throw new \RuntimeException('Ungültiger Journalinhalt.'); }
        if ($kind === 'sodium' && function_exists('sodium_crypto_secretbox_open')) {
            $nonceLen = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
            $plain = sodium_crypto_secretbox_open(substr($raw, $nonceLen), substr($raw, 0, $nonceLen), $key);
        } elseif ($kind === 'openssl') {
            $iv = substr($raw, 0, 12); $tag = substr($raw, 12, 16); $cipher = substr($raw, 28);
            $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        } else {
            throw new \RuntimeException('Unbekanntes Journalformat.');
        }
        if ($plain === false) { throw new \RuntimeException('Journal konnte nicht entschlüsselt werden.'); }
        return json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
    }
}
