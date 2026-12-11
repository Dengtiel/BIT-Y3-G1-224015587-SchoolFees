<?php
$isEdit = $user !== null;
$val = static fn(string $k) => old($k, $isEdit ? $user[$k] : '');
?>
<div class="page-head">
    <h1><?= $isEdit ? 'Edit user' : 'Add user' ?></h1>
    <a class="btn btn-ghost" href="<?= e(url('users')) ?>">&larr; Back</a>
</div>

<form class="card form-card" method="post" action="<?= e(url($isEdit ? 'users/update' : 'users/store')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($user['user_id']) ?>"><?php endif; ?>
    <div class="grid-2">
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required minlength="3" maxlength="30"
                   pattern="[A-Za-z0-9_]{3,30}" data-pattern-msg="3-30 letters, digits or underscores." value="<?= e($val('username')) ?>">
            <?= field_error($errors, 'username') ?>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required maxlength="120" value="<?= e($val('email')) ?>">
            <?= field_error($errors, 'email') ?>
        </div>
    </div>
    <div class="field">
        <label for="role">Role</label>
        <select id="role" name="role" required>
            <?php foreach (User::ROLES as $r): ?>
                <option value="<?= e($r) ?>" <?= $val('role') === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'role') ?>
    </div>
    <div class="grid-2">
        <div class="field">
            <label for="password"><?= $isEdit ? 'New password (leave blank to keep)' : 'Password' ?></label>
            <input id="password" name="password" type="password" <?= $isEdit ? '' : 'required' ?> minlength="8" maxlength="72"
                   pattern="(?=.*[A-Za-z])(?=.*\d).{8,72}" data-pattern-msg="At least 8 characters with a letter and a number."
                   autocomplete="new-password" data-strength>
            <div class="strength" aria-live="polite"><span class="strength-bar"></span><small class="strength-label"></small></div>
            <?= field_error($errors, 'password') ?>
        </div>
        <div class="field">
            <label for="password_confirm">Confirm password</label>
            <input id="password_confirm" name="password_confirm" type="password" <?= $isEdit ? '' : 'required' ?>
                   data-match="password" data-match-msg="Passwords do not match." autocomplete="new-password">
            <?= field_error($errors, 'password_confirm') ?>
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('users')) ?>">Cancel</a>
    </div>
</form>
