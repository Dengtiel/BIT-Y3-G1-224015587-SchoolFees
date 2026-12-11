<h2>Log in</h2>
<form method="post" action="<?= e(url('login')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="login">Username or email</label>
        <input id="login" name="login" type="text" required maxlength="120" autocomplete="username" value="<?= e(old('login')) ?>" autofocus>
        <?= field_error($errors, 'login') ?>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <?= field_error($errors, 'password') ?>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Log in</button>
</form>
<p class="muted center">No account? <a href="<?= e(url('register')) ?>">Register here</a></p>
<details class="demo-creds">
    <summary>Demo accounts</summary>
    <ul>
        <li><code>admin</code> / <code>Admin@123</code></li>
        <li><code>bursar</code> / <code>Bursar@123</code></li>
        <li><code>viewer</code> / <code>Viewer@123</code></li>
    </ul>
</details>
