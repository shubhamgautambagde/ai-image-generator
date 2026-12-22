<div class="card auth-card">
    <h1>Reset password</h1>
    <p class="muted">We email a one-time link if the account exists. The link expires after one hour.</p>
    <form method="post" action="<?= route('forgot.submit') ?>" class="form-grid">
        <?= Csrf::field() ?>
        <div><label for="email">Email</label><input id="email" name="email" type="email" required></div>
        <button class="btn btn-primary" type="submit">Send reset link</button>
    </form>
    <p class="auth-alt"><a href="<?= route('login') ?>">Back to sign in</a></p>
</div>
