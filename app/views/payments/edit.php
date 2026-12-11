<?php $maxAllowed = (float) $payment['balance'] + (float) $payment['amount']; ?>
<div class="page-head">
    <h1>Edit payment <?= e($payment['receipt_no']) ?></h1>
    <a class="btn btn-ghost" href="<?= e(url('payments')) ?>">&larr; Back</a>
</div>

<form class="card form-card" method="post" action="<?= e(url('payments/update')) ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($payment['payment_id']) ?>">
    <div class="field">
        <label>Fee record</label>
        <p class="readonly"><?= e($payment['full_name']) ?> (<?= e($payment['reg_number']) ?>) — <?= e($payment['term']) ?></p>
        <p class="muted small">Maximum allowed for this payment: <?= e(money($maxAllowed)) ?></p>
    </div>
    <div class="grid-3">
        <div class="field">
            <label for="amount">Amount (<?= e(config('app.currency')) ?>)</label>
            <input id="amount" name="amount" type="number" required min="0.01" step="0.01" max="<?= e(number_format($maxAllowed, 2, '.', '')) ?>"
                   data-max-msg="Amount cannot exceed <?= e(money($maxAllowed)) ?>." value="<?= e(old('amount', $payment['amount'])) ?>">
            <?= field_error($errors, 'amount') ?>
        </div>
        <div class="field">
            <label for="payment_date">Payment date</label>
            <input id="payment_date" name="payment_date" type="date" required max="<?= e(date('Y-m-d')) ?>" value="<?= e(old('payment_date', $payment['payment_date'])) ?>">
            <?= field_error($errors, 'payment_date') ?>
        </div>
        <div class="field">
            <label for="method">Method</label>
            <select id="method" name="method" required>
                <?php foreach (Payment::METHODS as $m): ?>
                    <option value="<?= e($m) ?>" <?= old('method', $payment['method']) === $m ? 'selected' : '' ?>><?= e($m) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'method') ?>
        </div>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="btn btn-ghost" href="<?= e(url('payments')) ?>">Cancel</a>
    </div>
</form>
