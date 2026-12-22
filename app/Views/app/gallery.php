<h1>Private gallery</h1>
<form class="card toolbar" method="get" action="<?= route('gallery') ?>">
    <div class="field"><input type="text" name="q" placeholder="Search prompts…" value="<?= e($filters['q'] ?? '') ?>"></div>
    <div class="field">
        <select name="style">
            <option value="">All styles</option>
            <?php foreach ($styles as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= ($filters['style'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <select name="aspect">
            <option value="">All aspects</option>
            <?php foreach ($aspects as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= ($filters['aspect'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="checkbox-row"><input type="checkbox" name="favorite" value="1" <?= !empty($filters['favorite']) ? 'checked' : '' ?> id="fav"><label for="fav">Favorites only</label></div>
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
    <a class="btn btn-primary btn-sm" href="<?= route('studio') ?>">New image</a>
</form>

<?php if (!$assets): ?>
    <div class="card empty-state">No approved images match this filter.
        <p class="muted small">Rejected or quarantined items are hidden here and visible only to moderators.</p>
        <a class="btn btn-primary" href="<?= route('studio') ?>">Generate your first image</a>
    </div>
<?php else: ?>
    <div class="gallery-grid">
        <?php foreach ($assets as $asset): ?>
            <div class="tile">
                <a href="<?= route('asset.detail', ['id' => $asset['id']]) ?>">
                    <img src="<?= route('asset.preview', ['id' => $asset['id']]) ?>" alt="<?= e(mb_strimwidth($asset['prompt_text'] ?? 'Generated image', 0, 60, '…')) ?>" loading="lazy">
                </a>
                <div class="tile-body">
                    <p class="tile-prompt"><?= e($asset['prompt_text']) ?></p>
                    <div class="tile-actions">
                        <button class="btn btn-ghost btn-sm" data-favorite="<?= $asset['id'] ?>"><?= $asset['is_favorite'] ? '★ Favorited' : '☆ Favorite' ?></button>
                        <a class="btn btn-ghost btn-sm" href="<?= route('download', ['id' => $asset['id']]) ?>">Download</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?>
        <div class="pagination">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-ghost' ?>" href="?page=<?= $p ?>&<?= http_build_query(array_filter($filters)) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
