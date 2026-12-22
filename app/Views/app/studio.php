<h1>Prompt studio</h1>
<?php if ($sandbox): ?>
    <div class="callout callout-warning">
        Sandbox mode: no external provider key is configured. Jobs render labeled local placeholder images (“SANDBOX PREVIEW — NOT AI-GENERATED”). Configure an OpenAI-compatible key in <a href="<?= route('admin.settings') ?>">Admin → Settings</a> when an admin.
    </div>
<?php endif; ?>

<div class="detail-grid">
    <form id="studio-form" class="card form-grid" method="post" action="<?= route('api.jobs.create') ?>">
        <?= Csrf::field() ?>
        <div data-form-errors></div>
        <div>
            <label for="prompt_text">Prompt</label>
            <textarea id="prompt_text" name="prompt_text" required minlength="3" maxlength="1200" placeholder="e.g. A minimalist mountain lake at dawn, soft mist, cinematic light"></textarea>
            <p class="field-hint">Required, 3–1200 characters. Policy-filtered server-side.</p>
        </div>
        <div>
            <label for="negative_prompt">Negative prompt (optional)</label>
            <textarea id="negative_prompt" name="negative_prompt" maxlength="600" placeholder="Things to avoid, e.g. watermark, extra fingers"></textarea>
        </div>
        <div class="form-row">
            <div>
                <label for="style">Style</label>
                <select id="style" name="style">
                    <?php foreach ($styles as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="aspect_ratio">Aspect ratio</label>
                <select id="aspect_ratio" name="aspect_ratio">
                    <?php foreach ($aspects as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label for="resolution">Resolution preset</label>
                <select id="resolution" name="resolution">
                    <?php foreach ($resolutions as $value => $label): ?>
                        <option value="<?= $value ?>"><?= e($label) ?> (<?= $value ?>px)</option>
                    <?php endforeach; ?>
                </select>
                <p class="field-hint">Your plan max: <?= (int)($plan['max_dimension'] ?? 1024) ?>px edge.</p>
            </div>
            <div>
                <label for="seed">Seed (optional)</label>
                <input id="seed" name="seed" type="number" min="0" max="2147483647" placeholder="Random if blank">
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Generate (1 credit)</button>
    </form>

    <aside>
        <div class="card">
            <h2>Balance</h2>
            <div class="stat"><div class="num"><?= (int)$balance ?></div><div class="label">credits · <?= e($plan['name'] ?? 'Free plan') ?></div></div>
            <p class="small muted">Each successful generation consumes one reserved credit; failures and rejections refund it.</p>
            <a class="btn btn-ghost btn-sm" href="<?= route('billing') ?>">Manage plan &amp; ledger</a>
        </div>
        <div class="card">
            <h2>Provider</h2>
            <?php foreach ($providers as $p): ?>
                <p class="small"><?= e($p['label']) ?>
                    <span class="badge <?= $p['configured'] ? 'badge-succeeded' : 'badge-failed' ?>"><?= $p['configured'] ? 'ready' : 'disabled' ?></span>
                    <?php if ($p['current']): ?><span class="badge badge-queued">active</span><?php endif; ?>
                </p>
            <?php endforeach; ?>
        </div>
        <div class="card">
            <h2>Recent jobs</h2>
            <div data-job-list class="form-grid">
                <template data-job-card-template>
                    <article class="card" data-job-id="">
                        <div><span class="badge badge-queued" data-job-status>queued</span></div>
                        <p class="small muted" data-job-prompt></p>
                        <div class="progress" data-job-progress><span></span></div>
                        <div data-job-asset style="margin-top:.6rem"></div>
                    </article>
                </template>
                <?php foreach ($recentJobs as $job): ?>
                    <article class="card" data-job-id="<?= $job['id'] ?>">
                        <div>
                            <a href="<?= route('job.detail', ['id' => $job['id']]) ?>">#<?= $job['id'] ?></a>
                            <span class="badge badge-<?= e($job['status']) ?>"><?= e($job['status']) ?></span>
                        </div>
                        <p class="small muted"><?= e(mb_strimwidth($job['prompt_text'] ?? '', 0, 80, '…')) ?></p>
                        <?php if (!empty($job['asset_id'])): ?>
                            <a class="btn btn-ghost btn-sm" href="<?= route('asset.detail', ['id' => $job['asset_id']]) ?>">Open result</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
                <?php if (!$recentJobs): ?><p class="muted small">No jobs yet.</p><?php endif; ?>
            </div>
        </div>
    </aside>
</div>
