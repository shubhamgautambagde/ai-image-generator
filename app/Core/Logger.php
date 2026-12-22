<?php
/** File logger under storage/logs; secrets are redacted before write. */
class Logger
{
    private static array $redactKeys = ['password', 'passwd', 'api_key', 'apikey', 'secret', 'token', 'authorization'];

    public static function write(string $level, string $message, array $context = []): void
    {
        $dir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $context = self::redact($context);
        $line = sprintf(
            "[%s] %s.%s %s %s\n",
            gmdate('Y-m-d H:i:s'),
            strtoupper($level),
            php_sapi_name() === 'cli' ? 'CLI' : 'WEB',
            $message,
            $context ? json_encode($context, JSON_UNESCAPED_UNICODE) : ''
        );
        @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $m, array $c = []): void { self::write('info', $m, $c); }
    public static function warning(string $m, array $c = []): void { self::write('warning', $m, $c); }
    public static function error(string $m, array $c = []): void { self::write('error', $m, $c); }

    private static function redact(array $context): array
    {
        foreach ($context as $k => $v) {
            if (is_array($v)) {
                $context[$k] = self::redact($v);
            } elseif (in_array(strtolower((string)$k), self::$redactKeys, true)) {
                $context[$k] = '***redacted***';
            }
        }
        return $context;
    }
}
