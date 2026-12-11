<?php
$isEdit = $student !== null;
$val = static fn(string $k) => old($k, $isEdit ? $student[$k] : '');
?>
<div class="page-head">
    <h1><?= $isEdit ? 'Edit student' : 'Add student' ?></h1>
    <a class="btn btn-ghost" href="<?= e(url('students')) ?>">&larr; Back</a>
</div>

<form class="card form-card" method="post" action="<?= e(url($isEdit ? 'students/update' : 'students/store')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($student['student_id']) ?>"><?php endif; ?>

    <div class="grid-2">
        <div class="field">
            <label for="reg_number">Registration number</label>
            <input id="reg_number" name="reg_number" type="text" required maxlength="30"
                   pattern="[A-Za-z0-9][A-Za-z0-9\-\/]{2,29}" data-pattern-msg="3-30 letters, digits, '-' or '/'."
                   data-uppercase placeholder="STU-2026-0011" value="<?= e($val('reg_number')) ?>">
            <?= field_error($errors, 'reg_number') ?>
        </div>
        <div class="field">
            <label for="class_level">Class level</label>
            <select id="class_level" name="class_level" required>
                <option value="">— Select class —</option>
                <?php foreach (Student::CLASS_LEVELS as $c): ?>
                    <option value="<?= e($c) ?>" <?= $val('class_level') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'class_level') ?>
        </div>
    </div>
    <div class="field">
        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" type="text" required minlength="2" maxlength="100"
               value="<?= e($val('full_name')) ?>" placeholder="e.g. Achol Deng Garang">
        <?= field_error($errors, 'full_name') ?>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Add student' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('students')) ?>">Cancel</a>
    </div>
</form>
