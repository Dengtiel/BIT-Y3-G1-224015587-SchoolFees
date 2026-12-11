<?php
$due  = array_sum(array_column($fees, 'amount_due'));
$paid = array_sum(array_column($fees, 'amount_paid'));
$bal  = array_sum(array_column($fees, 'balance'));
?>
<div class="page-head">
    <div>
        <h1><?= e($student['full_name']) ?></h1>
        <p class="muted"><?= e($student['reg_number']) ?> · Class <?= e($student['class_level']) ?></p>
    </div>
    <div class="actions">
        <a class="btn btn-ghost" href="<?= e(url('students')) ?>">&larr; Students</a>
        <?php if (Auth::canWrite()): ?>
            <a class="btn btn-ghost" href="<?= e(url('students/edit', ['id' => $student['student_id']])) ?>">Edit</a>
            <a class="btn btn-primary" href="<?= e(url('fees/create', ['student_id' => $student['student_id']])) ?>">+ Add fee</a>
            <form method="post" action="<?= e(url('students/delete')) ?>" class="inline" data-confirm="Delete this student permanently?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($student['student_id']) ?>">
                <button class="btn btn-danger" type="submit">Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<section class="stats stats-3">
    <article class="stat"><span class="stat-label">Billed</span><strong class="stat-value"><?= e(money($due)) ?></strong></article>
    <article class="stat stat-good"><span class="stat-label">Paid</span><strong class="stat-value"><?= e(money($paid)) ?></strong></article>
    <article class="stat stat-warn"><span class="stat-label">Balance</span><strong class="stat-value"><?= e(money($bal)) ?></strong></article>
</section>

<section class="card">
    <div class="card-head"><h2>Fee records</h2></div>
    <?php if (!$fees): ?>
        <p class="empty">No fee records yet.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Term</th><th class="num">Due</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($fees as $f): $st = status_of($f); ?>
                <tr>
                    <td data-label="Term"><?= e($f['term']) ?></td>
                    <td data-label="Due" class="num"><?= e(money($f['amount_due'])) ?></td>
                    <td data-label="Paid" class="num"><?= e(money($f['amount_paid'])) ?></td>
                    <td data-label="Balance" class="num"><?= e(money($f['balance'])) ?></td>
                    <td data-label="Status"><span class="pill pill-<?= e($st) ?>"><?= e(ucfirst($st)) ?></span></td>
                    <td data-label="Actions" class="actions-cell">
                        <?php if (Auth::canWrite()): ?>
                            <?php if ((float) $f['balance'] > 0): ?>
                                <a class="btn btn-sm btn-primary" href="<?= e(url('payments/create', ['fee_id' => $f['fee_id']])) ?>">Pay</a>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-ghost" href="<?= e(url('fees/edit', ['id' => $f['fee_id']])) ?>">Edit</a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-head"><h2>Payment history</h2></div>
    <?php if (!$payments): ?>
        <p class="empty">No payments yet.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Receipt</th><th>Term</th><th>Date</th><th>Method</th><th class="num">Amount</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td data-label="Receipt"><a href="<?= e(url('payments/receipt', ['id' => $p['payment_id']])) ?>"><?= e($p['receipt_no']) ?></a></td>
                    <td data-label="Term"><?= e($p['term']) ?></td>
                    <td data-label="Date"><?= e($p['payment_date']) ?></td>
                    <td data-label="Method"><?= e($p['method']) ?></td>
                    <td data-label="Amount" class="num"><?= e(money($p['amount'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
