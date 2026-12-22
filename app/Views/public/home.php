<section class="hero">
    <p class="eyebrow">Prompt · Style · Private gallery</p>
    <h1>Turn prompts into organized image sets</h1>
    <p><?= e(setting('brand.tagline', config('app.tagline'))) ?> Compose prompts, choose a style and aspect ratio, watch the queue progress, then approve, favorite, vary and download your images.</p>
    <div class="hero-actions">
        <a class="btn btn-primary" href="<?= route('register') ?>">Start free</a>
        <a class="btn btn-ghost" href="<?= route('features') ?>">See how it works</a>
    </div>
</section>

<section class="grid grid-3" style="margin:2rem 0">
    <div class="card"><h3>Prompt composer</h3><p class="muted">Structured prompt, negative prompt, style presets and aspect ratios with server-side validation.</p></div>
    <div class="card"><h3>Live queue</h3><p class="muted">Every request moves through queued → processing → succeeded with retry-safe credit handling.</p></div>
    <div class="card"><h3>Private gallery</h3><p class="muted">Approved results are private by default: favorites, variations, collections and safe downloads.</p></div>
</section>

<section class="card">
    <h2>How it works</h2>
    <div class="grid grid-3">
        <div><strong>1. Compose</strong><p class="muted">Describe the image, pick a style, aspect ratio and resolution.</p></div>
        <div><strong>2. Generate</strong><p class="muted">The job enters the queue; credits are reserved and refunded on failure.</p></div>
        <div><strong>3. Organize &amp; download</strong><p class="muted">Approve results, favorite, vary, collect and download validated files.</p></div>
    </div>
</section>

<?php if (!empty($plans)): ?>
<section style="margin:2rem 0">
    <h2 style="text-align:center">Simple credit plans</h2>
    <div class="grid grid-3">
        <?php foreach ($plans as $plan): ?>
            <div class="card plan-card">
                <h3><?= e($plan['name']) ?></h3>
                <div class="plan-price"><?= money_format($plan['price_monthly'], $plan['currency_code']) ?><span class="muted small"> / month</span></div>
                <ul>
                    <li><?= (int)$plan['monthly_credits'] ?> credits / month</li>
                    <li>Max edge <?= (int)$plan['max_dimension'] ?>px</li>
                </ul>
                <a class="btn btn-ghost btn-block" href="<?= route('register') ?>">Choose <?= e($plan['slug']) ?></a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
