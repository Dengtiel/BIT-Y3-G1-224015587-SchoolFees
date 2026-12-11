<?php
declare(strict_types=1);

/**
 * JSON API endpoints consumed by public/assets/js/app.js via fetch().
 *   GET index.php?r=api/students/search&q=...     live student search
 *   GET index.php?r=api/students/fees&student_id= fee records (+balances) of one student
 *   GET index.php?r=api/stats                     dashboard totals
 */
final class ApiController extends Controller
{
    private function guard(): void
    {
        if (!Auth::check()) {
            json_response(['ok' => false, 'error' => 'Unauthenticated'], 401);
        }
    }

    public function searchStudents(): void
    {
        $this->guard();
        $q     = mb_substr(input($_GET, 'q'), 0, 100);
        $class = input($_GET, 'class');
        if (!in_array($class, Student::CLASS_LEVELS, true)) {
            $class = '';
        }
        $limit = $this->idFrom($_GET, 'limit') ?: 50;
        $rows  = (new Student())->search($q, $class, min($limit, 200));
        json_response([
            'ok'    => true,
            'query' => $q,
            'count' => count($rows),
            'data'  => array_map(static fn(array $s) => [
                'student_id'    => (int) $s['student_id'],
                'reg_number'    => $s['reg_number'],
                'full_name'     => $s['full_name'],
                'class_level'   => $s['class_level'],
                'total_due'     => (float) $s['total_due'],
                'total_paid'    => (float) $s['total_paid'],
                'total_balance' => (float) $s['total_balance'],
            ], $rows),
        ]);
    }

    public function studentFees(): void
    {
        $this->guard();
        $sid     = $this->idFrom($_GET, 'student_id');
        $student = $sid ? (new Student())->find($sid) : null;
        if ($student === null) {
            json_response(['ok' => false, 'error' => 'Student not found'], 404);
        }
        $outstanding = ($_GET['outstanding'] ?? '') === '1';
        $fees = (new Fee())->forStudent($sid, $outstanding);
        json_response([
            'ok'      => true,
            'student' => ['student_id' => (int) $student['student_id'], 'full_name' => $student['full_name'], 'reg_number' => $student['reg_number']],
            'data'    => array_map(static fn(array $f) => [
                'fee_id'      => (int) $f['fee_id'],
                'term'        => $f['term'],
                'amount_due'  => (float) $f['amount_due'],
                'amount_paid' => (float) $f['amount_paid'],
                'balance'     => (float) $f['balance'],
                'status'      => status_of($f),
            ], $fees),
        ]);
    }

    public function stats(): void
    {
        $this->guard();
        $t = (new Fee())->totals();
        $due = (float) $t['total_due'];
        json_response([
            'ok'   => true,
            'data' => [
                'students'       => (new Student())->count(),
                'fee_records'    => (int) $t['fee_count'],
                'cleared'        => (int) $t['cleared'],
                'total_due'      => $due,
                'total_paid'     => (float) $t['total_paid'],
                'total_balance'  => (float) $t['total_balance'],
                'collection_pct' => $due > 0 ? round(((float) $t['total_paid'] / $due) * 100, 1) : 0,
                'month_total'    => (new Payment())->sumThisMonth(),
                'generated_at'   => date('c'),
            ],
        ]);
    }
}
