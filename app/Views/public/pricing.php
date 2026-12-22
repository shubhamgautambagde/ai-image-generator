<h1>Pricing</h1>
<p class="muted">Prices, currencies and credit allowances are configured by the site owner; the figures below come from the plans table, not hard-coded marketing text.</p>
<div class="grid grid-3">
    <?php foreach ($plans as $plan): ?>
        <div class="card plan-card">
            <h3><?= e($plan['name']) ?></h3>
            <div class="plan-price"><?= money_format($plan['price_monthly'], $plan['currency_code']) ?><span class="muted small"> / month</span></div>
            <ul>
                <li><?= (int)$plan['monthly_credits'] ?> generation credits per month</li>
                <li>Maximum image edge: <?= (int)$plan['max_dimension'] ?>px</li>
                <?php foreach (($plan['features'] ?: []) as $feature): ?>
                    <li><?= e($feature) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ((float)$plan['price_monthly'] > 0): ?>
                <a class="btn btn-primary btn-block" href="<?= route('register') ?>">Get started</a>
            <?php else: ?>
                <a class="btn btn-ghost btn-block" href="<?= route('register') ?>">Start free</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<div class="callout callout-warning">
    Payment capture is disabled in this build. Plan pages show entitlements and credit history; no transaction can be billed until the owner configures an authorized, reviewed payment gateway.
</div>
