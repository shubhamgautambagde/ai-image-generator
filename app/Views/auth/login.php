<div class="card auth-card">
    <h1>Sign in</h1>
    <form method="post" action="<?= route('login.submit') ?>" class="form-grid">
        <?= Csrf::field() ?>
        <div><label for="email">Email</label><input id="email" name="email" type="email" required value="<?= old('email') ?>" autocomplete="email"></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
        <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
    <p class="auth-alt">No account? <a href="<?= route('register') ?>">Create one free</a> · <a href="<?= route('forgot') ?>">Forgot password?</a></p>
</div>
