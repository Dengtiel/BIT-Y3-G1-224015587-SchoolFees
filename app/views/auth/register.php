<h2>Create account</h2>
<form method="post" action="<?= e(url('register')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" required minlength="3" maxlength="30"
               pattern="[A-Za-z0-9_]{3,30}" data-pattern-msg="3-30 letters, digits or underscores."
               autocomplete="username" value="<?= e(old('username')) ?>">
        <?= field_error($errors, 'username') ?>
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required maxlength="120" autocomplete="email" value="<?= e(old('email')) ?>">
        <?= field_error($errors, 'email') ?>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required minlength="8" maxlength="72"
               pattern="(?=.*[A-Za-z])(?=.*\d).{8,72}" data-pattern-msg="At least 8 characters with a letter and a number."
               autocomplete="new-password" data-strength>
        <div class="strength" aria-live="polite"><span class="strength-bar"></span><small class="strength-label"></small></div>
        <?= field_error($errors, 'password') ?>
    </div>
    <div class="field">
        <label for="password_confirm">Confirm password</label>
        <input id="password_confirm" name="password_confirm" type="password" required data-match="password"
               data-match-msg="Passwords do not match." autocomplete="new-password">
        <?= field_error($errors, 'password_confirm') ?>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Register</button>
</form>
<p class="muted center">Already registered? <a href="<?= e(url('login')) ?>">Log in</a></p>
