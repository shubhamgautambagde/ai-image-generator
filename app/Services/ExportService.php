<?php
/** User data export (GDPR-style access request): JSON snapshot of the account's own data. */
class ExportService
{
    public function build(int $userId): array
    {
        $user = (new UserRepository())->findActive($userId);
        $jobs = (new JobRepository())->listForUser($userId, [], 500, 0);
        $assets = (new AssetRepository())->gallery($userId, [], 500, 0);
        $ledger = (new CreditRepository())->listForUser($userId, 500, 0);
        return [
            'generated_at' => gmdate('Y-m-d H:i:s') . ' UTC',
            'account' => [
                'email' => $user['email'] ?? null,
                'full_name' => $user['full_name'] ?? null,
                'timezone' => $user['timezone'] ?? null,
                'locale' => $user['locale'] ?? null,
                'created_at' => $user['created_at'] ?? null,
            ],
            'jobs' => array_map(fn($j) => [
                'id' => (int)$j['id'], 'status' => $j['status'], 'provider' => $j['provider'],
                'prompt' => $j['prompt_text'] ?? null, 'created_at' => $j['queued_at'],
            ], $jobs),
            'assets' => array_map(fn($a) => [
                'id' => (int)$a['id'], 'mime' => $a['mime_type'], 'width' => (int)$a['width'],
                'height' => (int)$a['height'], 'favorite' => (bool)$a['is_favorite'],
                'created_at' => $a['created_at'],
            ], $assets),
            'credit_ledger' => $ledger,
        ];
    }

    public function write(int $userId): string
    {
        $dir = rtrim((string)Config::get('paths.storage'), '/') . '/private/exports';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/export-user-' . $userId . '-' . date('YmdHis') . '.json';
        file_put_contents($file, json_encode($this->build($userId), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        NotificationService::push($userId, 'account.export', 'Your data export is ready',
            'A JSON export of your account data was generated and stored privately.');
        return $file;
    }
}
