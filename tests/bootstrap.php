<?php
/** Shared test bootstrap: autoloads app classes, points PDO at the test database. */
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}
require APP_ROOT . '/app/Bootstrap.php';

spl_autoload_register(function (string $class): void {
    $dirs = ['Core' => 'app/Core', 'Services' => 'app/Services', 'Models' => 'app/Models',
             'Middleware' => 'app/Middleware', 'Validation' => 'app/Validation',
             'Provider' => 'app/Services/Provider', 'Controllers' => 'app/Controllers'];
    foreach ($dirs as $dir) {
        $file = APP_ROOT . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
    $admin = APP_ROOT . '/app/Controllers/Admin/' . $class . '.php';
    if (is_file($admin)) {
        require_once $admin;
    }
});

Config::load([APP_ROOT . '/config/config.default.php']);
$dsn = getenv('TEST_DSN') ?: 'mysql:host=127.0.0.1;dbname=ai_test;charset=utf8mb4';
Config::set('db.dsn', $dsn);
Config::set('db.user', getenv('TEST_DB_USER') ?: 'ai_app');
Config::set('db.password', getenv('TEST_DB_PASSWORD') ?: 'ai_app_local_pw');
Config::set('app.debug', true);
date_default_timezone_set('UTC');
