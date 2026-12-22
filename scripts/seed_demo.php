<?php
/**
 * Fictional demo data: one member account with one sandbox-generated image.
 * Passwords are generated locally and printed once; never use this in production.
 *
 *   php scripts/seed_demo.php
 */
require dirname(__DIR__) . '/app/Bootstrap.php';
Application::bootCli();
if (!Config::get('db.dsn')) {
    fwrite(STDERR, "Run the installer before seeding demo data.\n");
    exit(1);
}

$email = 'demo@example.test';
$password = 'DemoPass!' . random_int(1000, 9999);

$userRepo = new UserRepository();
if (!$userRepo->findByEmail($email)) {
    $userId = $userRepo->create($email, password_hash($password, PASSWORD_DEFAULT), 'Demo Creator', 'UTC', 'en');
    (new RoleRepository())->assign($userId, 'member');
    (new WorkspaceRepository())->createForOwner($userId, 'Demo workspace');
    (new BillingService())->grantSignupCredits($userId);

    $service = new JobService();
    $result = $service->submit($userId, [
        'prompt_text'  => 'A calm mountain lake at dawn with soft mist and pine silhouettes',
        'style'        => 'photographic',
        'aspect_ratio' => '16:9',
        'resolution'   => '1024',
    ]);
    if (!empty($result['ok'])) {
        $service->processNext(1);
    }
    echo "Demo account created: {$email} / {$password}\n";
} else {
    echo "Demo account already exists: {$email}\n";
}
