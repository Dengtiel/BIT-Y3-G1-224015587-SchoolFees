<?php
declare(strict_types=1);

/** User management — admin only. */
final class UserController extends Controller
{
    public function index(): void
    {
        $me = $this->requireRole('admin');
        view('users/index', ['title' => 'Users', 'users' => (new User())->all(), 'me' => $me]);
    }

    public function create(): void
    {
        $this->requireRole('admin');
        view('users/form', ['title' => 'Add user', 'user' => null]);
    }

    public function store(): void
    {
        $this->requireRole('admin');
        $users = new User();
        $v     = AuthController::validateAccount($_POST, $users, 0, true)
            ->required('role', 'Role')
            ->in('role', User::ROLES, 'Role');
        if ($v->fails()) {
            $this->backWithErrors('users/create', [], $v->errors(), $_POST);
        }
        $users->create(input($_POST, 'username'), strtolower(input($_POST, 'email')), (string) $_POST['password'], input($_POST, 'role'));
        flash('success', 'User created.');
        redirect('users');
    }

    public function edit(): void
    {
        $this->requireRole('admin');
        $user = (new User())->find($this->idFrom($_GET)) ?? $this->notFound('User');
        view('users/form', ['title' => 'Edit user', 'user' => $user]);
    }

    public function update(): void
    {
        $me    = $this->requireRole('admin');
        $users = new User();
        $id    = $this->idFrom($_POST);
        $user  = $users->find($id) ?? $this->notFound('User');
        $v     = AuthController::validateAccount($_POST, $users, $id, false)
            ->required('role', 'Role')
            ->in('role', User::ROLES, 'Role');
        $role = input($_POST, 'role');
        if ($user['role'] === 'admin' && $role !== 'admin' && $users->countAdmins() <= 1) {
            $v->addError('role', 'You cannot demote the last remaining admin.');
        }
        if ($v->fails()) {
            $this->backWithErrors('users/edit', ['id' => $id], $v->errors(), $_POST);
        }
        $users->update($id, input($_POST, 'username'), strtolower(input($_POST, 'email')), $role, (string) ($_POST['password'] ?? ''));
        flash('success', 'User updated.' . ($id === (int) $me['user_id'] ? ' (your own account)' : ''));
        redirect('users');
    }

    public function delete(): void
    {
        $me    = $this->requireRole('admin');
        $users = new User();
        $id    = $this->idFrom($_POST);
        $user  = $users->find($id) ?? $this->notFound('User');
        if ($id === (int) $me['user_id']) {
            flash('error', 'You cannot delete your own account while logged in.');
            redirect('users');
        }
        if ($user['role'] === 'admin' && $users->countAdmins() <= 1) {
            flash('error', 'You cannot delete the last remaining admin.');
            redirect('users');
        }
        $users->delete($id);
        flash('success', 'User "' . $user['username'] . '" deleted.');
        redirect('users');
    }
}
