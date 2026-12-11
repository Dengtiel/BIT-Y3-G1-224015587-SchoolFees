<?php
$selFee = old('fee_id', $presetFee ?: '');
$today  = date('Y-m-d');
?>
<div class="page-head">
    <h1>Record payment</h1>
    <a class="btn btn-ghost" href="<?= e(url('payments')) ?>">&larr; Back</a>
</div>

<form class="card form-card" method="post" action="<?= e(url('payments/store')) ?>" novalidate data-validate id="payment-form"
      data-search-api="<?= e(url('api/students/search')) ?>"
      data-fees-api="<?= e(url('api/students/fees')) ?>"
      data-currency="<?= e(config('app.currency')) ?>">
    <?= csrf_field() ?>

    <div class="field autocomplete">
        <label for="student-lookup">Find student <span class="muted small">(optional — filters the fee list)</span></label>
        <input id="student-lookup" type="search" autocomplete="off" maxlength="100" placeholder="Type a name or reg. number…"
               role="combobox" aria-expanded="false" aria-controls="student-results" aria-autocomplete="list">
        <ul id="student-results" class="suggestions" role="listbox" hidden></ul>
    </div>

    <div class="field">
        <label for="fee_id">Fee record (term)</label>
        <select id="fee_id" name="fee_id" required>
            <option value="">— Select an outstanding fee —</option>
            <?php foreach ($outstanding as $f): ?>
                <option value="<?= e($f['fee_id']) ?>" data-balance="<?= e($f['balance']) ?>"
                    <?= (string) $selFee === (string) $f['fee_id'] ? 'selected' : '' ?>>
                    <?= e($f['full_name']) ?> (<?= e($f['reg_number']) ?>) — <?= e($f['term']) ?> — balance <?= e(money($f['balance'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'fee_id') ?>
        <p class="balance-box" id="balance-box" hidden>Outstanding balance: <strong id="balance-value"></strong></p>
    </div>

    <div class="grid-3">
        <div class="field">
            <label for="amount">Amount (<?= e(config('app.currency')) ?>)</label>
            <input id="amount" name="amount" type="number" required min="0.01" step="0.01" value="<?= e(old('amount')) ?>"
                   data-max-msg="Amount cannot exceed the outstanding balance.">
            <?= field_error($errors, 'amount') ?>
        </div>
        <div class="field">
            <label for="payment_date">Payment date</label>
            <input id="payment_date" name="payment_date" type="date" required max="<?= e($today) ?>" value="<?= e(old('payment_date', $today)) ?>">
            <?= field_error($errors, 'payment_date') ?>
        </div>
        <div class="field">
            <label for="method">Method</label>
            <select id="method" name="method" required>
                <option value="">— Select —</option>
                <?php foreach (Payment::METHODS as $m): ?>
                    <option value="<?= e($m) ?>" <?= old('method') === $m ? 'selected' : '' ?>><?= e($m) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'method') ?>
        </div>
    </div>
    <p class="muted small">A unique receipt number is generated automatically when you save.</p>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save &amp; print receipt</button>
        <a class="btn btn-ghost" href="<?= e(url('payments')) ?>">Cancel</a>
    </div>
</form>
