<h1>Security &amp; sessions</h1>
<div class="grid grid-2">
    <form class="card" method="post" action="<?= route('password.update') ?>">
        <?= Csrf::field() ?>
        <h2>Change password</h2>
        <div class="form-grid">
            <div><label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
            <div></div>
            <div><label for="password">New password</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
            <div><label for="password_confirm">Confirm new password</label>
                <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password"></div>
        </div>
        <button class="btn btn-primary" style="margin-top:.8rem" type="submit">Update password</button>
    </form>

    <div class="card">
        <h2>Active sessions</h2>
        <?php if (!$sessions): ?>
            <p class="muted">No recorded sessions.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>IP</th><th>User agent</th><th>Last activity</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($sessions as $s): ?>
                    <tr>
                        <td class="small"><?= e($s['ip']) ?></td>
                        <td class="small"><?= e(mb_strimwidth($s['user_agent'], 0, 60, '…')) ?></td>
                        <td class="small nowrap"><?= display_date($s['last_activity_at']) ?></td>
                        <td><?= $s['id'] === $currentSession ? '<span class="badge badge-succeeded">this device</span>' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div>
