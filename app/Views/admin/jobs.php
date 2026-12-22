<div class="toolbar">
    <?php foreach (['' => 'All'] + $counts as $key => $_count): ?>
        <a class="btn btn-sm <?= ($filters['status'] ?? '') === $key ? 'btn-primary' : 'btn-ghost' ?>"
           href="<?= route('admin.jobs') ?><?= $key ? '?status=' . urlencode($key) : '' ?>"><?= e(ucfirst($key ?: 'all')) ?> (<?= (int)($_count ?: 0) ?>)</a>
    <?php endforeach; ?>
</div>
<div class="card">
    <?php if (!$jobs): ?><div class="empty-state">No jobs match this filter.</div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>User</th><th>Status</th><th>Provider</th><th>Prompt</th><th>Attempts</th><th>Queued</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($jobs as $j): ?>
            <tr>
                <td><?= (int)$j['id'] ?></td>
                <td class="small"><?= e($j['email']) ?></td>
                <td><span class="badge badge-<?= e($j['status']) ?>"><?= e($j['status']) ?></span></td>
                <td><?= e($j['provider']) ?></td>
                <td class="small"><?= e(mb_strimwidth($j['prompt_text'] ?? '', 0, 60, '…')) ?></td>
                <td><?= (int)$j['attempts'] ?></td>
                <td class="small nowrap"><?= display_date($j['queued_at']) ?></td>
                <td class="nowrap">
                    <?php if (in_array($j['status'], ['failed', 'rejected'], true)): ?>
                        <form method="post" action="<?= route('admin.jobs.retry', ['id' => $j['id']]) ?>" class="inline-form"><?= Csrf::field() ?>
                            <button class="btn btn-ghost btn-sm" type="submit">Requeue</button></form>
                    <?php endif; ?>
                    <?php if ($j['status'] === 'queued'): ?>
                        <form method="post" action="<?= route('admin.jobs.cancel', ['id' => $j['id']]) ?>" class="inline-form"><?= Csrf::field() ?>
                            <button class="btn btn-danger btn-sm" type="submit">Cancel</button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
