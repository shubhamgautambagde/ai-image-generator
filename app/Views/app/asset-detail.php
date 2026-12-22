<h1>Image #<?= $asset['id'] ?></h1>
<div class="detail-grid">
    <div>
        <div class="detail-image">
            <img src="<?= route('asset.preview', ['id' => $asset['id']]) ?>" alt="Generated image #<?= $asset['id'] ?>">
        </div>
        <div class="tile-actions" style="margin-top:.8rem">
            <button class="btn btn-ghost" data-favorite="<?= $asset['id'] ?>"><?= $asset['is_favorite'] ? '★ Favorited' : '☆ Favorite' ?></button>
            <a class="btn btn-primary" href="<?= route('download', ['id' => $asset['id']]) ?>">Download (<?= e($asset['mime_type']) ?>)</a>
        </div>

        <form class="card" data-variation-form="<?= $asset['id'] ?>" style="margin-top:1rem">
            <?= Csrf::field() ?>
            <h2>Create variation</h2>
            <label for="modifier">Prompt modifier</label>
            <input id="modifier" name="modifier" maxlength="255" placeholder="e.g. warmer light, closer crop, night version">
            <p class="field-hint">Queues a new job based on this image’s prompt; the parent link is recorded automatically.</p>
            <button class="btn btn-ghost btn-sm" type="submit">Queue variation (1 credit)</button>
        </form>

        <?php if ($variants): ?>
            <div class="card">
                <h2>Variations of this image</h2>
                <div class="gallery-grid">
                    <?php foreach ($variants as $v): ?>
                        <div class="tile">
                            <img src="<?= route('asset.preview', ['id' => $v['child_asset_id']]) ?>" alt="Variation" loading="lazy">
                            <div class="tile-body small muted"><?= e($v['prompt_modifier'] ?: 'variant') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <aside>
        <div class="card">
            <h2>Metadata</h2>
            <ul class="meta-list">
                <li><span>Dimensions</span><span><?= (int)$asset['width'] ?> × <?= (int)$asset['height'] ?>px</span></li>
                <li><span>Format</span><span><?= e($asset['mime_type']) ?></span></li>
                <li><span>Size</span><span><?= number_format((int)$asset['file_size'] / 1024, 1) ?> KB</span></li>
                <li><span>Moderation</span><span class="badge badge-<?= e($asset['moderation_status']) ?>"><?= e($asset['moderation_status']) ?></span></li>
                <li><span>Downloads</span><span><?= (int)$asset['downloads_count'] ?></span></li>
                <li><span>Created</span><span><?= display_date($asset['created_at']) ?></span></li>
            </ul>
        </div>
        <div class="card">
            <h2>Prompt</h2>
            <p><?= e($job['prompt_text'] ?? '') ?></p>
            <?php if (!empty($job['negative_prompt'])): ?><p class="small muted">Avoid: <?= e($job['negative_prompt']) ?></p><?php endif; ?>
            <p class="small muted">Style: <?= e($job['style'] ?? '') ?> · Aspect: <?= e($job['aspect_ratio'] ?? '') ?></p>
        </div>
        <?php if ($collections): ?>
            <div class="card">
                <h2>Add to collection</h2>
                <form method="post" action="<?= route('collections.item.add', ['id' => 0]) ?>#">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="asset_id" value="<?= $asset['id'] ?>">
                    <select name="collection_id" required>
                        <?php foreach ($collections as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-ghost btn-sm" style="margin-top:.6rem" type="submit">Add</button>
                </form>
                <p class="field-hint">Create collections from the Collections page.</p>
            </div>
        <?php endif; ?>
        <?php if ($events): ?>
            <div class="card">
                <h2>Moderation history</h2>
                <?php foreach ($events as $ev): ?>
                    <p class="small"><span class="badge badge-<?= $ev['verdict'] === 'approve' ? 'approved' : 'quarantined' ?>"><?= e($ev['verdict']) ?></span>
                    <?= e($ev['rule_name']) ?> · <?= e($ev['reason']) ?><br><span class="muted"><?= display_date($ev['created_at']) ?></span></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </aside>
</div>
