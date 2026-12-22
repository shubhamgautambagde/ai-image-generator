<form method="post" action="<?= route('admin.settings.save') ?>" class="form-grid">
    <?= Csrf::field() ?>
    <div class="card">
        <h2>Brand</h2>
        <div class="form-row">
            <div><label for="brand_name">Site name</label><input id="brand_name" name="brand_name" value="<?= e($brand['name']) ?>"></div>
            <div><label for="brand_color">Accent color</label><input id="brand_color" name="brand_color" type="color" value="<?= e($brand['color']) ?>"></div>
        </div>
        <label for="brand_tagline">Tagline</label>
        <input id="brand_tagline" name="brand_tagline" value="<?= e($brand['tagline']) ?>">
    </div>

    <div class="card">
        <h2>Image provider</h2>
        <div class="callout callout-warning" data-test-result>
            Active adapter: <strong><?= e($provider['default']) ?></strong>. Keys are stored encrypted and never sent to the browser.
        </div>
        <div class="form-row">
            <div>
                <label for="provider_default">Default adapter</label>
                <select id="provider_default" name="provider_default">
                    <option value="sandbox" <?= $provider['default'] === 'sandbox' ? 'selected' : '' ?>>sandbox (local labeled placeholder)</option>
                    <option value="openai" <?= $provider['default'] === 'openai' ? 'selected' : '' ?>>openai (HTTPS API)</option>
                </select>
            </div>
            <div>
                <label for="openai_model">Model</label>
                <input id="openai_model" name="openai_model" value="<?= e($provider['openai_model']) ?>">
            </div>
        </div>
        <label for="openai_base">API base URL</label>
        <input id="openai_base" name="openai_base" value="<?= e($provider['openai_base']) ?>">
        <label for="openai_key">API key <?= $provider['openai_key_set'] ? '(stored; leave blank to keep)' : '(not set)' ?></label>
        <input id="openai_key" name="openai_key" type="password" autocomplete="off" placeholder="sk-...">
        <p style="margin-top:.7rem">
            <button type="button" class="btn btn-ghost btn-sm" data-provider-test data-provider="openai">Test OpenAI connection</button>
            <button type="button" class="btn btn-ghost btn-sm" data-provider-test data-provider="sandbox">Test sandbox renderer</button>
        </p>
    </div>

    <div class="card">
        <h2>Payment gateway</h2>
        <div class="callout callout-warning"><?= e($gatewayStatus['message']) ?></div>
        <div class="form-row">
            <div><label for="gateway_provider">Provider slug (e.g. stripe)</label>
                <input id="gateway_provider" name="gateway_provider" value="<?= e($gateway['provider']) ?>"></div>
            <div><label for="gateway_webhook_secret">Webhook signing secret <?= $gateway['secret_set'] ? '(stored)' : '' ?></label>
                <input id="gateway_webhook_secret" name="gateway_webhook_secret" type="password" autocomplete="off"></div>
        </div>
    </div>

    <div class="card">
        <h2>Moderation keyword policy</h2>
        <label for="blocklist">Blocked terms (one per line, matched case-insensitively in prompts)</label>
        <textarea id="blocklist" name="blocklist" rows="6"><?= e(implode("\n", $blocklist)) ?></textarea>
    </div>

    <button class="btn btn-primary" type="submit">Save settings</button>
</form>
