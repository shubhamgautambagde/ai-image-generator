<h1>Dashboard</h1>
<div class="stats">
    <div class="stat"><div class="num"><?= (int)$assetStats['total'] ?></div><div class="label">Approved images</div></div>
    <div class="stat"><div class="num"><?= (int)$assetStats['favorites'] ?></div><div class="label">Favorites</div></div>
    <div class="stat"><div class="num"><?= (int)$assetStats['downloads'] ?></div><div class="label">Downloads</div></div>
    <div class="stat"><div class="num"><?= (int)$balance ?></div><div class="label">Credits available · <?= e($plan['name'] ?? 'Free') ?></div></div>
</div>

<div class="grid grid-2" style="margin-top:1.2rem">
    <div class="card">
        <h2>Recent generations</h2>
        <?php if (!$recentJobs): ?>
            <div class="empty-state">No generations yet. <a class="btn btn-primary" href="<?= route('studio') ?>">Open the studio</a></div>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>#</th><th>Status</th><th>Prompt</th><th>When</th></tr></thead>
                <tbody>
                <?php foreach ($recentJobs as $job): ?>
                    <tr>
                        <td><a href="<?= route('job.detail', ['id' => $job['id']]) ?>">#<?= $job['id'] ?></a></td>
                        <td><span class="badge badge-<?= e($job['status']) ?>"><?= e($job['status']) ?></span></td>
                        <td class="small"><?= e(mb_strimwidth($job['prompt_text'] ?? '', 0, 70, '…')) ?></td>
                        <td class="small nowrap"><?= time_ago($job['queued_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
    <div class="card">
        <h2>Notifications</h2>
        <?php if (!$notifications): ?>
            <p class="muted">No recent notifications.</p>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <p><strong><?= e($n['title']) ?></strong><br><span class="muted small"><?= e($n['body']) ?> · <?= time_ago($n['created_at']) ?></span></p>
            <?php endforeach; ?>
        <?php endif; ?>
        <h2>Queue health</h2>
        <p class="small muted">Queued <?= (int)($jobCounts['queued'] ?? 0) ?> · Processing <?= (int)($jobCounts['processing'] ?? 0) ?> · Succeeded <?= (int)($jobCounts['succeeded'] ?? 0) ?> · Failed <?= (int)($jobCounts['failed'] ?? 0) ?> · Rejected <?= (int)($jobCounts['rejected'] ?? 0) ?></p>
        <a class="btn btn-ghost" href="<?= route('jobs') ?>">View all jobs</a>
    </div>
</div>
