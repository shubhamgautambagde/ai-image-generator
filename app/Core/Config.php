<?php
/** Configuration registry: defaults merged with env-specific overrides. */
class Config
{
    private static array $items = [];

    public static function load(array $files): void
    {
        foreach ($files as $file) {
            if (is_file($file)) {
                $data = require $file;
                if (is_array($data)) {
                    self::$items = array_replace_recursive(self::$items, $data);
                }
            }
        }
    }

    public static function get(string $key, $default = null)
    {
        $parts = explode('.', $key);
        $value = self::$items;
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public static function set(string $key, $value): void
    {
        $parts = explode('.', $key);
        $ref = &self::$items;
        foreach ($parts as $part) {
            if (!isset($ref[$part]) || !is_array($ref[$part])) {
                $ref[$part] = [];
            }
            $ref = &$ref[$part];
        }
        $ref = $value;
    }

    public static function all(): array
    {
        return self::$items;
    }
}
