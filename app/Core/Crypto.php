<?php
/**
 * Authenticated encryption (AES-256-CBC + HMAC-SHA256) for provider secrets stored in
 * the settings table. Key comes from config/app_key (hex, 32 bytes raw).
 */
class Crypto
{
    private static function key(): string
    {
        $hex = Config::get('app_key', '');
        $bin = @hex2bin($hex);
        if ($bin === false || strlen($bin) !== 32) {
            // Fallback derive a stable key from string so installs still function;
            // production installer must generate a proper 32-hex key.
            $bin = hash('sha256', (string)$hex, true);
        }
        return $bin;
    }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plain, 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, $iv);
        $mac = hash_hmac('sha256', $iv . $cipher, self::key(), true);
        return base64_encode($iv . $mac . $cipher);
    }

    public static function decrypt(string $encoded): ?string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 49) {
            return null;
        }
        $iv = substr($raw, 0, 16);
        $mac = substr($raw, 16, 32);
        $cipher = substr($raw, 48);
        $expected = hash_hmac('sha256', $iv . $cipher, self::key(), true);
        if (!hash_equals($expected, $mac)) {
            return null;
        }
        $plain = openssl_decrypt($cipher, 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, $iv);
        return $plain === false ? null : $plain;
    }
}
