<?php
declare(strict_types=1);

class Flash
{
    private const SESSION_KEY = 'flash_messages';

    public static function add(string $type, string $msg): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION[self::SESSION_KEY][] = [
            'type' => $type,
            'message' => $msg,
        ];
    }

    /**
     * @return array<int, array{type: string, message: string}>
     */
    public static function all(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $messages = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);

        return is_array($messages) ? $messages : [];
    }
}