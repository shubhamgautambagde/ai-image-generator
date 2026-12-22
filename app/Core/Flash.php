<?php
/** One-shot flash messages (success/error/info) consumed at render. */
class Flash
{
    public static function add(string $type, string $message): void
    {
        $_SESSION['_flash'][$type][] = $message;
    }

    public static function take(string $type): array
    {
        $messages = $_SESSION['_flash'][$type] ?? [];
        unset($_SESSION['_flash'][$type]);
        return $messages;
    }

    public static function all(): array
    {
        $all = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $all;
    }
}
