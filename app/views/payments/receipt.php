<div class="page-head no-print">
    <h1>Payment receipt</h1>
    <div class="actions">
        <a class="btn btn-ghost" href="<?= e(url('payments')) ?>">&larr; Payments</a>
        <button type="button" class="btn btn-primary" data-print>Print receipt</button>
    </div>
</div>

<article class="card receipt">
    <header class="receipt-head">
        <div>
            <h2><?= e(config('app.name')) ?> School</h2>
            <p class="muted">Official fee payment receipt</p>
        </div>
        <div class="receipt-no">
            <span class="muted small">Receipt No.</span>
            <strong><?= e($payment['receipt_no']) ?></strong>
        </div>
    </header>

    <dl class="receipt-grid">
        <dt>Student</dt><dd><?= e($payment['full_name']) ?></dd>
        <dt>Reg. number</dt><dd><?= e($payment['reg_number']) ?></dd>
        <dt>Class</dt><dd><?= e($payment['class_level']) ?></dd>
        <dt>Term</dt><dd><?= e($payment['term']) ?></dd>
        <dt>Payment date</dt><dd><?= e($payment['payment_date']) ?></dd>
        <dt>Method</dt><dd><?= e($payment['method']) ?></dd>
    </dl>

    <table class="receipt-table">
        <tbody>
        <tr><th>Amount received</th><td class="num big"><?= e(money($payment['amount'])) ?></td></tr>
        <tr><th>Term fee due</th><td class="num"><?= e(money($payment['amount_due'])) ?></td></tr>
        <tr><th>Total paid to date</th><td class="num"><?= e(money($payment['amount_paid'])) ?></td></tr>
        <tr><th>Balance remaining</th><td class="num"><strong><?= e(money($payment['balance'])) ?></strong></td></tr>
        </tbody>
    </table>

    <footer class="receipt-foot">
        <p>Received by: <?= e(Auth::user()['username'] ?? '') ?> · Printed <?= e(date('Y-m-d H:i')) ?></p>
        <p class="muted small">This receipt was generated electronically by <?= e(config('app.name')) ?>.</p>
    </footer>
</article>
