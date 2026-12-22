<form class="toolbar" method="get" action="<?= route('admin.users') ?>">
    <input name="q" placeholder="Search email or name" value="<?= e($filters['q'] ?? '') ?>">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['active' => 'Active', 'suspended' => 'Suspended', 'deleted' => 'Deleted'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= ($filters['status'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-ghost btn-sm" type="submit">Search</button>
</form>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>Email</th><th>Name</th><th>Role</th><th>Status</th><th>Last login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['full_name']) ?></td>
                <td><?= e($u['role_slug'] ?? 'member') ?></td>
                <td><span class="badge badge-<?= $u['status'] === 'active' ? 'succeeded' : ($u['status'] === 'suspended' ? 'quarantined' : 'failed') ?>"><?= e($u['status']) ?></span></td>
                <td class="small nowrap"><?= display_date($u['last_login_at']) ?></td>
                <td>
                    <form method="post" action="<?= route('admin.users.status', ['id' => $u['id']]) ?>" class="inline-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                        <button class="btn btn-ghost btn-sm" type="submit"><?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
