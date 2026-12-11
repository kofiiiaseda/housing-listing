<?php
require __DIR__ . '/init.php';
$pageTitle = 'Testimonials';
$adminPage = 'testimonials';
$services = db()->query('SELECT id, title FROM services ORDER BY title')->fetchAll();
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'delete') {
        db()->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
        flash('success', 'Testimonial deleted.');
        redirect('admin/testimonials.php');
    }
    if ($action === 'toggle') {
        db()->prepare('UPDATE testimonials SET is_approved = 1 - is_approved WHERE id = ?')->execute([$id]);
        flash('success', 'Testimonial visibility changed.');
        redirect('admin/testimonials.php');
    }
    if ($action === 'save') {
        $name = input('client_name');
        $title = input('client_title');
        $content = input('content');
        $rating = (int) input('rating');
        $serviceId = (int) input('service_id') ?: null;
        $approved = isset($_POST['is_approved']) ? 1 : 0;
        if (mb_strlen($name) < 2) {
            $errors['client_name'] = 'Enter the client name.';
        }
        if (mb_strlen($content) < 20 || mb_strlen($content) > 600) {
            $errors['content'] = 'The testimonial must be 20 to 600 characters.';
        }
        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'Rating must be from 1 to 5.';
        }
        if (!$errors) {
            if ($id > 0) {
                db()->prepare('UPDATE testimonials SET client_name = ?, client_title = ?, content = ?, rating = ?, service_id = ?, is_approved = ? WHERE id = ?')
                    ->execute([$name, $title ?: null, $content, $rating, $serviceId, $approved, $id]);
                flash('success', 'Testimonial updated.');
            } else {
                db()->prepare('INSERT INTO testimonials (client_name, client_title, content, rating, service_id, is_approved) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$name, $title ?: null, $content, $rating, $serviceId, $approved]);
                flash('success', 'Testimonial added.');
            }
            redirect('admin/testimonials.php');
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM testimonials WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$showForm = query_param('action') === 'new' || $editing || $errors;
$search = query_param('q');
$params = [];
$where = '1 = 1';
if ($search !== '') {
    $where = '(t.client_name LIKE ? OR t.content LIKE ?)';
    $params = ["%$search%", "%$search%"];
}
$stmt = db()->prepare("SELECT t.*, s.title AS service FROM testimonials t LEFT JOIN services s ON s.id = t.service_id WHERE $where ORDER BY t.is_approved ASC, t.created_at DESC");
$stmt->execute($params);
$items = $stmt->fetchAll();
$v = fn(string $k, string $d = '') => old($k, (string) ($editing[$k] ?? $d));
require __DIR__ . '/layout-top.php';
?>
<?php if ($showForm): ?>
<section class="panel">
    <h2><?= $editing ? 'Edit testimonial' : 'Add a testimonial' ?></h2>
    <form method="post" class="admin-form" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="form-row three">
            <label class="field"><span>Client name</span><input type="text" name="client_name" required minlength="2" maxlength="100" value="<?= $v('client_name') ?>"><?php if (isset($errors['client_name'])): ?><small class="error"><?= e($errors['client_name']) ?></small><?php endif; ?></label>
            <label class="field"><span>Client title</span><input type="text" name="client_title" maxlength="100" value="<?= $v('client_title') ?>"></label>
            <label class="field"><span>Rating</span><select name="rating"><?php for ($r = 5; $r >= 1; $r--): ?><option value="<?= $r ?>"<?= (int) ($_POST['rating'] ?? $editing['rating'] ?? 5) === $r ? ' selected' : '' ?>><?= $r ?> stars</option><?php endfor; ?></select></label>
        </div>
        <label class="field"><span>Service</span><select name="service_id"><option value="">Not linked to a service</option><?php foreach ($services as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (string) ($_POST['service_id'] ?? $editing['service_id'] ?? '') === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>Testimonial</span><textarea name="content" rows="4" required minlength="20" maxlength="600" data-counter><?= $v('content') ?></textarea><?php if (isset($errors['content'])): ?><small class="error"><?= e($errors['content']) ?></small><?php endif; ?></label>
        <label class="check"><input type="checkbox" name="is_approved" value="1"<?= !empty($_POST['is_approved']) || !empty($editing['is_approved']) ? ' checked' : '' ?>> <span>Show on the website</span></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save testimonial</button><a class="btn btn-ghost" href="<?= url('admin/testimonials.php') ?>">Cancel</a></div>
    </form>
</section>
<?php endif; ?>
<section class="panel">
    <div class="panel-head">
        <form method="get" class="admin-search"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search testimonials" aria-label="Search testimonials"><button class="btn btn-primary btn-sm" type="submit">Search</button></form>
        <a class="btn btn-gold btn-sm" href="?action=new">+ Add testimonial</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Client</th><th>Testimonial</th><th>Service</th><th>Rating</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $t): ?>
                <tr>
                    <td><?= e($t['client_name']) ?><br><small class="meta"><?= e($t['client_title'] ?? '') ?></small></td>
                    <td class="wrap-cell"><?= e($t['content']) ?></td>
                    <td><?= e($t['service'] ?? '—') ?></td>
                    <td class="stars"><?= str_repeat('★', (int) $t['rating']) ?></td>
                    <td><?= $t['is_approved'] ? status_badge('approved') : status_badge('pending') ?></td>
                    <td class="actions">
                        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button class="btn btn-primary btn-sm" type="submit"><?= $t['is_approved'] ? 'Hide' : 'Approve' ?></button></form>
                        <a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $t['id'] ?>">Edit</a>
                        <?= admin_delete_form((string) $t['id'], 'Delete', 'Delete this testimonial from ' . $t['client_name'] . '?') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
