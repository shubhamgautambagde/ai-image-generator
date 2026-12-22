<?php
/**
 * Queue worker. Recommended cron entry (every minute):
 *   * * * * * cd /home/USER/ai-image-generator && php scripts/cron/worker.php >> storage/logs/cron.log 2>&1
 * Shared hosts without cron: the studio page calls /api/internal/tickle (rate-limited)
 * which drains a small batch per request.
 */
require dirname(__DIR__, 2) . '/app/Bootstrap.php';
Application::bootCli();
if (!Config::get('db.dsn')) {
    fwrite(STDERR, "No database configuration. Run the installer first.\n");
    exit(1);
}

$lock = APP_ROOT . '/storage/private/tmp/worker.lock';
if (is_file($lock) && (time() - (int)filemtime($lock) < 240)) {
    exit(0); // previous worker still active
}
@file_put_contents($lock, (string)time());
try {
    $summary = (new JobService())->processNext((int)Config::get('security.cron_batch', 10));
    echo gmdate('Y-m-d H:i:s') . ' ' . json_encode($summary) . PHP_EOL;
} catch (Throwable $e) {
    Logger::error('cron worker exception', ['error' => $e->getMessage()]);
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
} finally {
    @unlink($lock);
}
