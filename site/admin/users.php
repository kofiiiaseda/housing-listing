<?php
require __DIR__ . '/init.php';
admin_only();
$pageTitle = 'Users';
$adminPage = 'users';
$roles = db()->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');

    if ($action === 'delete') {
        if ($id === (int) $admin['id']) {
            flash('error', 'You cannot delete your own account.');
        } else {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            log_activity((int) $admin['id'], 'user_delete', 'Deleted user #' . $id);
            flash('success', 'User deleted.');
        }
        redirect('admin/users.php');
    }

    if ($action === 'save') {
        $name = input('full_name');
        $email = strtolower(input('email'));
        $phone = input('phone');
        $roleId = (int) input('role_id');
        $status = input('status') === 'suspended' ? 'suspended' : 'active';
        $password = $_POST['password'] ?? '';

        if (mb_strlen($name) < 3) {
            $errors['full_name'] = 'Name must be at least 3 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email.';
        } else {
            $dup = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
            $dup->execute([$email, $id]);
            if ((int) $dup->fetchColumn() > 0) {
                $errors['email'] = 'This email is already used.';
            }
        }
        if (!in_array($roleId, array_map('intval', array_column($roles, 'id')), true)) {
            $errors['role_id'] = 'Choose a valid role.';
        }
        if ($id === 0 || $password !== '') {
            if ($msg = validate_password((string) $password)) {
                $errors['password'] = $msg;
            }
        }
        if ($id === (int) $admin['id'] && ($roleId !== 1 || $status !== 'active')) {
            $errors['role_id'] = 'You cannot remove your own admin access.';
        }
        if (!$errors) {
            if ($id > 0) {
                db()->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, role_id = ?, status = ? WHERE id = ?')
                    ->execute([$name, $email, $phone ?: null, $roleId, $status, $id]);
                if ($password !== '') {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                log_activity((int) $admin['id'], 'user_update', 'Updated user #' . $id);
                flash('success', 'User updated.');
            } else {
                db()->prepare('INSERT INTO users (full_name, email, phone, role_id, status, password_hash) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$name, $email, $phone ?: null, $roleId, $status, password_hash($password, PASSWORD_DEFAULT)]);
                log_activity((int) $admin['id'], 'user_create', 'Created user ' . $email);
                flash('success', 'User created.');
            }
            redirect('admin/users.php');
        }
    }
}

$editing = null;
$showForm = query_param('action') === 'new' || isset($_GET['edit']) || $errors;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$search = query_param('q');
$roleFilter = query_param('role');
$where = ['1 = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if ($roleFilter !== '') {
    $where[] = 'r.name = ?';
    $params[] = $roleFilter;
}
$whereSql = implode(' AND ', $where);
$count = db()->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), 10, (int) query_param('page', '1'));
$stmt = db()->prepare(
    "SELECT u.id, u.full_name, u.email, u.phone, u.status, u.created_at, u.last_login, r.name AS role,
            (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS bookings
     FROM users u JOIN roles r ON r.id = u.role_id WHERE $whereSql
     ORDER BY u.id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$users = $stmt->fetchAll();
$v = fn(string $k, string $d = '') => old($k, (string) ($editing[$k] ?? $d));
require __DIR__ . '/layout-top.php';
?>
<?php if ($showForm): ?>
<section class="panel">
    <h2><?= $editing ? 'Edit user' : 'Add a user' ?></h2>
    <form method="post" class="admin-form" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="form-row">
            <label class="field"><span>Full name</span><input type="text" name="full_name" required minlength="3" value="<?= $v('full_name') ?>"><?php if (isset($errors['full_name'])): ?><small class="error"><?= e($errors['full_name']) ?></small><?php endif; ?></label>
            <label class="field"><span>Email</span><input type="email" name="email" required value="<?= $v('email') ?>"><?php if (isset($errors['email'])): ?><small class="error"><?= e($errors['email']) ?></small><?php endif; ?></label>
        </div>
        <div class="form-row three">
            <label class="field"><span>Phone</span><input type="tel" name="phone" value="<?= $v('phone') ?>"></label>
            <label class="field"><span>Role</span><select name="role_id">
                <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"<?= (string) ($_POST['role_id'] ?? $editing['role_id'] ?? 3) === (string) $r['id'] ? ' selected' : '' ?>><?= e(ucfirst($r['name'])) ?></option><?php endforeach; ?>
            </select><?php if (isset($errors['role_id'])): ?><small class="error"><?= e($errors['role_id']) ?></small><?php endif; ?></label>
            <label class="field"><span>Status</span><select name="status">
                <?php foreach (['active', 'suspended'] as $s): ?><option value="<?= $s ?>"<?= ($_POST['status'] ?? $editing['status'] ?? 'active') === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select></label>
        </div>
        <label class="field"><span><?= $editing ? 'New password (leave blank to keep the current one)' : 'Password' ?></span>
            <span class="password-wrap"><input type="password" name="password" <?= $editing ? '' : 'required' ?> autocomplete="new-password"><button type="button" class="toggle-password" aria-label="Show password">Show</button></span>
            <?php if (isset($errors['password'])): ?><small class="error"><?= e($errors['password']) ?></small><?php endif; ?></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save user</button><a class="btn btn-ghost" href="<?= url('admin/users.php') ?>">Cancel</a></div>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <form method="get" class="admin-search">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, email or phone" aria-label="Search users">
            <select name="role" aria-label="Filter by role"><option value="">All roles</option><?php foreach ($roles as $r): ?><option value="<?= e($r['name']) ?>"<?= $roleFilter === $r['name'] ? ' selected' : '' ?>><?= e(ucfirst($r['name'])) ?></option><?php endforeach; ?></select>
            <button class="btn btn-primary btn-sm" type="submit">Search</button>
        </form>
        <a class="btn btn-gold btn-sm" href="?action=new">+ Add user</a>
    </div>
    <p class="result-count"><?= $pager['total'] ?> users</p>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Bookings</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e(ucfirst($u['role'])) ?></td>
                    <td><?= status_badge($u['status']) ?></td>
                    <td><?= (int) $u['bookings'] ?></td>
                    <td><?= nice_date($u['created_at']) ?></td>
                    <td class="actions"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $u['id'] ?>">Edit</a><?php if ((int) $u['id'] !== (int) $admin['id']): ?><?= admin_delete_form((string) $u['id'], 'Delete', 'Delete ' . $u['full_name'] . '? Their bookings will also be removed.') ?><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($pager) ?>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
