<?php
declare(strict_types=1);

class Auth
{
    private const SESSION_KEY = 'auth_user';
    private const LAST_ACTIVITY_KEY = 'auth_last_activity';

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $user = $_SESSION[self::SESSION_KEY] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return isset($user['id']) ? (int) $user['id'] : null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return ($user['role'] ?? null) === 'admin';
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        self::refreshUser($user);
        $_SESSION[self::LAST_ACTIVITY_KEY] = time();
    }

    public static function refreshUser(array $user): void
    {
        unset($user['password_hash']);
        $_SESSION[self::SESSION_KEY] = $user;
    }

    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        unset(
            $_SESSION[self::SESSION_KEY],
            $_SESSION[self::LAST_ACTIVITY_KEY],
            $_SESSION['csrf_token']
        );

        session_regenerate_id(true);
    }
}
