<?php /** Public marketing layout. Variables: $title, $metaDescription. */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? 'Home') . ' · ' . setting('brand.name', config('app.name'))) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? 'Prompt-based AI image generation with private galleries and credit plans.') ?>">
    <meta name="robots" content="index,follow">
    <?= Csrf::meta() ?>
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= route('home') ?>">◆ <?= e(setting('brand.name', config('app.name'))) ?></a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-label="Toggle menu" aria-expanded="false">☰</button>
        <nav class="site-nav" data-nav>
            <a href="<?= route('features') ?>">Features</a>
            <a href="<?= route('pricing') ?>">Pricing</a>
            <a href="<?= route('faq') ?>">FAQ</a>
            <a href="<?= route('contact') ?>">Contact</a>
            <?php if (Auth::check()): ?>
                <a href="<?= route('dashboard') ?>">Dashboard</a>
                <form method="post" action="<?= route('logout') ?>" class="inline-form">
                    <?= Csrf::field() ?>
                    <button class="btn btn-ghost" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost" href="<?= route('login') ?>">Sign in</a>
                <a class="btn btn-primary" href="<?= route('register') ?>">Get started</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container page">
    <?= flash_all_html() ?>
    {{CONTENT}}
</main>
<footer class="site-footer">
    <div class="container footer-wrap">
        <span>© <?= date('Y') ?> <?= e(setting('brand.name', config('app.name'))) ?>. All rights reserved.</span>
        <span class="footer-links">
            <a href="<?= route('privacy') ?>">Privacy</a> ·
            <a href="<?= route('terms') ?>">Terms</a> ·
            <a href="<?= route('contact') ?>">Contact</a>
        </span>
    </div>
</footer>
<script src="<?= asset_url('js/app.js') ?>" defer></script>
</body>
</html>
