<div class="stats">
    <div class="stat"><div class="num"><?= (int)$userCount ?></div><div class="label">Registered users</div></div>
    <div class="stat"><div class="num"><?= (int)($jobCounts['queued'] ?? 0) ?></div><div class="label">Queued jobs</div></div>
    <div class="stat"><div class="num"><?= (int)($jobCounts['failed'] ?? 0) + (int)($jobCounts['rejected'] ?? 0) ?></div><div class="label">Failed / rejected</div></div>
    <div class="stat"><div class="num"><?= (int)$quarantined ?></div><div class="label">Quarantined assets</div></div>
</div>

<div class="grid grid-2" style="margin-top:1.2rem">
    <div class="card">
        <h2>Providers</h2>
        <?php foreach ($providers as $p): ?>
            <p><?= e($p['label']) ?>
                <span class="badge <?= $p['configured'] ? 'badge-succeeded' : 'badge-failed' ?>"><?= $p['configured'] ? 'configured' : 'not configured' ?></span>
                <?php if ($p['current']): ?><span class="badge badge-queued">current</span><?php endif; ?>
            </p>
        <?php endforeach; ?>
        <a class="btn btn-ghost btn-sm" href="<?= route('admin.settings') ?>">Configure</a>
    </div>
    <div class="card">
        <h2>Failed jobs</h2>
        <?php if (!$recentFailed): ?><p class="muted">No failed jobs.</p><?php else: ?>
            <div class="table-wrap"><table><tbody>
            <?php foreach ($recentFailed as $j): ?>
                <tr>
                    <td>#<?= $j['id'] ?></td>
                    <td><?= e($j['email']) ?></td>
                    <td class="small muted"><?= e(mb_strimwidth($j['error_message'] ?: $j['error_code'], 0, 60, '…')) ?></td>
                    <td><a class="btn btn-ghost btn-sm" href="<?= route('admin.jobs') ?>">Queue</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
</div>
