<?php
$me      = Auth::user();
$current = is_string($_GET['r'] ?? null) ? explode('/', $_GET['r'])[0] : 'dashboard';
$nav = [
    'dashboard' => 'Dashboard',
    'students'  => 'Students',
    'fees'      => 'Fees',
    'payments'  => 'Payments',
];
if (Auth::isAdmin()) {
    $nav['users'] = 'Users';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($title ?? 'FeeTrack') ?> · <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= e(url('dashboard')) ?>">
            <span class="brand-mark" aria-hidden="true">₣</span>
            <span><?= e(config('app.name')) ?><small><?= e(config('app.tagline')) ?></small></span>
        </a>
        <?php if ($me): ?>
            <button class="nav-toggle" type="button" aria-controls="main-nav" aria-expanded="false" data-nav-toggle>
                <span class="sr-only">Toggle menu</span>&#9776;
            </button>
            <nav id="main-nav" class="main-nav" aria-label="Main">
                <?php foreach ($nav as $key => $label): ?>
                    <a href="<?= e(url($key)) ?>" class="<?= $current === $key ? 'active' : '' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
                <span class="nav-user">
                    <?= e($me['username']) ?> <span class="badge badge-<?= e($me['role']) ?>"><?= e($me['role']) ?></span>
                </span>
                <form method="post" action="<?= e(url('logout')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Log out</button>
                </form>
            </nav>
        <?php endif; ?>
    </div>
</header>

<main class="container">
    <?php foreach (take_flash() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="status" data-flash><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="footer">
    <div class="container">
        &copy; <?= date('Y') ?> <?= e(config('app.name')) ?> — <?= e(config('app.tagline')) ?> · Deng Mayen Deng Akol (224015587)
    </div>
</footer>
</body>
</html>
