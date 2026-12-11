<div class="page-head">
    <div>
        <h1>Payments</h1>
        <p class="muted"><?= count($payments) ?> payment(s) · total <?= e(money($sum)) ?></p>
    </div>
    <?php if (Auth::canWrite()): ?>
        <a class="btn btn-primary" href="<?= e(url('payments/create')) ?>">+ Record payment</a>
    <?php endif; ?>
</div>

<form class="filters card" method="get" action="index.php">
    <input type="hidden" name="r" value="payments">
    <div class="field grow">
        <label for="pq">Search</label>
        <input id="pq" name="q" type="search" maxlength="100" value="<?= e($filters['q']) ?>" placeholder="Student, reg. no. or receipt no.">
    </div>
    <div class="field">
        <label for="pmethod">Method</label>
        <select id="pmethod" name="method">
            <option value="">Any</option>
            <?php foreach (Payment::METHODS as $m): ?>
                <option value="<?= e($m) ?>" <?= $filters['method'] === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="pfrom">From</label>
        <input id="pfrom" name="from" type="date" value="<?= e($filters['from']) ?>">
    </div>
    <div class="field">
        <label for="pto">To</label>
        <input id="pto" name="to" type="date" value="<?= e($filters['to']) ?>">
    </div>
    <button class="btn btn-ghost" type="submit">Filter</button>
</form>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Receipt</th><th>Student</th><th>Term</th><th>Date</th><th>Method</th><th class="num">Amount</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$payments): ?><tr><td colspan="7" class="empty">No payments match.</td></tr><?php endif; ?>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td data-label="Receipt"><?= e($p['receipt_no']) ?></td>
                    <td data-label="Student"><a href="<?= e(url('students/show', ['id' => $p['student_id']])) ?>"><?= e($p['full_name']) ?></a></td>
                    <td data-label="Term"><?= e($p['term']) ?></td>
                    <td data-label="Date"><?= e($p['payment_date']) ?></td>
                    <td data-label="Method"><?= e($p['method']) ?></td>
                    <td data-label="Amount" class="num"><?= e(money($p['amount'])) ?></td>
                    <td data-label="Actions" class="actions-cell">
                        <a class="btn btn-sm btn-ghost" href="<?= e(url('payments/receipt', ['id' => $p['payment_id']])) ?>">Receipt</a>
                        <?php if (Auth::canWrite()): ?>
                            <a class="btn btn-sm btn-ghost" href="<?= e(url('payments/edit', ['id' => $p['payment_id']])) ?>">Edit</a>
                            <form method="post" action="<?= e(url('payments/delete')) ?>" class="inline" data-confirm="Delete payment <?= e($p['receipt_no']) ?>? The fee balance will be restored.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($p['payment_id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
