<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Welcome') ?> · <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body class="auth-body">
<main class="auth-wrap">
    <div class="auth-brand">
        <span class="brand-mark" aria-hidden="true">₣</span>
        <h1><?= e(config('app.name')) ?></h1>
        <p><?= e(config('app.tagline')) ?> — track balances, payments and receipts.</p>
    </div>
    <div class="card auth-card">
        <?php foreach (take_flash() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" role="status" data-flash><?= e($f['msg']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </div>
</main>
</body>
</html>
