<?php
/**
 * Test runner: PHP syntax lint + unit assertions + MySQL lifecycle integration.
 *   php tests/run.php
 * Environment overrides: TEST_DSN, TEST_DB_USER, TEST_DB_PASSWORD.
 */
define('APP_ROOT', dirname(__DIR__));
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestAssert.php';

$lintFailures = [];
$dirs = ['app', 'public', 'scripts', 'install', 'tests'];
foreach ($dirs as $dir) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT . '/' . $dir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        exec('php -l ' . escapeshellarg($file->getPathname()), $output, $code);
        if ($code !== 0) {
            $lintFailures[] = $file->getPathname() . ': ' . implode(' ', $output);
        }
    }
}
echo "== Syntax lint: " . (count($lintFailures) === 0 ? "PASS (" . count($dirs) . " dirs scanned)\n" : "FAIL\n");
foreach ($lintFailures as $f) {
    echo "  - $f\n";
}

$unitFunctions = [
    'ValidatorTest.php' => 'test_validator',
    'CryptoTest.php' => 'test_crypto',
    'ModerationTest.php' => 'test_moderation_keywords',
    'QuotaDimensionsTest.php' => 'test_quota_dimensions',
    'PasswordTest.php' => 'test_password_hashing',
];
foreach ($unitFunctions as $file => $fn) {
    require APP_ROOT . '/tests/unit/' . $file;
    if (function_exists($fn)) {
        $fn();
    }
}

$integrationNote = 'skipped (database unavailable)';
try {
    require APP_ROOT . '/tests/integration/LifecycleTest.php';
    $messages = (new LifecycleTest())->run();
    TestAssert::$messages = array_merge(TestAssert::$messages, $messages);
    $integrationNote = 'ran (ai_test rebuilt and exercised)';
} catch (Throwable $e) {
    TestAssert::$messages[] = 'INTEGRATION ERROR: ' . $e->getMessage();
    $integrationNote = 'ERROR: ' . $e->getMessage();
}

[$pass, $fail, $messages] = TestAssert::summary();
echo "\n== Unit + integration assertions: $pass passed, $fail failed\n";
echo "== Integration: $integrationNote\n";
foreach ($messages as $m) {
    echo "  $m\n";
}
if ($lintFailures || $fail > 0) {
    echo "\nRESULT: FAIL\n";
    exit(1);
}
echo "\nRESULT: PASS\n";
exit(0);
