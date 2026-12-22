<?php
/**
 * CLI installer. Usage:
 *   php scripts/install.php \
 *     --db-dsn "mysql:host=127.0.0.1;dbname=ai_image_generator;charset=utf8mb4" \
 *     --db-user ai_app --db-pass "secret" \
 *     --admin-email admin@example.test --admin-password "StrongPass123!" \
 *     --admin-name "Owner" [--app-url https://your-domain.example]
 */
require dirname(__DIR__) . '/install/Installer.php';

$opts = getopt('', ['db-dsn:', 'db-user:', 'db-pass:', 'admin-email:', 'admin-password:', 'admin-name::', 'app-url::']);
$required = ['db-dsn', 'db-user', 'db-pass', 'admin-email', 'admin-password'];
foreach ($required as $key) {
    if (empty($opts[$key])) {
        fwrite(STDERR, "Missing --$key\n");
        exit(1);
    }
}

if (!Installer::requirementsOk()) {
    fwrite(STDERR, "Requirements not met:\n");
    foreach (Installer::check() as $c) {
        if (!$c['ok']) {
            fwrite(STDERR, "  - {$c['label']} ({$c['detail']})\n");
        }
    }
    exit(1);
}

Installer::writeEnv([
    'app_url' => $opts['app-url'] ?? 'http://localhost:8000',
    'db_dsn' => $opts['db-dsn'],
    'db_user' => $opts['db-user'],
    'db_pass' => $opts['db-pass'],
]);
$pdo = Installer::connect($opts['db-dsn'], $opts['db-user'], $opts['db-pass']);
echo "Importing schema...\n";
Installer::importSchema($pdo);
echo "Seeding reference data...\n";
Installer::seedReference($pdo);
$adminId = Installer::createAdmin(
    $pdo, $opts['admin-email'], $opts['admin-password'], $opts['admin-name'] ?? 'Administrator'
);
Installer::lock();
echo "Installed. Admin user #{$adminId}. Lock file written to install/.lock\n";
echo "Next: run php scripts/cron/worker.php (candidate for cron) and remove public/install.php after verification.\n";
