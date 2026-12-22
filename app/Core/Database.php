<?php
/**
 * PDO connection factory / singleton. Prepared statements everywhere; no emulation
 * of prepares for MySQL (native prepares = real parameter binding).
 */
class Database
{
    private static ?PDO $pdo = null;
    private static array $config = [];

    public static function configure(array $config): void
    {
        self::$config = $config;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        self::$pdo = self::make(
            self::$config['dsn'] ?? '',
            self::$config['user'] ?? '',
            self::$config['password'] ?? ''
        );
        return self::$pdo;
    }

    public static function make(string $dsn, string $user, string $pass, array $options = []): PDO
    {
        $defaults = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];
        $pdo = new PDO($dsn, $user, $pass, $options + $defaults);
        $pdo->exec("SET time_zone = '+00:00'");
        return $pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }
}
