<section class="card narrow">
    <h1><?= e($title ?? 'Error') ?></h1>
    <p class="muted"><?= e($message ?? 'Something went wrong.') ?></p>
    <p><a class="btn btn-primary" href="<?= route('home') ?>">Back to home</a></p>
</section>
