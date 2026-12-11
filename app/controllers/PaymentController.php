<?php
declare(strict_types=1);

final class PaymentController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $filters = [
            'q'      => mb_substr(input($_GET, 'q'), 0, 100),
            'method' => in_array(input($_GET, 'method'), Payment::METHODS, true) ? input($_GET, 'method') : '',
            'from'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', input($_GET, 'from')) ? input($_GET, 'from') : '',
            'to'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', input($_GET, 'to')) ? input($_GET, 'to') : '',
        ];
        $payments = (new Payment())->all($filters);
        view('payments/index', [
            'title'    => 'Payments',
            'payments' => $payments,
            'filters'  => $filters,
            'sum'      => array_sum(array_map(static fn($p) => (float) $p['amount'], $payments)),
        ]);
    }

    public function create(): void
    {
        $this->requireWrite();
        view('payments/create', [
            'title'       => 'Record payment',
            'outstanding' => (new Fee())->outstanding(),
            'presetFee'   => $this->idFrom($_GET, 'fee_id'),
        ]);
    }

    public function store(): void
    {
        $this->requireWrite();
        $data = $this->normalise($_POST);
        $v    = $this->validator($data)
            ->required('fee_id', 'Fee record')
            ->regex('fee_id', '/^[1-9]\d*$/', 'Select a valid fee record.');
        if ($v->fails()) {
            $this->backWithErrors('payments/create', [], $v->errors(), $data);
        }
        try {
            [$id, $receipt] = (new Payment())->create((int) $data['fee_id'], $data['amount'], $data['payment_date'], $data['method']);
        } catch (DomainException $e) {
            $this->backWithErrors('payments/create', [], ['amount' => $e->getMessage()], $data);
        }
        flash('success', "Payment recorded. Receipt {$receipt} generated.");
        redirect('payments/receipt', ['id' => $id]);
    }

    public function edit(): void
    {
        $this->requireWrite();
        $payment = (new Payment())->find($this->idFrom($_GET)) ?? $this->notFound('Payment');
        view('payments/edit', ['title' => 'Edit payment', 'payment' => $payment]);
    }

    public function update(): void
    {
        $this->requireWrite();
        $model = new Payment();
        $id    = $this->idFrom($_POST);
        $model->find($id) ?? $this->notFound('Payment');
        $data = $this->normalise($_POST);
        $v    = $this->validator($data);
        if ($v->fails()) {
            $this->backWithErrors('payments/edit', ['id' => $id], $v->errors(), $data);
        }
        try {
            $model->update($id, $data['amount'], $data['payment_date'], $data['method']);
        } catch (DomainException $e) {
            $this->backWithErrors('payments/edit', ['id' => $id], ['amount' => $e->getMessage()], $data);
        }
        flash('success', 'Payment updated and fee balance recalculated.');
        redirect('payments/receipt', ['id' => $id]);
    }

    public function delete(): void
    {
        $this->requireWrite();
        $model   = new Payment();
        $id      = $this->idFrom($_POST);
        $payment = $model->find($id) ?? $this->notFound('Payment');
        $model->delete($id);
        flash('success', 'Payment ' . $payment['receipt_no'] . ' deleted and balance restored.');
        redirect('payments');
    }

    public function receipt(): void
    {
        $this->requireLogin();
        $payment = (new Payment())->find($this->idFrom($_GET)) ?? $this->notFound('Payment');
        view('payments/receipt', ['title' => 'Receipt ' . $payment['receipt_no'], 'payment' => $payment]);
    }

    private function normalise(array $src): array
    {
        return [
            'id'           => $src['id'] ?? '',
            'fee_id'       => input($src, 'fee_id'),
            'amount'       => str_replace(',', '', input($src, 'amount')),
            'payment_date' => input($src, 'payment_date'),
            'method'       => input($src, 'method'),
        ];
    }

    private function validator(array $data): Validator
    {
        return (new Validator($data))
            ->required('amount', 'Amount')
            ->money('amount', 'Amount')
            ->required('payment_date', 'Payment date')
            ->date('payment_date', 'Payment date')
            ->required('method', 'Payment method')
            ->in('method', Payment::METHODS, 'Payment method');
    }
}
