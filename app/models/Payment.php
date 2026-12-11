<?php
declare(strict_types=1);

final class Payment extends Model
{
    public const METHODS = ['Cash', 'Mobile Money', 'Bank Transfer', 'Card'];

    private const SELECT = 'SELECT p.*, f.term, f.student_id, f.amount_due, f.amount_paid, f.balance,
                                   s.full_name, s.reg_number, s.class_level
                            FROM payments p
                            JOIN fees f     ON f.fee_id = p.fee_id
                            JOIN students s ON s.student_id = f.student_id';

    public function all(array $filters = []): array
    {
        $where  = [];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $where[]  = '(s.full_name LIKE ? OR s.reg_number LIKE ? OR p.receipt_no LIKE ?)';
            $like     = '%' . addcslashes($filters['q'], '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        if (($filters['method'] ?? '') !== '') {
            $where[]  = 'p.method = ?';
            $params[] = $filters['method'];
        }
        if (($filters['from'] ?? '') !== '') {
            $where[]  = 'p.payment_date >= ?';
            $params[] = $filters['from'];
        }
        if (($filters['to'] ?? '') !== '') {
            $where[]  = 'p.payment_date <= ?';
            $params[] = $filters['to'];
        }
        $sql = self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY p.payment_date DESC, p.payment_id DESC';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE p.payment_id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function forStudent(int $studentId): array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE f.student_id = ? ORDER BY p.payment_date DESC');
        $st->execute([$studentId]);
        return $st->fetchAll();
    }

    public function recent(int $limit = 5): array
    {
        $limit = max(1, min($limit, 50));
        return $this->db->query(self::SELECT . " ORDER BY p.payment_date DESC, p.payment_id DESC LIMIT {$limit}")->fetchAll();
    }

    public function sumThisMonth(): float
    {
        return (float) $this->db->query("SELECT COALESCE(SUM(amount), 0) FROM payments
                                         WHERE payment_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();
    }

    /**
     * Record a payment atomically: lock fee row, check balance, insert, recalc amount_paid.
     * @return array{0:int,1:string} [payment_id, receipt_no]
     * @throws DomainException when the amount exceeds the outstanding balance
     */
    public function create(int $feeId, string $amount, string $date, string $method): array
    {
        $fees = new Fee();
        $this->db->beginTransaction();
        try {
            $fee = $fees->lockForUpdate($feeId);
            if ($fee === null) {
                throw new DomainException('The selected fee record does not exist.');
            }
            if (to_cents($amount) > to_cents($fee['balance'])) {
                throw new DomainException('Amount exceeds the outstanding balance of ' . money($fee['balance']) . '.');
            }
            $receipt = $this->newReceiptNo($date);
            $st = $this->db->prepare('INSERT INTO payments (fee_id, amount, payment_date, method, receipt_no) VALUES (?, ?, ?, ?, ?)');
            $st->execute([$feeId, $amount, $date, $method, $receipt]);
            $id = (int) $this->db->lastInsertId();
            $fees->recalcPaid($feeId);
            $this->db->commit();
            return [$id, $receipt];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, string $amount, string $date, string $method): void
    {
        $fees = new Fee();
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM payments WHERE payment_id = ? FOR UPDATE');
            $st->execute([$id]);
            $payment = $st->fetch();
            if (!$payment) {
                throw new DomainException('Payment not found.');
            }
            $fee = $fees->lockForUpdate((int) $payment['fee_id']);
            $available = to_cents($fee['balance']) + to_cents($payment['amount']);
            if (to_cents($amount) > $available) {
                throw new DomainException('Amount exceeds the outstanding balance of ' . money($available / 100) . '.');
            }
            $st = $this->db->prepare('UPDATE payments SET amount = ?, payment_date = ?, method = ? WHERE payment_id = ?');
            $st->execute([$amount, $date, $method, $id]);
            $fees->recalcPaid((int) $payment['fee_id']);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $fees = new Fee();
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT fee_id FROM payments WHERE payment_id = ? FOR UPDATE');
            $st->execute([$id]);
            $feeId = $st->fetchColumn();
            if ($feeId === false) {
                throw new DomainException('Payment not found.');
            }
            $fees->lockForUpdate((int) $feeId);
            $this->db->prepare('DELETE FROM payments WHERE payment_id = ?')->execute([$id]);
            $fees->recalcPaid((int) $feeId);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Receipt number like RCT-20261118-9F3A1C (random suffix, checked for uniqueness). */
    private function newReceiptNo(string $date): string
    {
        $st = $this->db->prepare('SELECT 1 FROM payments WHERE receipt_no = ?');
        do {
            $no = 'RCT-' . str_replace('-', '', $date) . '-' . strtoupper(bin2hex(random_bytes(3)));
            $st->execute([$no]);
        } while ($st->fetchColumn());
        return $no;
    }
}
