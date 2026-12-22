<h1>Profile settings</h1>
<div class="grid grid-2">
    <form class="card" method="post" action="<?= route('account.update') ?>">
        <?= Csrf::field() ?>
        <h2>Profile</h2>
        <div class="form-grid">
            <div><label for="full_name">Display name</label>
                <input id="full_name" name="full_name" required maxlength="120" value="<?= e($user['full_name'] ?? '') ?>"></div>
            <div><label for="email">Email</label>
                <input value="<?= e($user['email'] ?? '') ?>" disabled class="muted"></div>
            <div><label for="timezone">Timezone</label>
                <select id="timezone" name="timezone">
                    <?php foreach ($timezones as $tz): ?>
                        <option value="<?= e($tz) ?>" <?= ($user['timezone'] ?? 'UTC') === $tz ? 'selected' : '' ?>><?= e($tz) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div><label for="locale">Locale</label>
                <select id="locale" name="locale">
                    <?php foreach (['en' => 'English', 'de' => 'Deutsch', 'es' => 'Español', 'fr' => 'Français', 'it' => 'Italiano'] as $code => $label): ?>
                        <option value="<?= $code ?>" <?= ($user['locale'] ?? 'en') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <button class="btn btn-primary" style="margin-top:.8rem" type="submit">Save profile</button>
    </form>

    <div>
        <div class="card">
            <h2>Your data</h2>
            <p class="muted">Export your account record, prompts, jobs and ledger history as JSON.</p>
            <form method="post" action="<?= route('account.export') ?>">
                <?= Csrf::field() ?>
                <button class="btn btn-ghost" type="submit">Request data export</button>
            </form>
        </div>
        <div class="card">
            <h2>Danger zone</h2>
            <p class="muted">Deactivation soft-deletes the account and revokes access. Generated files remain subject to the retention policy.</p>
            <form method="post" action="<?= route('account.delete') ?>" onsubmit="return confirm('Deactivate this account? This cannot be undone from the UI.')">
                <?= Csrf::field() ?>
                <label class="checkbox-row"><input type="checkbox" name="confirm_delete" value="yes"> I understand the account will be deactivated</label>
                <button class="btn btn-danger" style="margin-top:.7rem" type="submit">Deactivate account</button>
            </form>
        </div>
    </div>
</div>
