<?php $pct = (float) $totals['total_due'] > 0 ? round((float) $totals['total_paid'] / (float) $totals['total_due'] * 100, 1) : 0; ?>
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="muted">Live overview of school fee collection. <span data-stats-updated></span></p>
    </div>
    <div class="actions">
        <button type="button" class="btn btn-ghost" data-stats-refresh>&#8635; Refresh</button>
        <?php if (Auth::canWrite()): ?>
            <a class="btn btn-primary" href="<?= e(url('payments/create')) ?>">+ Record payment</a>
        <?php endif; ?>
    </div>
</div>

<section class="stats" data-stats-url="<?= e(url('api/stats')) ?>">
    <article class="stat">
        <span class="stat-label">Students</span>
        <strong class="stat-value" data-stat="students"><?= e($students) ?></strong>
        <span class="stat-sub"><span data-stat="fee_records"><?= e($totals['fee_count']) ?></span> fee records</span>
    </article>
    <article class="stat">
        <span class="stat-label">Total billed</span>
        <strong class="stat-value" data-stat="total_due" data-money><?= e(money($totals['total_due'])) ?></strong>
        <span class="stat-sub"><span data-stat="cleared"><?= e($totals['cleared']) ?></span> fully cleared</span>
    </article>
    <article class="stat stat-good">
        <span class="stat-label">Collected</span>
        <strong class="stat-value" data-stat="total_paid" data-money><?= e(money($totals['total_paid'])) ?></strong>
        <span class="stat-sub">This month: <span data-stat="month_total" data-money><?= e(money($monthTotal)) ?></span></span>
    </article>
    <article class="stat stat-warn">
        <span class="stat-label">Outstanding</span>
        <strong class="stat-value" data-stat="total_balance" data-money><?= e(money($totals['total_balance'])) ?></strong>
        <span class="stat-sub">Collection rate <span data-stat="collection_pct"><?= e($pct) ?></span>%</span>
    </article>
</section>

<div class="progress" role="progressbar" aria-label="Collection rate" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($pct) ?>">
    <span class="progress-bar" data-progress="<?= e($pct) ?>"></span>
</div>

<section class="card">
    <div class="card-head">
        <h2>Recent payments</h2>
        <a href="<?= e(url('payments')) ?>">View all &rarr;</a>
    </div>
    <?php if (!$recent): ?>
        <p class="empty">No payments recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Receipt</th><th>Student</th><th>Term</th><th>Method</th><th>Date</th><th class="num">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $p): ?>
                    <tr>
                        <td data-label="Receipt"><a href="<?= e(url('payments/receipt', ['id' => $p['payment_id']])) ?>"><?= e($p['receipt_no']) ?></a></td>
                        <td data-label="Student"><?= e($p['full_name']) ?></td>
                        <td data-label="Term"><?= e($p['term']) ?></td>
                        <td data-label="Method"><?= e($p['method']) ?></td>
                        <td data-label="Date"><?= e($p['payment_date']) ?></td>
                        <td data-label="Amount" class="num"><?= e(money($p['amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
