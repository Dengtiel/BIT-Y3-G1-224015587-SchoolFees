<section class="card error-page">
    <p class="error-code">404</p>
    <h1><?= e($what ?? 'Page') ?> not found</h1>
    <p class="muted">The item you requested does not exist or was removed.</p>
    
    <a class="btn btn-primary" href="<?= e(url('')) ?>">Go to start page</a>
</section>
