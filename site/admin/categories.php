<?php
require __DIR__ . '/init.php';
admin_only();
$pageTitle = 'Categories';
$adminPage = 'categories';
$types = ['service' => 'Services', 'media' => 'Media', 'post' => 'News'];
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');

    if ($action === 'delete') {
        try {
            db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            flash('success', 'Category deleted.');
        } catch (PDOException $e) {
            flash('error', 'This category is still used by services, media or news, so it cannot be deleted. Move those items first.');
        }
        redirect('admin/categories.php');
    }

    if ($action === 'save') {
        $name = input('name');
        $type = input('type');
        $description = input('description');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Name must be 2 to 80 characters.';
        }
        if (!array_key_exists($type, $types)) {
            $errors['type'] = 'Choose a type.';
        }
        $slug = slugify($name);
        $dup = db()->prepare('SELECT COUNT(*) FROM categories WHERE slug = ? AND type = ? AND id <> ?');
        $dup->execute([$slug, $type, $id]);
        if ((int) $dup->fetchColumn() > 0) {
            $errors['name'] = 'A category with this name already exists for this type.';
        }
        if (!$errors) {
            if ($id > 0) {
                db()->prepare('UPDATE categories SET name = ?, slug = ?, type = ?, description = ? WHERE id = ?')->execute([$name, $slug, $type, $description ?: null, $id]);
                flash('success', 'Category updated.');
            } else {
                db()->prepare('INSERT INTO categories (name, slug, type, description) VALUES (?, ?, ?, ?)')->execute([$name, $slug, $type, $description ?: null]);
                flash('success', 'Category added.');
            }
            redirect('admin/categories.php');
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$typeFilter = query_param('type');
$search = query_param('q');
$where = ['1 = 1'];
$params = [];
if (array_key_exists($typeFilter, $types)) {
    $where[] = 'c.type = ?';
    $params[] = $typeFilter;
}
if ($search !== '') {
    $where[] = 'c.name LIKE ?';
    $params[] = "%$search%";
}
$stmt = db()->prepare(
    'SELECT c.*,
        (SELECT COUNT(*) FROM services s WHERE s.category_id = c.id) +
        (SELECT COUNT(*) FROM media m WHERE m.category_id = c.id) +
        (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS items
     FROM categories c WHERE ' . implode(' AND ', $where) . ' ORDER BY c.type, c.name'
);
$stmt->execute($params);
$categories = $stmt->fetchAll();
$v = fn(string $k, string $d = '') => old($k, (string) ($editing[$k] ?? $d));
require __DIR__ . '/layout-top.php';
?>
<div class="admin-two-col">
    <section class="panel">
        <h2><?= $editing ? 'Edit category' : 'Add a category' ?></h2>
        <form method="post" class="admin-form" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <label class="field"><span>Name</span><input type="text" name="name" required minlength="2" maxlength="80" value="<?= $v('name') ?>"><?php if (isset($errors['name'])): ?><small class="error"><?= e($errors['name']) ?></small><?php endif; ?></label>
            <label class="field"><span>Used for</span><select name="type"><?php foreach ($types as $key => $label): ?><option value="<?= $key ?>"<?= ($_POST['type'] ?? $editing['type'] ?? 'service') === $key ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
            <label class="field"><span>Description</span><input type="text" name="description" maxlength="255" value="<?= $v('description') ?>"></label>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save category</button><?php if ($editing): ?><a class="btn btn-ghost" href="<?= url('admin/categories.php') ?>">Cancel</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel">
        <div class="panel-head">
            <form method="get" class="admin-search">
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search categories" aria-label="Search categories">
                <select name="type" aria-label="Filter by type"><option value="">All types</option><?php foreach ($types as $key => $label): ?><option value="<?= $key ?>"<?= $typeFilter === $key ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select>
                <button class="btn btn-primary btn-sm" type="submit">Filter</button>
            </form>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Name</th><th>Type</th><th>Items</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr><td><?= e($c['name']) ?></td><td><?= e($types[$c['type']]) ?></td><td><?= (int) $c['items'] ?></td>
                        <td class="actions"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $c['id'] ?>">Edit</a><?= admin_delete_form((string) $c['id'], 'Delete', 'Delete the category "' . $c['name'] . '"?') ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/layout-bottom.php'; ?>
