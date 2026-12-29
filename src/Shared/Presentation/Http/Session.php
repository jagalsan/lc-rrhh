<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation\Http;

final class Session
{
    public const IDLE_TIMEOUT_SECONDS = 7200;
    private const LAST_ACTIVITY_KEY = 'last_activity';
    private const FLASH_KEY = 'flashes';

    public function start(bool $secureCookie): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string) self::IDLE_TIMEOUT_SECONDS);
        session_name('lc_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $this->expireWhenIdle();
    }

    public function get(string $key): mixed
    {
        return $_SESSION[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public function destroy(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public function remember(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function pull(string $key): mixed
    {
        $value = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return $value;
    }

    public function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type: string, message: string}> */
    public function pullFlashes(): array
    {
        $flashes = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);

        return is_array($flashes) ? array_values($flashes) : [];
    }

    private function expireWhenIdle(): void
    {
        $last = $_SESSION[self::LAST_ACTIVITY_KEY] ?? null;
        if (is_int($last) && time() - $last > self::IDLE_TIMEOUT_SECONDS) {
            $this->destroy();
        }
        $_SESSION[self::LAST_ACTIVITY_KEY] = time();
    }
}
