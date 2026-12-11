<section class="card error-page">
    <p class="error-code">500</p>
    <h1>Something went wrong</h1>
    <p class="muted">An unexpected server error occurred. Check that MySQL is running and the database was imported.</p>
    <?php if (!empty($detail)): ?><pre class="debug"><?= e($detail) ?></pre><?php endif; ?>
    <a class="btn btn-primary" href="<?= e(url('')) ?>">Go to start page</a>
</section>
