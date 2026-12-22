<?php
/** Global view/helper functions. Loaded once at bootstrap. */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function h(?string $value): string
{
    return e($value);
}

function config(string $key, $default = null)
{
    return Config::get($key, $default);
}

function setting(string $key, $default = null)
{
    return SettingsService::get($key, $default);
}

function route(string $name, array $params = []): string
{
    return Router::url($name, $params);
}

function old(string $key, $default = ''): string
{
    $old = $_SESSION['_old'][$key] ?? $default;
    return is_array($old) ? '' : e((string)$old);
}

function redirect_old(): void
{
    unset($_SESSION['_old']);
}

function slugify(string $text): string
{
    $text = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $text), '-'));
    return $text === '' ? 'item' : $text;
}

function money_format($amount, ?string $currency = null): string
{
    $currency = $currency ?: config('app.currency', 'INR');
    if (function_exists('numfmt_create') && class_exists('NumberFormatter')) {
        $c = numfmt_create('en_US', NumberFormatter::CURRENCY);
        if ($c) {
            return numfmt_format_currency($c, (float)$amount, $currency);
        }
    }
    return sprintf('%s %.2f', $currency, (float)$amount);
}

function time_ago(string $datetime, ?int $now = null): string
{
    $now = $now ?: time();
    $ts = strtotime($datetime);
    $diff = max(0, $now - $ts);
    $units = [
        31536000 => 'year', 2592000 => 'month', 604800 => 'week',
        86400 => 'day', 3600 => 'hour', 60 => 'minute',
    ];
    foreach ($units as $sec => $name) {
        if ($diff >= $sec) {
            $n = (int)floor($diff / $sec);
            return sprintf('%d %s%s ago', $n, $name, $n > 1 ? 's' : '');
        }
    }
    return 'just now';
}

function display_date(?string $datetime, string $format = 'Y-m-d H:i'): string
{
    if (!$datetime) {
        return '—';
    }
    $tz = new DateTimeZone(Auth::user()['timezone'] ?? 'UTC');
    try {
        $dt = new DateTime($datetime, new DateTimeZone('UTC'));
        $dt->setTimezone($tz);
        return $dt->format($format);
    } catch (Throwable $ex) {
        return e($datetime);
    }
}

function flash_all_html(): string
{
    $html = '';
    foreach (Flash::all() as $type => $messages) {
        foreach ($messages as $message) {
            $html .= '<div class="flash flash-' . e($type) . '" role="status">' . e($message) . '</div>';
        }
    }
    return $html;
}

function asset_url(string $path): string
{
    $base = rtrim(config('app.url', ''), '/');
    return $base . '/assets/' . ltrim($path, '/');
}

function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}
