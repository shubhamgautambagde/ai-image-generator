<div class="card auth-card">
    <h1>Create your account</h1>
    <form method="post" action="<?= route('register.submit') ?>" class="form-grid">
        <?= Csrf::field() ?>
        <div><label for="full_name">Display name</label><input id="full_name" name="full_name" required maxlength="120" value="<?= old('full_name') ?>"></div>
        <div><label for="email">Email</label><input id="email" name="email" type="email" required maxlength="190" value="<?= old('email') ?>" autocomplete="email"></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"><p class="field-hint">At least 8 characters.</p></div>
        <div><label for="password_confirm">Confirm password</label><input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password"></div>
        <div>
            <label for="timezone">Timezone</label>
            <select id="timezone" name="timezone">
                <?php foreach (DateTimeZone::listIdentifiers() as $tz): ?>
                    <option value="<?= e($tz) ?>" <?= $tz === 'UTC' ? 'selected' : '' ?>><?= e($tz) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Create account</button>
    </form>
    <p class="auth-alt">Already registered? <a href="<?= route('login') ?>">Sign in</a></p>
</div>
