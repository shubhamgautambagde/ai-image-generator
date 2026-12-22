<h1>My generations</h1>
<div class="toolbar">
    <?php foreach (['' => 'All', 'queued' => 'Queued', 'processing' => 'Processing', 'succeeded' => 'Succeeded', 'failed' => 'Failed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $key => $label): ?>
        <a class="btn btn-sm <?= ($filters['status'] ?? '') === $key ? 'btn-primary' : 'btn-ghost' ?>"
           href="<?= route('jobs') ?><?= $key ? '?status=' . urlencode($key) : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a class="btn btn-primary btn-sm" href="<?= route('studio') ?>">New generation</a>
</div>
<div class="card">
    <?php if (!$jobs): ?>
        <div class="empty-state">No jobs in this filter yet. <a class="btn btn-primary" href="<?= route('studio') ?>">Create one</a></div>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>#</th><th>Status</th><th>Provider</th><th>Prompt</th><th>Reserved</th><th>Queued</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($jobs as $job): ?>
                <tr>
                    <td><a href="<?= route('job.detail', ['id' => $job['id']]) ?>">#<?= $job['id'] ?></a></td>
                    <td><span class="badge badge-<?= e($job['status']) ?>"><?= e($job['status']) ?></span></td>
                    <td class="small"><?= e($job['provider']) ?></td>
                    <td class="small"><?= e(mb_strimwidth($job['prompt_text'] ?? '', 0, 80, '…')) ?></td>
                    <td><?= (int)$job['reserved_credits'] ?></td>
                    <td class="small nowrap"><?= display_date($job['queued_at']) ?></td>
                    <td>
                        <?php if (!empty($job['asset_id'])): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= route('asset.detail', ['id' => $job['asset_id']]) ?>">Result</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
