<form class="toolbar" method="get" action="<?= route('admin.audit') ?>">
    <input name="action" placeholder="Filter action, e.g. job.submit" value="<?= e($filters['action'] ?? '') ?>">
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
</form>
<div class="card">
    <?php if (!$entries): ?><div class="empty-state">No audit entries match.</div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Subject</th><th>IP</th><th>Detail</th></tr></thead>
        <tbody>
        <?php foreach ($entries as $e): ?>
            <tr>
                <td class="small nowrap"><?= display_date($e['created_at']) ?></td>
                <td class="small"><?= e($e['email'] ?? ('#' . (int)$e['actor_user_id'])) ?></td>
                <td><?= e($e['action']) ?></td>
                <td class="small"><?= e($e['subject_type']) ?>#<?= (int)$e['subject_id'] ?></td>
                <td class="small"><?= e($e['ip']) ?></td>
                <td class="small muted"><?= e(mb_strimwidth((string)$e['detail'], 0, 80, '…')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
