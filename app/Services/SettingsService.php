<?php
/**
 * Key/value application settings backed by the `settings` table. Secrets (provider API
 * keys) are encrypted with Crypto and never exposed to browser templates.
 */
class SettingsService
{
    private static array $cache = [];
    private static bool $loaded = false;

    private static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        try {
            $rows = Database::pdo()->query('SELECT skey, svalue, stype, secret FROM settings')->fetchAll();
            foreach ($rows as $row) {
                self::$cache[$row['skey']] = $row;
            }
        } catch (Throwable $e) {
            // Settings table absent (pre-install); fall back to defaults silently.
            self::$cache = [];
        }
        self::$loaded = true;
    }

    public static function get(string $key, $default = null)
    {
        self::load();
        if (!isset(self::$cache[$key])) {
            return $default;
        }
        $row = self::$cache[$key];
        if ((int)$row['secret'] === 1) {
            return Crypto::decrypt((string)$row['svalue']) ?? $default;
        }
        return match ($row['stype']) {
            'int'    => (int)$row['svalue'],
            'bool'   => $row['svalue'] === '1',
            'json'   => json_decode((string)$row['svalue'], true) ?? $default,
            default  => (string)$row['svalue'],
        };
    }

    public static function set(string $key, $value, string $type = 'string', bool $secret = false): void
    {
        if ($secret) {
            $stored = Crypto::encrypt((string)$value);
        } else {
            $stored = match ($type) {
                'bool'  => $value ? '1' : '0',
                'int'   => (string)(int)$value,
                'json'  => json_encode($value, JSON_UNESCAPED_UNICODE),
                default => (string)$value,
            };
        }
        $pdo = Database::pdo();
        $pdo->prepare(
            'INSERT INTO settings (skey, svalue, stype, secret, updated_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE svalue = VALUES(svalue), stype = VALUES(stype), secret = VALUES(secret), updated_at = UTC_TIMESTAMP()'
        )->execute([$key, $stored, $type, $secret ? 1 : 0]);
        self::$cache[$key] = ['skey' => $key, 'svalue' => $stored, 'stype' => $type, 'secret' => $secret ? 1 : 0];
    }

    public static function group(string $prefix): array
    {
        self::load();
        $out = [];
        foreach (self::$cache as $key => $row) {
            if (str_starts_with($key, $prefix)) {
                $out[$key] = self::get($key);
            }
        }
        return $out;
    }
}
