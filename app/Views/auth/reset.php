<div class="card auth-card">
    <h1>Choose a new password</h1>
    <?php if (empty($tokenValid)): ?>
        <div class="flash flash-error">This reset link is invalid or expired. Request a new one from the forgot-password page.</div>
        <p><a class="btn btn-ghost" href="<?= route('forgot') ?>">Request new link</a></p>
    <?php else: ?>
        <form method="post" action="<?= route('reset.submit') ?>" class="form-grid">
            <?= Csrf::field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div><label for="password">New password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
            <div><label for="password_confirm">Confirm new password</label><input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password"></div>
            <button class="btn btn-primary" type="submit">Update password</button>
        </form>
    <?php endif; ?>
</div>
