<?php /** Authentication layout: centered card over the public chrome. Variables: $title, $metaDescription. */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Account') . ' · ' . setting('brand.name', config('app.name'))) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? 'Sign in or create your PixelForge account.') ?>">
    <meta name="robots" content="noindex,nofollow">
    <?= Csrf::meta() ?>
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
</head>
<body class="auth-body">
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= route('home') ?>">◆ <?= e(setting('brand.name', config('app.name'))) ?></a>
        <nav class="site-nav">
            <a href="<?= route('features') ?>">Features</a>
            <a href="<?= route('pricing') ?>">Pricing</a>
            <?php if (!Auth::check()): ?>
                <a class="btn btn-ghost" href="<?= route('login') ?>">Sign in</a>
                <a class="btn btn-primary" href="<?= route('register') ?>">Get started</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container page page-center">
    <?= flash_all_html() ?>
    {{CONTENT}}
</main>
<footer class="site-footer">
    <div class="container footer-wrap">
        <span>© <?= date('Y') ?> <?= e(setting('brand.name', config('app.name'))) ?>. All rights reserved.</span>
        <span class="footer-links">
            <a href="<?= route('privacy') ?>">Privacy</a> ·
            <a href="<?= route('terms') ?>">Terms</a>
        </span>
    </div>
</footer>
<script src="<?= asset_url('js/app.js') ?>" defer></script>
</body>
</html>
