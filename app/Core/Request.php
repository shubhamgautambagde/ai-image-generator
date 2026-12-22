<?php
/**
 * Immutable-ish HTTP request wrapper. Path derived from REQUEST_URI without query
 * string; JSON body parsed when Content-Type asks for it.
 */
class Request
{
    public string $method;
    public string $path;
    public array $query;
    public array $body;
    public array $json;
    public array $headers;
    public array $files;

    public function __construct()
    {
        $this->method = strtoupper($_POST['_method'] ?? $_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $this->path   = rtrim($uri, '/') === '' ? '/' : rtrim($uri, '/');
        $this->query  = $_GET;
        $this->body   = $_POST;
        $this->files  = $_FILES;
        $this->json   = [];
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $this->json = $decoded;
                $this->body = array_merge($this->body, $decoded);
            }
        }
        $this->headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $this->headers[$name] = $value;
            }
        }
    }

    public function input(?string $key = null, $default = null)
    {
        if ($key === null) {
            return array_merge($this->query, $this->json, $this->body);
        }
        return $this->body[$key] ?? $this->json[$key] ?? $this->query[$key] ?? $default;
    }

    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }

    public function header(string $name, $default = null): ?string
    {
        return $this->headers[$name] ?? $default;
    }

    public function wantsJson(): bool
    {
        $accept = $this->header('Accept', '');
        return str_contains($accept, 'application/json')
            || str_contains($this->header('Content-Type', ''), 'application/json')
            || !empty($this->json);
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function userAgent(): string
    {
        return substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    }

    public function csrfToken(): ?string
    {
        if (!empty($this->body['csrf_token'])) {
            return $this->body['csrf_token'];
        }
        foreach ($this->headers as $name => $value) {
            if (strcasecmp($name, 'X-CSRF-Token') === 0) {
                return $value;
            }
        }
        return null;
    }
}
