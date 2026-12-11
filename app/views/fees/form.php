<?php
$isEdit  = $fee !== null;
$selSid  = old('student_id', $isEdit ? $fee['student_id'] : ($presetSid ?: ''));
$selTerm = old('term', $isEdit ? $fee['term'] : '');
$terms   = Fee::termOptions();
if ($selTerm !== '' && !in_array($selTerm, $terms, true)) {
    array_unshift($terms, $selTerm);
}
?>
<div class="page-head">
    <h1><?= $isEdit ? 'Edit fee record' : 'Add fee record' ?></h1>
    <a class="btn btn-ghost" href="<?= e(url('fees')) ?>">&larr; Back</a>
</div>

<form class="card form-card" method="post" action="<?= e(url($isEdit ? 'fees/update' : 'fees/store')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= e($fee['fee_id']) ?>">
        <input type="hidden" name="student_id" value="<?= e($fee['student_id']) ?>">
        <div class="field">
            <label>Student</label>
            <p class="readonly"><?= e($fee['full_name']) ?> (<?= e($fee['reg_number']) ?>)</p>
            <p class="muted small">Already paid: <?= e(money($fee['amount_paid'])) ?> — amount due cannot be set below this.</p>
        </div>
    <?php else: ?>
        <div class="field">
            <label for="student_id">Student</label>
            <select id="student_id" name="student_id" required>
                <option value="">— Select student —</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?= e($s['student_id']) ?>" <?= (string) $selSid === (string) $s['student_id'] ? 'selected' : '' ?>>
                        <?= e($s['full_name']) ?> (<?= e($s['reg_number']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'student_id') ?>
        </div>
    <?php endif; ?>

    <div class="grid-2">
        <div class="field">
            <label for="term">Term</label>
            <select id="term" name="term" required>
                <option value="">— Select term —</option>
                <?php foreach ($terms as $t): ?>
                    <option value="<?= e($t) ?>" <?= $selTerm === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'term') ?>
        </div>
        <div class="field">
            <label for="amount_due">Amount due (<?= e(config('app.currency')) ?>)</label>
            <input id="amount_due" name="amount_due" type="number" required min="1" step="0.01" max="99999999.99"
                   <?php if ($isEdit): ?>data-min-value="<?= e($fee['amount_paid']) ?>" data-min-msg="Cannot be less than the amount already paid."<?php endif; ?>
                   value="<?= e(old('amount_due', $isEdit ? $fee['amount_due'] : '')) ?>">
            <?= field_error($errors, 'amount_due') ?>
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create fee record' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('fees')) ?>">Cancel</a>
    </div>
</form>
