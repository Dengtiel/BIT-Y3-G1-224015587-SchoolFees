<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    public const USERNAME_PATTERN = '/^[A-Za-z0-9_]{3,30}$/';
    public const PASSWORD_PATTERN = '/^(?=.*[A-Za-z])(?=.*\d).{8,72}$/';

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        view('auth/login', ['title' => 'Log in'], 'auth');
    }

    public function login(): void
    {
        $max     = (int) config('app.max_login_attempts');
        $lockout = (int) config('app.lockout_seconds');
        $locked  = (int) ($_SESSION['login_locked_until'] ?? 0);
        if ($locked > time()) {
            flash('error', 'Too many failed attempts. Try again in ' . ceil(($locked - time()) / 60) . ' minute(s).');
            redirect('login');
        }

        $v = (new Validator($_POST))
            ->required('login', 'Username or email')
            ->maxLen('login', 120, 'Username or email')
            ->required('password', 'Password');
        if ($v->fails()) {
            $this->backWithErrors('login', [], $v->errors(), $_POST);
        }

        $login = input($_POST, 'login');
        $pass  = (string) ($_POST['password'] ?? '');
        $users = new User();
        $user  = $users->findForLogin($login);

        if ($user === null || !password_verify($pass, $user['password_hash'])) {
            $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= $max) {
                $_SESSION['login_locked_until'] = time() + $lockout;
                $_SESSION['login_attempts'] = 0;
            }
            $_SESSION['_old'] = ['login' => $login];
            flash('error', 'Invalid username/email or password.');   // generic: no user enumeration
            redirect('login');
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $users->rehash((int) $user['user_id'], $pass);
        }
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        Auth::login($user);
        flash('success', 'Welcome back, ' . $user['username'] . '!');
        redirect('dashboard');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        view('auth/register', ['title' => 'Create account'], 'auth');
    }

    public function register(): void
    {
        $users = new User();
        $v = self::validateAccount($_POST, $users, 0, true);
        if ($v->fails()) {
            $this->backWithErrors('register', [], $v->errors(), $_POST);
        }
        // Self-registered accounts are read-only until an admin promotes them.
        $users->create(input($_POST, 'username'), strtolower(input($_POST, 'email')), (string) $_POST['password'], 'viewer');
        flash('success', 'Account created. You can now log in (read-only access until an admin upgrades your role).');
        redirect('login');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been logged out.');
        redirect('login');
    }

    /** Shared validation for registration and admin user management. */
    public static function validateAccount(array $data, User $users, int $exceptId, bool $passwordRequired): Validator
    {
        $v = (new Validator($data))
            ->required('username', 'Username')
            ->regex('username', self::USERNAME_PATTERN, 'Username must be 3-30 letters, digits or underscores.')
            ->required('email', 'Email')
            ->email('email', 'Email')
            ->maxLen('email', 120, 'Email');

        $password = (string) ($data['password'] ?? '');
        if ($passwordRequired || $password !== '') {
            $v->required('password', 'Password')
              ->regex('password', self::PASSWORD_PATTERN, 'Password must be 8-72 characters and contain a letter and a number.')
              ->required('password_confirm', 'Password confirmation')
              ->matches('password_confirm', 'password', 'Passwords do not match.');
        }

        $username = input($data, 'username');
        $email    = strtolower(input($data, 'email'));
        if ($username !== '' && $users->usernameTaken($username, $exceptId)) {
            $v->addError('username', 'That username is already taken.');
        }
        if ($email !== '' && $users->emailTaken($email, $exceptId)) {
            $v->addError('email', 'That email is already registered.');
        }
        return $v;
    }
}
