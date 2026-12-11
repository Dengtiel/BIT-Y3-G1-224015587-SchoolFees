<div class="page-head">
    <div>
        <h1>Users</h1>
        <p class="muted">Manage accounts and roles. Self-registered users start as <em>viewer</em> (read-only).</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('users/create')) ?>">+ Add user</a>
</div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td data-label="Username"><?= e($u['username']) ?><?= (int) $u['user_id'] === (int) $me['user_id'] ? ' <small class="muted">(you)</small>' : '' ?></td>
                    <td data-label="Email"><?= e($u['email']) ?></td>
                    <td data-label="Role"><span class="badge badge-<?= e($u['role']) ?>"><?= e($u['role']) ?></span></td>
                    <td data-label="Created"><?= e($u['created_at']) ?></td>
                    <td data-label="Actions" class="actions-cell">
                        <a class="btn btn-sm btn-ghost" href="<?= e(url('users/edit', ['id' => $u['user_id']])) ?>">Edit</a>
                        <?php if ((int) $u['user_id'] !== (int) $me['user_id']): ?>
                            <form method="post" action="<?= e(url('users/delete')) ?>" class="inline" data-confirm="Delete user <?= e($u['username']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($u['user_id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
