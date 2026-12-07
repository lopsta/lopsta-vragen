<?php
declare(strict_types=1);

namespace Survey\Security;

use Survey\Config;
use Survey\Http\ApiException;
use Survey\Storage\AtomicJsonWriter;
use Survey\Storage\Paths;

final class SessionManager
{
    public function __construct(
        private readonly Config $config,
        private readonly Paths $paths,
        private readonly AtomicJsonWriter $writer,
    ) {}

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) { return; }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('survey_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $this->config->requireHttps,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    public function login(string $username, string $password): string
    {
        $admin = $this->writer->read($this->paths->adminFile());
        if (!hash_equals((string) ($admin['username'] ?? ''), $username) || !password_verify($password, (string) ($admin['passwordHash'] ?? ''))) {
            usleep(250000);
            throw new ApiException(401, 'LOGIN_INVALID', 'Benutzername oder Passwort ist ungültig.');
        }
        session_regenerate_id(true);
        $_SESSION['admin'] = ['username' => $username, 'loggedInAt' => time()];
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
        return $_SESSION['csrf'];
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool)$p['secure'], (bool)$p['httponly']);
        }
        session_destroy();
    }

    public function requireAdmin(): void
    {
        if (!isset($_SESSION['admin'])) { throw new ApiException(401, 'AUTH_REQUIRED', 'Anmeldung erforderlich.'); }
    }

    public function csrf(): string
    {
        $this->requireAdmin();
        return (string) ($_SESSION['csrf'] ?? '');
    }

    public function requireCsrf(): void
    {
        $this->requireAdmin();
        $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if ($provided === '' || !hash_equals($this->csrf(), $provided)) {
            throw new ApiException(403, 'CSRF_INVALID', 'CSRF-Prüfung fehlgeschlagen.');
        }
    }

    public function participantLogin(array $payload): void
    {
        session_regenerate_id(true);
        $_SESSION['participant'] = $payload + ['verifiedAt' => time(), 'expiresAtEpoch' => time() + $this->config->participantSessionTtl];
    }

    public function participant(): array
    {
        $p = $_SESSION['participant'] ?? null;
        if (!is_array($p) || (int)($p['expiresAtEpoch'] ?? 0) < time()) {
            unset($_SESSION['participant']);
            throw new ApiException(401, 'PARTICIPANT_SESSION_REQUIRED', 'Teilnahmesitzung ist nicht mehr gültig.');
        }
        return $p;
    }
}
