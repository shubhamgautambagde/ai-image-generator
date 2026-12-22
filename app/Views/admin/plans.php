<div class="card">
    <h2>Existing plans</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Slug</th><th>Name</th><th>Price</th><th>Credits</th><th>Max px</th><th>Enabled</th></tr></thead>
        <tbody>
        <?php foreach ($plans as $p): ?>
            <tr>
                <td><?= e($p['slug']) ?></td>
                <td><?= e($p['name']) ?></td>
                <td><?= money_format($p['price_monthly'], $p['currency_code']) ?></td>
                <td><?= (int)$p['monthly_credits'] ?></td>
                <td><?= (int)$p['max_dimension'] ?></td>
                <td><?= $p['enabled'] ? 'yes' : 'no' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<form class="card" method="post" action="<?= route('admin.plans.save', ['id' => 0]) ?>">
    <?= Csrf::field() ?>
    <h2>Add / update plan</h2>
    <div class="form-row">
        <div><label for="slug">Slug</label><input id="slug" name="slug" required maxlength="40" placeholder="pro"></div>
        <div><label for="name">Name</label><input id="name" name="name" required maxlength="80"></div>
    </div>
    <label for="description">Description</label><input id="description" name="description" maxlength="500">
    <div class="form-row">
        <div><label for="price_monthly">Monthly price</label><input id="price_monthly" name="price_monthly" type="number" step="0.01" min="0" value="0"></div>
        <div><label for="currency_code">Currency</label><input id="currency_code" name="currency_code" maxlength="3" value="INR"></div>
    </div>
    <div class="form-row">
        <div><label for="monthly_credits">Monthly credits</label><input id="monthly_credits" name="monthly_credits" type="number" min="0" value="20"></div>
        <div><label for="max_dimension">Max edge (px)</label><input id="max_dimension" name="max_dimension" type="number" min="256" value="1024"></div>
    </div>
    <label for="features">Features (one per line)</label>
    <textarea id="features" name="features" rows="4"></textarea>
    <div class="form-row">
        <div class="checkbox-row"><input type="checkbox" id="enabled" name="enabled" value="1" checked><label for="enabled">Enabled publicly</label></div>
        <div><label for="sort_order">Sort order</label><input id="sort_order" name="sort_order" type="number" value="0"></div>
    </div>
    <button class="btn btn-primary" style="margin-top:.8rem" type="submit">Save plan</button>
</form>
