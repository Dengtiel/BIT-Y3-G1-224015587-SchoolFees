<div class="page-head">
    <div>
        <h1>Students</h1>
        <p class="muted">Search updates live as you type (Fetch + JSON API).</p>
    </div>
    <?php if (Auth::canWrite()): ?>
        <a class="btn btn-primary" href="<?= e(url('students/create')) ?>">+ Add student</a>
    <?php endif; ?>
</div>

<form class="filters card" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="students">
    <div class="field grow">
        <label for="student-search">Search by name or reg. number</label>
        <input id="student-search" name="q" type="search" maxlength="100" value="<?= e($q) ?>" placeholder="e.g. Achol or STU-2026" autocomplete="off">
    </div>
    <div class="field">
        <label for="class-filter">Class</label>
        <select id="class-filter" name="class">
            <option value="">All classes</option>
            <?php foreach (Student::CLASS_LEVELS as $c): ?>
                <option value="<?= e($c) ?>" <?= $class === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-ghost">Filter</button>
</form>

<div class="card">
    <p class="muted small"><span id="result-count"><?= count($students) ?></span> student(s) <span class="spinner" id="search-spinner" hidden></span></p>
    <div class="table-wrap">
        <table id="students-table"
               data-api="<?= e(url('api/students/search')) ?>"
               data-can-write="<?= Auth::canWrite() ? '1' : '0' ?>"
               data-currency="<?= e(config('app.currency')) ?>">
            <thead>
            <tr><th>Reg. No.</th><th>Full name</th><th>Class</th><th class="num">Billed</th><th class="num">Paid</th><th class="num">Balance</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if (!$students): ?>
                <tr><td colspan="7" class="empty">No students found.</td></tr>
            <?php endif; ?>
            <?php foreach ($students as $s): ?>
                <tr>
                    <td data-label="Reg. No."><?= e($s['reg_number']) ?></td>
                    <td data-label="Full name"><a href="<?= e(url('students/show', ['id' => $s['student_id']])) ?>"><?= e($s['full_name']) ?></a></td>
                    <td data-label="Class"><?= e($s['class_level']) ?></td>
                    <td data-label="Billed" class="num"><?= e(money($s['total_due'])) ?></td>
                    <td data-label="Paid" class="num"><?= e(money($s['total_paid'])) ?></td>
                    <td data-label="Balance" class="num <?= (float) $s['total_balance'] > 0 ? 'text-warn' : 'text-good' ?>"><?= e(money($s['total_balance'])) ?></td>
                    <td data-label="Actions" class="actions-cell">
                        <a class="btn btn-sm btn-ghost" href="<?= e(url('students/show', ['id' => $s['student_id']])) ?>">View</a>
                        <?php if (Auth::canWrite()): ?>
                            <a class="btn btn-sm btn-ghost" href="<?= e(url('students/edit', ['id' => $s['student_id']])) ?>">Edit</a>
                            <form method="post" action="<?= e(url('students/delete')) ?>" class="inline" data-confirm="Delete student <?= e($s['full_name']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($s['student_id']) ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
