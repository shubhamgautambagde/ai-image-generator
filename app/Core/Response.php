<?php
/**
 * Response helpers. JSON shape is consistent for Fetch callers:
 * { ok: bool, data: mixed, error: {code, message} }
 */
class Response
{
    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function ok($data = null, string $message = ''): void
    {
        self::json(['ok' => true, 'data' => $data, 'message' => $message]);
    }

    public static function fail(string $code, string $message, int $status = 400, $data = null): void
    {
        self::json(['ok' => false, 'error' => ['code' => $code, 'message' => $message], 'data' => $data], $status);
    }

    public static function redirect(string $url, int $status = 302): void
    {
        http_response_code($status);
        header('Location: ' . $url);
        exit;
    }

    public static function notFound(): void
    {
        http_response_code(404);
        View::render('public/404', ['title' => 'Page not found'], 'public');
        exit;
    }

    public static function forbidden(): void
    {
        http_response_code(403);
        if (RequestContext::current() && RequestContext::current()->wantsJson()) {
            self::fail('forbidden', 'You are not allowed to perform this action.', 403);
        }
        View::render('partials/error', [
            'title'   => 'Access denied',
            'code'    => 403,
            'message' => 'You do not have permission to view this page.',
        ], 'public');
        exit;
    }

    public static function serverError(string $message = 'Internal server error'): void
    {
        http_response_code(500);
        if (RequestContext::current() && RequestContext::current()->wantsJson()) {
            self::fail('server_error', $message, 500);
        }
        View::render('partials/error', ['title' => 'Error', 'code' => 500, 'message' => $message], 'public');
        exit;
    }
}
