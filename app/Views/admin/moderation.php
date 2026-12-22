<div class="callout">Quarantined assets are hidden from owner galleries. Approving restores visibility; rejecting keeps the quarantine and writes an audit event.</div>
<?php if (!$assets): ?>
    <div class="card empty-state">No quarantined or pending assets. Policy keyword scans run on every prompt.</div>
<?php else: ?>
<div class="grid grid-2">
    <?php foreach ($assets as $a): ?>
        <div class="card">
            <div class="detail-image" style="margin-bottom:.8rem">
                <img src="<?= route('admin.asset.preview', ['id' => $a['id']]) ?>" alt="Asset under review #<?= $a['id'] ?>">
            </div>
            <p class="small muted">Owner: <?= e($a['email']) ?> · <?= (int)$a['width'] ?>×<?= (int)$a['height'] ?> · <?= e($a['mime_type']) ?></p>
            <p class="small"><?= e(mb_strimwidth($a['prompt_text'] ?? '', 0, 140, '…')) ?></p>
            <span class="badge badge-<?= e($a['moderation_status']) ?>"><?= e($a['moderation_status']) ?></span>
            <form method="post" action="<?= route('admin.moderation.decision', ['id' => $a['id']]) ?>" style="margin-top:.7rem; display:flex; gap:.5rem; flex-wrap:wrap">
                <?= Csrf::field() ?>
                <button class="btn btn-primary btn-sm" name="decision" value="approve" type="submit">Approve</button>
                <input name="reason" placeholder="Reason for quarantine" maxlength="500" style="flex:1;min-width:180px">
                <button class="btn btn-danger btn-sm" name="decision" value="reject" type="submit">Keep quarantined</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
