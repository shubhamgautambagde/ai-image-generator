<h1>Billing &amp; credits</h1>
<div class="stats">
    <div class="stat"><div class="num"><?= (int)$summary['balance'] ?></div><div class="label">Current credit balance</div></div>
    <div class="stat"><div class="num"><?= e($summary['plan']['name'] ?? '—') ?></div><div class="label">Current plan</div></div>
    <div class="stat"><div class="num"><?= (int)($summary['plan']['monthly_credits'] ?? 0) ?></div><div class="label">Monthly grant</div></div>
    <div class="stat"><div class="num"><?= e(strtoupper($summary['plan']['currency_code'] ?? 'INR')) ?></div><div class="label">Currency</div></div>
</div>

<?php if (!$summary['gateway']['enabled']): ?>
    <div class="callout callout-warning">
        <?= e($summary['gateway']['message']) ?>
    </div>
<?php endif; ?>

<h2 style="margin-top:1.4rem">Plans</h2>
<div class="grid grid-3">
    <?php foreach ($plans as $plan): ?>
        <div class="card plan-card">
            <h3><?= e($plan['name']) ?></h3>
            <div class="plan-price"><?= money_format($plan['price_monthly'], $plan['currency_code']) ?><span class="muted small"> / month</span></div>
            <ul>
                <li><?= (int)$plan['monthly_credits'] ?> credits / month</li>
                <li>Max edge <?= (int)$plan['max_dimension'] ?>px</li>
            </ul>
            <form method="post" action="<?= route('billing.activate') ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="plan_id" value="<?= $plan['id'] ?>">
                <button class="btn <?= (int)($summary['plan']['id'] ?? 0) === (int)$plan['id'] ? 'btn-ghost' : 'btn-primary' ?> btn-block" type="submit"
                    <?= (int)($summary['plan']['id'] ?? 0) === (int)$plan['id'] ? 'disabled' : '' ?>>
                    <?= (int)($summary['plan']['id'] ?? 0) === (int)$plan['id'] ? 'Current plan' : 'Activate entitlement' ?>
                </button>
            </form>
        </div>
    <?php endforeach; ?>
</div>

<div class="card" style="margin-top:1.4rem">
    <h2>Credit ledger</h2>
    <?php if (!$summary['ledger']): ?>
        <p class="muted">No credit movements yet.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>When</th><th>Event</th><th>Amount</th><th>Balance after</th><th>Reason</th></tr></thead>
            <tbody>
            <?php foreach ($summary['ledger'] as $row): ?>
                <tr>
                    <td class="small nowrap"><?= display_date($row['created_at']) ?></td>
                    <td><span class="badge badge-<?= e($row['event_type']) ?>"><?= e($row['event_type']) ?></span></td>
                    <td><?= (int)$row['amount'] >= 0 ? '+' : '' ?><?= (int)$row['amount'] ?></td>
                    <td><?= (int)$row['balance_after'] ?></td>
                    <td class="small muted"><?= e($row['reason']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
