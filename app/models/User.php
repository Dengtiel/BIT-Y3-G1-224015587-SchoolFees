<?php
declare(strict_types=1);

final class User extends Model
{
    public const ROLES = ['admin', 'bursar', 'viewer'];

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT user_id, username, email, role, created_at FROM users WHERE user_id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Includes password_hash — only used by the login process. */
    public function findForLogin(string $login): ?array
    {
        $st = $this->db->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $st->execute([$login, $login]);
        return $st->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->db->query('SELECT user_id, username, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
    }

    public function create(string $username, string $email, string $password, string $role = 'viewer'): int
    {
        $st = $this->db->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $st->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $username, string $email, string $role, ?string $newPassword): void
    {
        if ($newPassword !== null && $newPassword !== '') {
            $st = $this->db->prepare('UPDATE users SET username = ?, email = ?, role = ?, password_hash = ? WHERE user_id = ?');
            $st->execute([$username, $email, $role, password_hash($newPassword, PASSWORD_DEFAULT), $id]);
        } else {
            $st = $this->db->prepare('UPDATE users SET username = ?, email = ?, role = ? WHERE user_id = ?');
            $st->execute([$username, $email, $role, $id]);
        }
    }

    public function rehash(int $id, string $password): void
    {
        $st = $this->db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
        $st->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM users WHERE user_id = ?');
        $st->execute([$id]);
    }

    public function usernameTaken(string $username, int $exceptId = 0): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM users WHERE username = ? AND user_id <> ?');
        $st->execute([$username, $exceptId]);
        return (bool) $st->fetchColumn();
    }

    public function emailTaken(string $email, int $exceptId = 0): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?');
        $st->execute([$email, $exceptId]);
        return (bool) $st->fetchColumn();
    }

    public function countAdmins(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }
}
