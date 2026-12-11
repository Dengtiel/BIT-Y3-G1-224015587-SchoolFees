<?php
declare(strict_types=1);

final class StudentController extends Controller
{
    public const REG_PATTERN  = '/^[A-Z0-9][A-Z0-9\-\/]{2,29}$/';
    public const NAME_PATTERN = "/^[\\p{L}][\\p{L} .'\\-]{1,99}$/u";

    public function index(): void
    {
        $this->requireLogin();
        $q     = input($_GET, 'q');
        $class = input($_GET, 'class');
        if (!in_array($class, Student::CLASS_LEVELS, true)) {
            $class = '';
        }
        view('students/index', [
            'title'    => 'Students',
            'students' => (new Student())->search(mb_substr($q, 0, 100), $class),
            'q'        => $q,
            'class'    => $class,
        ]);
    }

    public function show(): void
    {
        $this->requireLogin();
        $id      = $this->idFrom($_GET);
        $student = (new Student())->find($id) ?? $this->notFound('Student');
        view('students/show', [
            'title'    => $student['full_name'],
            'student'  => $student,
            'fees'     => (new Fee())->forStudent($id),
            'payments' => (new Payment())->forStudent($id),
        ]);
    }

    public function create(): void
    {
        $this->requireWrite();
        view('students/form', ['title' => 'Add student', 'student' => null]);
    }

    public function store(): void
    {
        $this->requireWrite();
        $model = new Student();
        $data  = $this->normalise($_POST);
        $v     = $this->validate($data, $model, 0);
        if ($v->fails()) {
            $this->backWithErrors('students/create', [], $v->errors(), $data);
        }
        $id = $model->create($data['reg_number'], $data['full_name'], $data['class_level']);
        flash('success', 'Student "' . $data['full_name'] . '" added.');
        redirect('students/show', ['id' => $id]);
    }

    public function edit(): void
    {
        $this->requireWrite();
        $student = (new Student())->find($this->idFrom($_GET)) ?? $this->notFound('Student');
        view('students/form', ['title' => 'Edit student', 'student' => $student]);
    }

    public function update(): void
    {
        $this->requireWrite();
        $model = new Student();
        $id    = $this->idFrom($_POST);
        $model->find($id) ?? $this->notFound('Student');
        $data = $this->normalise($_POST);
        $v    = $this->validate($data, $model, $id);
        if ($v->fails()) {
            $this->backWithErrors('students/edit', ['id' => $id], $v->errors(), $data);
        }
        $model->update($id, $data['reg_number'], $data['full_name'], $data['class_level']);
        flash('success', 'Student updated.');
        redirect('students/show', ['id' => $id]);
    }

    public function delete(): void
    {
        $this->requireWrite();
        $model   = new Student();
        $id      = $this->idFrom($_POST);
        $student = $model->find($id) ?? $this->notFound('Student');
        if ($model->feeCount($id) > 0) {
            flash('error', 'Cannot delete "' . $student['full_name'] . '": remove their fee records first.');
            redirect('students/show', ['id' => $id]);
        }
        $model->delete($id);
        flash('success', 'Student "' . $student['full_name'] . '" deleted.');
        redirect('students');
    }

    private function normalise(array $src): array
    {
        return [
            'id'          => $src['id'] ?? '',
            'reg_number'  => strtoupper(input($src, 'reg_number')),
            'full_name'   => preg_replace('/\s+/', ' ', input($src, 'full_name')),
            'class_level' => input($src, 'class_level'),
        ];
    }

    private function validate(array $data, Student $model, int $exceptId): Validator
    {
        $v = (new Validator($data))
            ->required('reg_number', 'Registration number')
            ->regex('reg_number', self::REG_PATTERN, 'Use 3-30 capital letters, digits, "-" or "/" (e.g. STU-2026-0011).')
            ->required('full_name', 'Full name')
            ->regex('full_name', self::NAME_PATTERN, 'Full name may contain letters, spaces, apostrophes, dots and hyphens (2-100 chars).')
            ->required('class_level', 'Class level')
            ->in('class_level', Student::CLASS_LEVELS, 'Class level');
        if ($data['reg_number'] !== '' && $model->regTaken($data['reg_number'], $exceptId)) {
            $v->addError('reg_number', 'This registration number already exists.');
        }
        return $v;
    }
}
