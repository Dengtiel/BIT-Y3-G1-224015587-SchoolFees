<?php
declare(strict_types=1);

/** Base controller: access control + validation round-trip helpers. */
abstract class Controller
{
    /** Ensure a logged-in user; re-reads the user row so role changes / deletions apply immediately. */
    protected function requireLogin(): array
    {
        if (!Auth::check()) {
            if (empty($_SESSION['flash'])) {
                flash('error', 'Please log in to continue.');
            }
            redirect('login');
        }
        $fresh = (new User())->find((int) Auth::user()['user_id']);
        if ($fresh === null) {
            Auth::logout();
            flash('error', 'Your account no longer exists.');
            redirect('login');
        }
        Auth::refresh($fresh);
        return $fresh;
    }

    protected function requireRole(string ...$roles): array
    {
        $user = $this->requireLogin();
        if (!in_array($user['role'], $roles, true)) {
            http_response_code(403);
            view('errors/403', ['title' => 'Access denied']);
            exit;
        }
        return $user;
    }

    /** Admin or bursar may create / update / delete finance records. */
    protected function requireWrite(): array
    {
        return $this->requireRole('admin', 'bursar');
    }

    /** Store errors + old input in the session and go back to the form (PRG pattern). */
    protected function backWithErrors(string $route, array $params, array $errors, array $input): never
    {
        unset($input['csrf_token'], $input['password'], $input['password_confirm']);
        $_SESSION['_errors'] = $errors;
        $_SESSION['_old']    = $input;
        flash('error', 'Please correct the highlighted fields.');
        redirect($route, $params);
    }

    protected function idFrom(array $source, string $key = 'id'): int
    {
        $id = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? 0 : (int) $id;
    }

    protected function notFound(string $what = 'Record'): never
    {
        http_response_code(404);
        view('errors/404', ['title' => 'Not found', 'what' => $what]);
        exit;
    }
}
