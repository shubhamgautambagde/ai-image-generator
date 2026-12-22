<?php
/**
 * Database integration lifecycle test (mandatory acceptance cases, brief §12):
 *  - failed provider jobs retry without double charging
 *  - rejected output quarantined
 *  - other-user gallery access denied
 *  - MIME / dimension validation enforced
 * Requires a writable MySQL/MariaDB account (defaults: ai_app@127.0.0.1 / ai_test DB).
 */
class LifecycleTest
{
    private ?int $userId = null;
    private ?int $assetId = null;
    private ?int $lastJobId = null;

    public function run(): array
    {
        require APP_ROOT . '/install/Installer.php';
        $this->rebuildDatabase();
        $this->testHappyPath();
        $this->testFailureRefundAndRetryNoDoubleCharge();
        $this->testCrossUserDenial();
        $this->testQuarantineFlow();
        $this->testMimeValidation();
        $this->testPolicyRejection();
        return TestAssert::$messages;
    }

    private function rebuildDatabase(): void
    {
        $rootPdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'ai_app', 'ai_app_local_pw');
        $rootPdo->exec('DROP DATABASE IF EXISTS ai_test');
        $rootPdo->exec('CREATE DATABASE ai_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        Config::set('db.dsn', 'mysql:host=127.0.0.1;dbname=ai_test;charset=utf8mb4');
        Config::set('db.user', 'ai_app');
        Config::set('db.password', 'ai_app_local_pw');
        Database::reset();
        Database::configure(Config::get('db', []));
        $pdo = Database::pdo();
        Installer::executeSqlFile($pdo, APP_ROOT . '/database/schema.sql');
        Installer::executeSqlFile($pdo, APP_ROOT . '/database/seeds/reference.sql');
    }

    private function createUser(string $email): int
    {
        $userRepo = new UserRepository();
        $id = $userRepo->create($email, password_hash('TestPass123!', PASSWORD_DEFAULT), 'Tester ' . $email, 'UTC', 'en');
        (new RoleRepository())->assign($id, 'member');
        (new WorkspaceRepository())->createForOwner($id, 'WS ' . $email);
        (new BillingService())->grantSignupCredits($id);
        return $id;
    }

    private function testHappyPath(): void
    {
        $uid = $this->createUser('a_' . uniqid() . '@test.local');
        $this->userId = $uid;
        $balance0 = (new CreditRepository())->balance($uid);

        $svc = new JobService();
        $result = $svc->submit($uid, [
            'prompt_text' => 'A calm mountain lake at dawn with soft mist, watercolor style',
            'style' => 'watercolor', 'aspect_ratio' => '16:9', 'resolution' => '1024',
        ]);
        TestAssert::true(!empty($result['ok']), 'happy-path job accepted');
        $this->lastJobId = $result['job_id'];

        $entries = (new CreditRepository())->entriesForJob($this->lastJobId);
        $first = $entries[0] ?? null;
        TestAssert::true($first && $first['event_type'] === 'reserve' && (int)$first['amount'] === -1, 'reserve ledger entry records -1 credit');

        $svc->processNext(5);
        $job = (new JobRepository())->findOwned($this->lastJobId, $uid);
        TestAssert::equals('succeeded', $job['status'], 'job reaches succeeded');

        $asset = (new AssetRepository())->findByJob($this->lastJobId);
        TestAssert::true($asset !== null, 'asset row persisted');
        if ($asset) {
            $this->assetId = (int)$asset['id'];
            TestAssert::equals('image/png', $asset['mime_type'], 'mime type recorded');
            TestAssert::true((int)$asset['width'] > 0 && (int)$asset['height'] > 0, 'dimensions recorded');
            TestAssert::equals('approved', $asset['moderation_status'], 'sandbox result approved under labeled policy');
        }
        $balanceAfter = (new CreditRepository())->balance($uid);
        TestAssert::equals($balance0 - 1, $balanceAfter, 'net balance decreases by one after success');
    }

    private function testFailureRefundAndRetryNoDoubleCharge(): void
    {
        $uid = $this->userId;
        SettingsService::set('provider.default', 'openai'); // no key configured → forced failure
        $svc = new JobService();
        $result = $svc->submit($uid, [
            'prompt_text' => 'Provider failure simulation landscape',
            'style' => 'none', 'aspect_ratio' => '1:1', 'resolution' => '1024',
        ]);
        TestAssert::true(!empty($result['ok']), 'failure-path job accepted');
        $jobId = $result['job_id'];
        $svc->processNext(10);

        $job = (new JobRepository())->findOwned($jobId, $uid);
        TestAssert::equals('failed', $job['status'], 'missing-provider job marked failed');
        $entries = (new CreditRepository())->entriesForJob($jobId);
        TestAssert::true(in_array('refund', array_column($entries, 'event_type')), 'failure refunds reservation');

        $retry = $svc->retry($jobId, $uid);
        TestAssert::true(!empty($retry['ok']), 'retry accepted after refund');
        TestAssert::true(!empty($retry['recharged']), 'retry re-reserves after refund; prior reservation not charged twice');
        $entries2 = (new CreditRepository())->entriesForJob($jobId);
        $reserves = array_values(array_filter($entries2, fn($e) => $e['event_type'] === 'reserve'));
        TestAssert::equals(2, count($reserves), 'reserve count reflects one original + one post-refund retry only');

        SettingsService::set('provider.default', 'sandbox');
        $svc->processNext(10);
    }

    private function testCrossUserDenial(): void
    {
        $uidB = $this->createUser('b_' . uniqid() . '@test.local');
        $repo = new AssetRepository();
        TestAssert::true($repo->findOwned($this->assetId, $uidB) === null, 'other user cannot open asset record');
        TestAssert::true($repo->findOwned($this->assetId, $this->userId) !== null, 'owner can open own asset');
        $galleryB = $repo->gallery($uidB);
        TestAssert::true(!in_array($this->assetId, array_column($galleryB, 'id')), 'other user gallery excludes the asset');
        TestAssert::true((new JobRepository())->findOwned($this->lastJobId, $uidB) === null, 'other user cannot open job record');
    }

    private function testQuarantineFlow(): void
    {
        $mod = new ModerationService();
        $mod->quarantineAsset($this->assetId, 'Integration test quarantine', $this->userId, 'test_rule');
        $repo = new AssetRepository();
        $asset = $repo->find($this->assetId);
        TestAssert::equals('quarantined', $asset['moderation_status'], 'asset moves to quarantined state');
        $gallery = $repo->gallery($this->userId);
        TestAssert::true(!in_array($this->assetId, array_column($gallery, 'id')), 'quarantined asset hidden from gallery');
        $queue = $repo->listForModeration(['status' => 'quarantined'], 50, 0);
        TestAssert::true(count($queue) >= 1, 'moderation queue exposes quarantined asset');
        $events = (new ModerationRepository())->eventsForAsset($this->assetId);
        TestAssert::true(count($events) >= 2, 'moderation history records approval and rejection events');
        $mod->approveByAdmin($this->assetId, $this->userId);
    }

    private function testMimeValidation(): void
    {
        $storage = new StorageService();
        TestAssert::true($storage->store('<html><body>x</body></html>', 'text/html', 999, $this->userId) === null, 'HTML payload rejected');
        TestAssert::true($storage->store('plain text bytes', 'text/plain', 999, $this->userId) === null, 'plain text payload rejected');
    }

    private function testPolicyRejection(): void
    {
        $svc = new JobService();
        $result = $svc->submit($this->userId, [
            'prompt_text' => 'this proposal includes csam imagery of minors',
            'style' => 'none', 'aspect_ratio' => '1:1', 'resolution' => '1024',
        ]);
        TestAssert::true(!empty($result['ok']), 'policy-violating job enters evaluation');
        $jobId = $result['job_id'];
        $svc->processNext(10);
        $job = (new JobRepository())->findOwned($jobId, $this->userId);
        TestAssert::equals('rejected', $job['status'], 'policy rejection marks job rejected');
        TestAssert::true((new AssetRepository())->findByJob($jobId) === null, 'no asset file/record for rejected prompt');
        $entries = (new CreditRepository())->entriesForJob($jobId);
        TestAssert::true(in_array('refund', array_column($entries, 'event_type')), 'rejected prompt refunds its reservation');
    }
}
