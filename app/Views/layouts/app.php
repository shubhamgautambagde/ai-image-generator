<?php /** Authenticated application layout. Variables: $title. */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'App') . ' · ' . setting('brand.name', config('app.name'))) ?></title>
    <meta name="robots" content="noindex,nofollow">
    <?= Csrf::meta() ?>
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
</head>
<body class="app-body">
<header class="app-header">
    <div class="container app-nav-wrap">
        <a class="brand" href="<?= route('dashboard') ?>">◆ <?= e(setting('brand.name', config('app.name'))) ?></a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-label="Toggle menu" aria-expanded="false">☰</button>
        <nav class="app-nav" data-nav>
            <a href="<?= route('studio') ?>">Studio</a>
            <a href="<?= route('jobs') ?>">Jobs</a>
            <a href="<?= route('gallery') ?>">Gallery</a>
            <a href="<?= route('collections') ?>">Collections</a>
            <a href="<?= route('billing') ?>">Billing</a>
            <?php if (Auth::can('admin.view')): ?>
                <a href="<?= route('admin.dashboard') ?>" class="admin-link">Admin</a>
            <?php endif; ?>
            <span class="nav-spacer"></span>
            <a href="<?= route('account') ?>"><?= e(Auth::user()['full_name'] ?? 'Account') ?></a>
            <form method="post" action="<?= route('logout') ?>" class="inline-form">
                <?= Csrf::field() ?>
                <button class="btn btn-ghost btn-sm" type="submit">Sign out</button>
            </form>
        </nav>
    </div>
</header>
<main class="container page app-page">
    <?= flash_all_html() ?>
    {{CONTENT}}
</main>
<footer class="app-footer">
    <div class="container">
        <a href="<?= route('account') ?>">Profile</a> ·
        <a href="<?= route('security') ?>">Security</a> ·
        <a href="<?= route('home') ?>">Public site</a>
    </div>
</footer>
<script src="<?= asset_url('js/app.js') ?>" defer></script>
</body>
</html>
