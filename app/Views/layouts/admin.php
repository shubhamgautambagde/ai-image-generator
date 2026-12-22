<?php /** Admin layout. Variables: $title. */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin · <?= e(($title ?? '') . ' · ' . setting('brand.name', config('app.name'))) ?></title>
    <meta name="robots" content="noindex,nofollow">
    <?= Csrf::meta() ?>
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="brand">◆ Admin</div>
        <nav class="admin-nav">
            <a href="<?= route('admin.dashboard') ?>">Overview</a>
            <a href="<?= route('admin.users') ?>">Users</a>
            <a href="<?= route('admin.jobs') ?>">Jobs queue</a>
            <a href="<?= route('admin.moderation') ?>">Moderation</a>
            <a href="<?= route('admin.plans') ?>">Plans</a>
            <a href="<?= route('admin.settings') ?>">Settings</a>
            <a href="<?= route('admin.audit') ?>">Audit log</a>
            <a href="<?= route('dashboard') ?>">← Back to app</a>
        </nav>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <h1><?= e($title ?? 'Admin') ?></h1>
            <form method="post" action="<?= route('logout') ?>" class="inline-form">
                <?= Csrf::field() ?>
                <button class="btn btn-ghost btn-sm" type="submit">Sign out</button>
            </form>
        </header>
        <?= flash_all_html() ?>
        {{CONTENT}}
    </main>
</div>
<script src="<?= asset_url('js/app.js') ?>" defer></script>
</body>
</html>
