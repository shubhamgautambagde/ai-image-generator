<?php
/**
 * Tiny static router. Route entries:
 *   ['method'=>'GET', 'path'=>'/gallery/{id}', 'handler'=>['GalleryController','detail'],
 *    'auth'=>true, 'permission'=>'assets.view.own', 'csrf'=>false, 'name'=>'gallery.detail']
 */
class Router
{
    private static array $routes = [];
    private static array $named = [];

    public static function register(array $routes): void
    {
        foreach ($routes as $route) {
            self::$routes[] = $route;
            if (!empty($route['name'])) {
                self::$named[$route['name']] = $route;
            }
        }
    }

    public static function dispatch(Request $request): void
    {
        $method = $request->method;
        foreach (self::$routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            $vars = self::match($route['path'], $request->path);
            if ($vars === null) {
                continue;
            }
            Application::runRoute($route, $request, $vars);
            return;
        }
        Response::notFound();
    }

    private static function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        if (preg_match($regex, $path, $matches)) {
            $vars = [];
            foreach ($matches as $k => $v) {
                if (is_string($k)) {
                    $vars[$k] = $v;
                }
            }
            return $vars;
        }
        return null;
    }

    public static function url(string $name, array $params = []): string
    {
        if (!isset(self::$named[$name])) {
            return '/';
        }
        $path = self::$named[$name]['path'];
        foreach ($params as $key => $value) {
            $path = str_replace('{' . $key . '}', rawurlencode((string)$value), $path);
        }
        return $path;
    }
}
