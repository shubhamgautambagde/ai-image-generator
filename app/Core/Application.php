<?php
/**
 * Application bootstrap, autoloader and route executor. No framework: one front
 * controller, explicit route arrays, plain controller classes.
 */
class Application
{
    private static array $classDirs = [
        'Core'        => 'app/Core',
        'Services'    => 'app/Services',
        'Models'      => 'app/Models',
        'Middleware'  => 'app/Middleware',
        'Validation'  => 'app/Validation',
        'Provider'    => 'app/Services/Provider',
        'Controllers' => 'app/Controllers',
    ];

    public static function run(): void
    {
        define('APP_ROOT', dirname(__DIR__, 2));
        date_default_timezone_set('UTC');
        spl_autoload_register([self::class, 'autoload']);

        Config::load([APP_ROOT . '/config/config.default.php', APP_ROOT . '/config/env.php']);
        self::registerErrorHandlers();

        $db = Config::get('db', []);
        if (!empty($db['dsn'])) {
            Database::configure($db);
        }

        $request = new Request();
        RequestContext::set($request);
        self::startSession();
        SecurityHeaders::apply();

        require APP_ROOT . '/routes/web.php';
        require APP_ROOT . '/routes/api.php';

        Router::dispatch($request);
    }

    public static function bootCli(): void
    {
        if (!defined('APP_ROOT')) {
            define('APP_ROOT', dirname(__DIR__, 2));
        }
        date_default_timezone_set('UTC');
        spl_autoload_register([self::class, 'autoload']);
        Config::load([APP_ROOT . '/config/config.default.php', APP_ROOT . '/config/env.php']);
        $db = Config::get('db', []);
        if (!empty($db['dsn'])) {
            Database::configure($db);
        }
    }

    public static function autoload(string $class): void
    {
        foreach (self::$classDirs as $prefix => $dir) {
            $file = APP_ROOT . '/' . $dir . '/' . $class . '.php';
            if (is_file($file)) {
                require_once $file;
                return;
            }
        }
        // Controllers/Admin subdirectory
        $adminFile = APP_ROOT . '/app/Controllers/Admin/' . $class . '.php';
        if (is_file($adminFile)) {
            require_once $adminFile;
        }
    }

    private static function startSession(): void
    {
        $https = (!empty($_SERVER['HTTPS'] && $_SERVER['HTTPS'] !== 'off'))
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $lifetime = (int)Config::get('app.session_lifetime', 10800);
        session_name(Config::get('app.session_name', 'PFSESSID'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        // Idle expiry
        if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $lifetime) {
            Auth::logout();
        }
        $_SESSION['last_activity'] = time();
    }

    public static function runRoute(array $route, Request $request, array $vars): void
    {
        // CSRF for state-changing browser requests; JSON sends X-CSRF-Token header.
        $stateChanging = in_array($request->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        if ($stateChanging && ($route['csrf'] ?? true)) {
            if (!Csrf::check($request->csrfToken())) {
                if ($request->wantsJson()) {
                    Response::fail('csrf_invalid', 'Your session expired. Reload the page and try again.', 419);
                }
                Flash::add('error', 'Your form session expired. Please try again.');
                Response::redirect($request->header('Referer', '/'));
            }
        }

        if (!empty($route['auth']) && !Auth::check()) {
            if ($request->wantsJson()) {
                Response::fail('unauthenticated', 'Please sign in to continue.', 401);
            }
            Flash::add('info', 'Please sign in to access this area.');
            Response::redirect(route('login'));
        }

        if (!empty($route['permission']) && !Auth::can($route['permission'])) {
            Response::forbidden();
        }

        [$controller, $action] = $route['handler'];
        if (!class_exists($controller) || !method_exists($controller, $action)) {
            Response::serverError('Route handler is misconfigured.');
        }
        $controller = new $controller();
        $controller->$action($request, $vars);
    }

    private static function registerErrorHandlers(): void
    {
        $debug = (bool)Config::get('app.debug', false);
        error_reporting(E_ALL);
        set_exception_handler(function (Throwable $e) use ($debug) {
            Logger::error('Uncaught exception', [
                'class' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            if ($debug) {
                http_response_code(500);
                header('Content-Type: text/plain; charset=utf-8');
                echo (string)$e;
                exit;
            }
            Response::serverError();
        });
        set_error_handler(function (int $severity, string $message, string $file, int $line) use ($debug) {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            Logger::warning('PHP error', ['severity' => $severity, 'message' => $message, 'file' => $file, 'line' => $line]);
            if ($debug) {
                return false;
            }
            return true;
        });
    }
}
