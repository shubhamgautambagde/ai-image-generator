<?php
/**
 * Retention and housekeeping. Suggested daily cron:
 *   30 3 * * * cd /home/USER/ai-image-generator && php scripts/cron/cleanup.php >> storage/logs/cron.log 2>&1
 */
require dirname(__DIR__, 2) . '/app/Bootstrap.php';
Application::bootCli();

$pdo = Database::pdo();
$report = [];
$report['sessions'] = (int)$pdo->exec('DELETE FROM sessions WHERE expires_at < UNIX_TIMESTAMP()');
$report['reset_tokens'] = (int)$pdo->exec('DELETE FROM password_reset_tokens WHERE used_at IS NOT NULL OR expires_at < UTC_TIMESTAMP()');
$report['stale_queue'] = (int)$pdo->exec(
    "UPDATE job_queue SET locked_until = NULL WHERE locked_until IS NOT NULL AND locked_until < UTC_TIMESTAMP() - INTERVAL 1 HOUR"
);

// Private temp files older than 7 days.
$tmpDir = APP_ROOT . '/storage/private/tmp';
$tmp = 0;
foreach (glob($tmpDir . '/*') ?: [] as $file) {
    if (is_file($file) && time() - filemtime($file) > 7 * 86400) {
        @unlink($file);
        $tmp++;
    }
}
$report['tmp_files'] = $tmp;
echo gmdate('Y-m-d H:i:s') . ' cleanup ' . json_encode($report) . PHP_EOL;
