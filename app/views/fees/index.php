<div class="page-head">
    <div>
        <h1>Fees</h1>
        <p class="muted">Term fee records with live balances.</p>
    </div>
    <?php if (Auth::canWrite()): ?>
        <a class="btn btn-primary" href="<?= e(url('fees/create')) ?>">+ Add fee record</a>
    <?php endif; ?>
</div>

<form class="filters card" method="get" action="index.php">
    <input type="hidden" name="r" value="fees">
    <div class="field grow">
        <label for="fq">Student</label>
        <input id="fq" name="q" type="search" maxlength="100" value="<?= e($filters['q']) ?>" placeholder="Name or reg. number">
    </div>
    <div class="field">
        <label for="fterm">Term</label>
        <select id="fterm" name="term">
            <option value="">All terms</option>
            <?php foreach ($terms as $t): ?>
                <option value="<?= e($t) ?>" <?= $filters['term'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="fstatus">Status</label>
        <select id="fstatus" name="status">
            <option value="">Any</option>
            <?php foreach (['paid' => 'Paid', 'partial' => 'Partial', 'unpaid' => 'Unpaid'] as $k => $l): ?>
                <option value="<?= e($k) ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-ghost" type="submit">Filter</button>
</form>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Class</th><th>Term</th><th class="num">Due</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$fees): ?><tr><td colspan="8" class="empty">No fee records match.</td></tr><?php endif; ?>
            <?php foreach ($fees as $f): $st = status_of($f); ?>
                <tr>
                    <td data-label="Student"><a href="<?= e(url('students/show', ['id' => $f['student_id']])) ?>"><?= e($f['full_name']) ?></a><br><small class="muted"><?= e($f['reg_number']) ?></small></td>
                    <td data-label="Class"><?= e($f['class_level']) ?></td>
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
                            <form method="post" action="<?= e(url('fees/delete')) ?>" class="inline" data-confirm="Delete the <?= e($f['term']) ?> fee for <?= e($f['full_name']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($f['fee_id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
