<h1>Collections</h1>
<div class="grid grid-2">
    <form class="card" method="post" action="<?= route('collections.create') ?>">
        <?= Csrf::field() ?>
        <h2>New collection</h2>
        <label for="name">Name</label>
        <input id="name" name="name" required minlength="2" maxlength="120" placeholder="e.g. Brand drafts">
        <button class="btn btn-primary" style="margin-top:.7rem" type="submit">Create</button>
    </form>
    <div class="card">
        <h2>Your collections</h2>
        <?php if (!$collections): ?>
            <p class="muted">No collections yet. Favorites live on images; groups help you organize sets.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Name</th><th>Items</th><th>Created</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($collections as $c): ?>
                    <tr>
                        <td><?= e($c['name']) ?></td>
                        <td><?= (int)$c['item_count'] ?></td>
                        <td class="small nowrap"><?= display_date($c['created_at']) ?></td>
                        <td>
                            <form method="post" action="<?= route('collections.delete', ['id' => $c['id']]) ?>"
                                  onsubmit="return confirm('Delete this collection? Images are not deleted.')">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="_method" value="DELETE">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div>
