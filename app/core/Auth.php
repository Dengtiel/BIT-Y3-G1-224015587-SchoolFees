<?php
declare(strict_types=1);

/** Session-based authentication helpers. */
final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        if (empty($_SESSION['user'])) {
            return false;
        }
        $idle = (int) config('app.session_idle_seconds');
        if (time() - (int) ($_SESSION['last_activity'] ?? 0) > $idle) {
            self::logout();
            flash('error', 'Your session expired. Please log in again.');
            return false;
        }
        $_SESSION['last_activity'] = time();
        return true;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);       // prevent session fixation
        self::refresh($user);
        $_SESSION['last_activity'] = time();
        Csrf::rotate();
    }

    /** Store only non-sensitive fields in the session. */
    public static function refresh(array $user): void
    {
        $_SESSION['user'] = [
            'user_id'  => (int) $user['user_id'],
            'username' => $user['username'],
            'email'    => $user['email'],
            'role'     => $user['role'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();                  // fresh session so flash messages still work
        session_regenerate_id(true);
    }

    public static function hasRole(string ...$roles): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role'], $roles, true);
    }

    public static function canWrite(): bool
    {
        return self::hasRole('admin', 'bursar');
    }

    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }
}
