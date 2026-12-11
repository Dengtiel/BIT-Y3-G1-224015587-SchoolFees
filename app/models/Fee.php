<?php
declare(strict_types=1);

final class Fee extends Model
{
    public const TERM_PATTERN = '/^\d{4} Term [1-3]$/';

    /** Term choices for forms: previous, current and next year, terms 1-3. */
    public static function termOptions(): array
    {
        $y = (int) date('Y');
        $out = [];
        foreach ([$y - 1, $y, $y + 1] as $year) {
            foreach ([1, 2, 3] as $t) {
                $out[] = "{$year} Term {$t}";
            }
        }
        return $out;
    }

    public function all(array $filters = []): array
    {
        $where  = [];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $where[]  = '(s.full_name LIKE ? OR s.reg_number LIKE ?)';
            $like     = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if (($filters['term'] ?? '') !== '') {
            $where[]  = 'f.term = ?';
            $params[] = $filters['term'];
        }
        switch ($filters['status'] ?? '') {
            case 'paid':    $where[] = 'f.balance = 0'; break;
            case 'partial': $where[] = 'f.amount_paid > 0 AND f.balance > 0'; break;
            case 'unpaid':  $where[] = 'f.amount_paid = 0'; break;
        }
        $sql = 'SELECT f.*, s.full_name, s.reg_number, s.class_level
                FROM fees f
                JOIN students s ON s.student_id = f.student_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY f.term DESC, s.full_name';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT f.*, s.full_name, s.reg_number, s.class_level
                                  FROM fees f JOIN students s ON s.student_id = f.student_id
                                  WHERE f.fee_id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function forStudent(int $studentId, bool $outstandingOnly = false): array
    {
        $sql = 'SELECT * FROM fees WHERE student_id = ?' . ($outstandingOnly ? ' AND balance > 0' : '') . ' ORDER BY term';
        $st  = $this->db->prepare($sql);
        $st->execute([$studentId]);
        return $st->fetchAll();
    }

    /** Fees with a balance > 0 (used to populate the payment form). */
    public function outstanding(): array
    {
        return $this->db->query('SELECT f.fee_id, f.term, f.balance, s.student_id, s.full_name, s.reg_number
                                 FROM fees f JOIN students s ON s.student_id = f.student_id
                                 WHERE f.balance > 0
                                 ORDER BY s.full_name, f.term')->fetchAll();
    }

    public function create(int $studentId, string $term, string $amountDue): int
    {
        $st = $this->db->prepare('INSERT INTO fees (student_id, term, amount_due) VALUES (?, ?, ?)');
        $st->execute([$studentId, $term, $amountDue]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $term, string $amountDue): void
    {
        $st = $this->db->prepare('UPDATE fees SET term = ?, amount_due = ? WHERE fee_id = ?');
        $st->execute([$term, $amountDue, $id]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM fees WHERE fee_id = ?');
        $st->execute([$id]);
    }

    public function termTaken(int $studentId, string $term, int $exceptId = 0): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM fees WHERE student_id = ? AND term = ? AND fee_id <> ?');
        $st->execute([$studentId, $term, $exceptId]);
        return (bool) $st->fetchColumn();
    }

    public function paymentCount(int $id): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM payments WHERE fee_id = ?');
        $st->execute([$id]);
        return (int) $st->fetchColumn();
    }

    public function terms(): array
    {
        return $this->db->query('SELECT DISTINCT term FROM fees ORDER BY term DESC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function totals(): array
    {
        $row = $this->db->query('SELECT COUNT(*) AS fee_count,
                                        COALESCE(SUM(amount_due), 0)  AS total_due,
                                        COALESCE(SUM(amount_paid), 0) AS total_paid,
                                        COALESCE(SUM(balance), 0)     AS total_balance,
                                        COALESCE(SUM(balance = 0), 0) AS cleared
                                 FROM fees')->fetch();
        return $row ?: [];
    }

    /** Lock a fee row inside a transaction (prevents two cashiers over-paying the same fee). */
    public function lockForUpdate(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM fees WHERE fee_id = ? FOR UPDATE');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Re-derive amount_paid from the payments table. */
    public function recalcPaid(int $id): void
    {
        $st = $this->db->prepare('UPDATE fees
                                  SET amount_paid = (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE fee_id = ?)
                                  WHERE fee_id = ?');
        $st->execute([$id, $id]);
    }
}
