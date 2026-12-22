<h1>Generation #<?= $job['id'] ?> <span class="badge badge-<?= e($job['status']) ?>"><?= e($job['status']) ?></span></h1>

<div class="detail-grid">
    <div>
        <?php if ($asset): ?>
            <div class="detail-image">
                <img src="<?= route('asset.preview', ['id' => $asset['id']]) ?>" alt="Generated image for job #<?= $job['id'] ?>">
            </div>
            <p style="margin-top:.7rem">
                <a class="btn btn-primary" href="<?= route('download', ['id' => $asset['id']]) ?>">Download original</a>
                <a class="btn btn-ghost" href="<?= route('asset.detail', ['id' => $asset['id']]) ?>">Open gallery page</a>
            </p>
        <?php else: ?>
            <div class="card empty-state">
                No approved image for this job yet.
                <?php if ($job['status'] === 'failed' || $job['status'] === 'rejected'): ?>
                    <p class="small muted"><?= e($job['error_message'] ?: 'The provider did not return an approved result.') ?></p>
                    <form method="post" action="<?= route('job.retry', ['id' => $job['id']]) ?>"><?= Csrf::field() ?>
                        <button class="btn btn-primary" type="submit">Retry job</button>
                    </form>
                <?php elseif ($job['status'] === 'queued'): ?>
                    <p class="small muted">Waiting in queue. The worker or page tickle processes it shortly.</p>
                    <form method="post" action="<?= route('job.cancel', ['id' => $job['id']]) ?>" style="display:inline"><?= Csrf::field() ?>
                        <button class="btn btn-danger" type="submit">Cancel &amp; refund</button>
                    </form>
                <?php else: ?>
                    <p class="small muted">Check back in a moment.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($variants): ?>
            <div class="card" style="margin-top:1rem">
                <h2>Variations</h2>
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
            <h2>Request details</h2>
            <ul class="meta-list">
                <li><span>Provider</span><span><?= e($job['provider']) ?><?= $job['provider_job_id'] ? ' · ' . e($job['provider_job_id']) : '' ?></span></li>
                <li><span>Style</span><span><?= e($job['style']) ?></span></li>
                <li><span>Aspect</span><span><?= e($job['aspect_ratio']) ?></span></li>
                <li><span>Resolution</span><span><?= e($job['resolution']) ?>px</span></li>
                <li><span>Attempts</span><span><?= (int)$job['attempts'] ?></span></li>
                <li><span>Queued</span><span><?= display_date($job['queued_at']) ?></span></li>
                <?php if ($job['started_at']): ?><li><span>Started</span><span><?= display_date($job['started_at']) ?></span></li><?php endif; ?>
                <?php if ($job['finished_at']): ?><li><span>Finished</span><span><?= display_date($job['finished_at']) ?></span></li><?php endif; ?>
            </ul>
        </div>
        <div class="card">
            <h2>Prompt</h2>
            <p><?= e($job['prompt_text']) ?></p>
            <?php if (!empty($job['negative_prompt'])): ?><p class="small muted">Avoid: <?= e($job['negative_prompt']) ?></p><?php endif; ?>
        </div>
    </aside>
</div>
