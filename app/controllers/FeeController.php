<?php
declare(strict_types=1);

final class FeeController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $model   = new Fee();
        $filters = [
            'q'      => mb_substr(input($_GET, 'q'), 0, 100),
            'term'   => input($_GET, 'term'),
            'status' => in_array(input($_GET, 'status'), ['paid', 'partial', 'unpaid'], true) ? input($_GET, 'status') : '',
        ];
        view('fees/index', [
            'title'   => 'Fees',
            'fees'    => $model->all($filters),
            'terms'   => $model->terms(),
            'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $this->requireWrite();
        view('fees/form', [
            'title'     => 'Add fee record',
            'fee'       => null,
            'students'  => (new Student())->options(),
            'presetSid' => $this->idFrom($_GET, 'student_id'),
        ]);
    }

    public function store(): void
    {
        $this->requireWrite();
        $model = new Fee();
        $data  = $this->normalise($_POST);
        $sid   = (int) $data['student_id'];
        $v     = $this->baseValidator($data);
        if ($sid > 0 && (new Student())->find($sid) === null) {
            $v->addError('student_id', 'Selected student does not exist.');
        }
        if (!$v->fails() && $model->termTaken($sid, $data['term'])) {
            $v->addError('term', 'This student already has a fee record for ' . $data['term'] . '.');
        }
        if ($v->fails()) {
            $this->backWithErrors('fees/create', [], $v->errors(), $data);
        }
        $model->create($sid, $data['term'], $data['amount_due']);
        flash('success', 'Fee record created.');
        redirect('students/show', ['id' => $sid]);
    }

    public function edit(): void
    {
        $this->requireWrite();
        $fee = (new Fee())->find($this->idFrom($_GET)) ?? $this->notFound('Fee record');
        view('fees/form', ['title' => 'Edit fee record', 'fee' => $fee, 'students' => [], 'presetSid' => 0]);
    }

    public function update(): void
    {
        $this->requireWrite();
        $model = new Fee();
        $id    = $this->idFrom($_POST);
        $fee   = $model->find($id) ?? $this->notFound('Fee record');
        $data  = $this->normalise($_POST);
        $data['student_id'] = (string) $fee['student_id'];   // student cannot be changed on an existing fee
        $v = $this->baseValidator($data);
        if (!$v->fails() && $model->termTaken((int) $fee['student_id'], $data['term'], $id)) {
            $v->addError('term', 'This student already has a fee record for ' . $data['term'] . '.');
        }
        if (!$v->fails() && to_cents($data['amount_due']) < to_cents($fee['amount_paid'])) {
            $v->addError('amount_due', 'Amount due cannot be less than the amount already paid (' . money($fee['amount_paid']) . ').');
        }
        if ($v->fails()) {
            $this->backWithErrors('fees/edit', ['id' => $id], $v->errors(), $data);
        }
        $model->update($id, $data['term'], $data['amount_due']);
        flash('success', 'Fee record updated.');
        redirect('fees');
    }

    public function delete(): void
    {
        $this->requireWrite();
        $model = new Fee();
        $id    = $this->idFrom($_POST);
        $fee   = $model->find($id) ?? $this->notFound('Fee record');
        if ($model->paymentCount($id) > 0) {
            flash('error', 'Cannot delete a fee that has payments. Delete its payments first.');
            redirect('fees');
        }
        $model->delete($id);
        flash('success', 'Fee record for ' . $fee['full_name'] . ' (' . $fee['term'] . ') deleted.');
        redirect('fees');
    }

    private function normalise(array $src): array
    {
        return [
            'id'         => $src['id'] ?? '',
            'student_id' => input($src, 'student_id'),
            'term'       => input($src, 'term'),
            'amount_due' => str_replace(',', '', input($src, 'amount_due')),
        ];
    }

    private function baseValidator(array $data): Validator
    {
        return (new Validator($data))
            ->required('student_id', 'Student')
            ->regex('student_id', '/^[1-9]\d*$/', 'Select a valid student.')
            ->required('term', 'Term')
            ->regex('term', Fee::TERM_PATTERN, 'Term must look like "2026 Term 1".')
            ->required('amount_due', 'Amount due')
            ->money('amount_due', 'Amount due');
    }
}
