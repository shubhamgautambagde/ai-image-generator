<?php
class TestAssert
{
    public static int $pass = 0;
    public static int $fail = 0;
    public static array $messages = [];

    public static function true($condition, string $message): void
    {
        if ($condition) {
            self::$pass++;
        } else {
            self::$fail++;
            self::$messages[] = 'FAIL: ' . $message;
        }
    }

    public static function equals($expected, $actual, string $message): void
    {
        self::true($expected === $actual, $message . " (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")");
    }

    public static function summary(): array
    {
        return [self::$pass, self::$fail, self::$messages];
    }
}
