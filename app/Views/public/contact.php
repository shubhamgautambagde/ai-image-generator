<div class="card narrow">
    <h1>Contact &amp; help</h1>
    <p class="muted">Questions about credits, providers or accounts? Send a note; rate limiting applies to this endpoint.</p>
    <form method="post" action="<?= route('contact.submit') ?>" class="form-grid">
        <?= Csrf::field() ?>
        <div><label for="name">Name</label><input id="name" name="name" required maxlength="120" value="<?= old('name') ?>"></div>
        <div><label for="email">Email</label><input id="email" name="email" type="email" required maxlength="190" value="<?= old('email') ?>"></div>
        <div><label for="message">Message</label><textarea id="message" name="message" required minlength="10" maxlength="2000"><?= old('message') ?></textarea></div>
        <button class="btn btn-primary" type="submit">Send message</button>
    </form>
</div>
