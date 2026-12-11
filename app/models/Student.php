<?php
declare(strict_types=1);

final class Student extends Model
{
    public const CLASS_LEVELS = ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'S1', 'S2', 'S3', 'S4', 'S5', 'S6'];

    /** List / search students together with their fee totals. */
    public function search(string $q = '', string $class = '', int $limit = 200): array
    {
        $where  = [];
        $params = [];
        if ($q !== '') {
            $where[]  = '(s.full_name LIKE ? OR s.reg_number LIKE ?)';
            $like     = '%' . addcslashes($q, '%_\\') . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($class !== '') {
            $where[]  = 's.class_level = ?';
            $params[] = $class;
        }
        $sql = 'SELECT s.student_id, s.reg_number, s.full_name, s.class_level,
                       COALESCE(SUM(f.amount_due), 0)  AS total_due,
                       COALESCE(SUM(f.amount_paid), 0) AS total_paid,
                       COALESCE(SUM(f.balance), 0)     AS total_balance
                FROM students s
                LEFT JOIN fees f ON f.student_id = s.student_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' GROUP BY s.student_id, s.reg_number, s.full_name, s.class_level
                ORDER BY s.full_name
                LIMIT ' . max(1, min($limit, 500));
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM students WHERE student_id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function create(string $reg, string $name, string $class): int
    {
        $st = $this->db->prepare('INSERT INTO students (reg_number, full_name, class_level) VALUES (?, ?, ?)');
        $st->execute([$reg, $name, $class]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $reg, string $name, string $class): void
    {
        $st = $this->db->prepare('UPDATE students SET reg_number = ?, full_name = ?, class_level = ? WHERE student_id = ?');
        $st->execute([$reg, $name, $class, $id]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM students WHERE student_id = ?');
        $st->execute([$id]);
    }

    public function regTaken(string $reg, int $exceptId = 0): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM students WHERE reg_number = ? AND student_id <> ?');
        $st->execute([$reg, $exceptId]);
        return (bool) $st->fetchColumn();
    }

    public function feeCount(int $id): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM fees WHERE student_id = ?');
        $st->execute([$id]);
        return (int) $st->fetchColumn();
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM students')->fetchColumn();
    }

    /** All students for dropdowns. */
    public function options(): array
    {
        return $this->db->query('SELECT student_id, reg_number, full_name FROM students ORDER BY full_name')->fetchAll();
    }
}
