<?php
require __DIR__ . '/init.php';
$pageTitle = 'Services';
$adminPage = 'services';
$categories = category_options('service');
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');

    if ($action === 'delete') {
        $img = db()->prepare('SELECT image FROM services WHERE id = ?');
        $img->execute([$id]);
        $image = $img->fetchColumn();
        db()->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
        if ($image && !str_starts_with((string) $image, 'uploads/images/')) {
            delete_upload((string) $image);
        }
        log_activity((int) $admin['id'], 'service_delete', 'Deleted service #' . $id);
        flash('success', 'Service deleted.');
        redirect('admin/services.php');
    }

    if ($action === 'save') {
        $data = [
            'title'       => input('title'),
            'category_id' => (int) input('category_id'),
            'summary'     => input('summary'),
            'description' => input('description'),
            'price_from'  => input('price_from'),
            'duration'    => input('duration'),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'status'      => input('status') === 'draft' ? 'draft' : 'published',
        ];
        if (mb_strlen($data['title']) < 3 || mb_strlen($data['title']) > 120) {
            $errors['title'] = 'Title must be 3 to 120 characters.';
        }
        if (!in_array($data['category_id'], array_map('intval', array_column($categories, 'id')), true)) {
            $errors['category_id'] = 'Choose a category.';
        }
        if (mb_strlen($data['summary']) < 10 || mb_strlen($data['summary']) > 255) {
            $errors['summary'] = 'Summary must be 10 to 255 characters.';
        }
        if (mb_strlen($data['description']) < 20) {
            $errors['description'] = 'Description must be at least 20 characters.';
        }
        if (!is_numeric($data['price_from']) || (float) $data['price_from'] < 0) {
            $errors['price_from'] = 'Enter a price of 0 or more.';
        }
        $current = null;
        if ($id > 0) {
            $stmt = db()->prepare('SELECT image FROM services WHERE id = ?');
            $stmt->execute([$id]);
            $current = $stmt->fetchColumn() ?: null;
        }
        $image = $current;
        if (!$errors && !empty($_FILES['image']['name'])) {
            $upload = handle_upload('image', 'services', ['image']);
            if ($upload['ok']) {
                $image = $upload['path'];
            } else {
                $errors['image'] = $upload['error'];
            }
        }
        if (!$errors) {
            $slug = slugify($data['title']);
            $dup = db()->prepare('SELECT COUNT(*) FROM services WHERE slug = ? AND id <> ?');
            $dup->execute([$slug, $id]);
            if ((int) $dup->fetchColumn() > 0) {
                $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 6);
            }
            $values = [$data['category_id'], $data['title'], $slug, $data['summary'], $data['description'], (float) $data['price_from'], $data['duration'] ?: null, $image, $data['is_featured'], $data['status']];
            if ($id > 0) {
                db()->prepare('UPDATE services SET category_id = ?, title = ?, slug = ?, summary = ?, description = ?, price_from = ?, duration = ?, image = ?, is_featured = ?, status = ? WHERE id = ?')
                    ->execute([...$values, $id]);
                if ($current && $current !== $image && !str_starts_with($current, 'uploads/images/')) {
                    delete_upload($current);
                }
                flash('success', 'Service updated.');
            } else {
                db()->prepare('INSERT INTO services (category_id, title, slug, summary, description, price_from, duration, image, is_featured, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([...$values, $admin['id']]);
                flash('success', 'Service added.');
            }
            log_activity((int) $admin['id'], 'service_save', $data['title']);
            redirect('admin/services.php');
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM services WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$showForm = query_param('action') === 'new' || $editing || $errors;

$search = query_param('q');
$cat = (int) query_param('category', '0');
$where = ['1 = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(s.title LIKE ? OR s.summary LIKE ?)';
    array_push($params, "%$search%", "%$search%");
}
if ($cat > 0) {
    $where[] = 's.category_id = ?';
    $params[] = $cat;
}
$whereSql = implode(' AND ', $where);
$count = db()->prepare("SELECT COUNT(*) FROM services s WHERE $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), 8, (int) query_param('page', '1'));
$stmt = db()->prepare(
    "SELECT s.id, s.title, s.slug, s.price_from, s.status, s.is_featured, s.image, c.name AS category,
            COUNT(b.id) AS bookings
     FROM services s JOIN categories c ON c.id = s.category_id LEFT JOIN bookings b ON b.service_id = s.id
     WHERE $whereSql GROUP BY s.id ORDER BY s.id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$services = $stmt->fetchAll();
$v = fn(string $k, string $d = '') => old($k, (string) ($editing[$k] ?? $d));
require __DIR__ . '/layout-top.php';
?>
<?php if ($showForm): ?>
<section class="panel">
    <h2><?= $editing ? 'Edit service' : 'Add a service' ?></h2>
    <form method="post" enctype="multipart/form-data" class="admin-form" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="form-row">
            <label class="field"><span>Title</span><input type="text" name="title" required minlength="3" maxlength="120" value="<?= $v('title') ?>"><?php if (isset($errors['title'])): ?><small class="error"><?= e($errors['title']) ?></small><?php endif; ?></label>
            <label class="field"><span>Category</span><select name="category_id" required><option value="">Choose…</option>
                <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) ($_POST['category_id'] ?? $editing['category_id'] ?? '') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select><?php if (isset($errors['category_id'])): ?><small class="error"><?= e($errors['category_id']) ?></small><?php endif; ?></label>
        </div>
        <label class="field"><span>Summary</span><textarea name="summary" rows="2" required minlength="10" maxlength="255"><?= $v('summary') ?></textarea><?php if (isset($errors['summary'])): ?><small class="error"><?= e($errors['summary']) ?></small><?php endif; ?></label>
        <label class="field"><span>Description</span><textarea name="description" rows="5" required minlength="20"><?= $v('description') ?></textarea><?php if (isset($errors['description'])): ?><small class="error"><?= e($errors['description']) ?></small><?php endif; ?></label>
        <div class="form-row three">
            <label class="field"><span>Price from (GH₵)</span><input type="number" name="price_from" min="0" step="0.01" required value="<?= $v('price_from', '0') ?>"><?php if (isset($errors['price_from'])): ?><small class="error"><?= e($errors['price_from']) ?></small><?php endif; ?></label>
            <label class="field"><span>Duration</span><input type="text" name="duration" maxlength="60" value="<?= $v('duration') ?>"></label>
            <label class="field"><span>Status</span><select name="status"><?php foreach (['published', 'draft'] as $s): ?><option value="<?= $s ?>"<?= ($_POST['status'] ?? $editing['status'] ?? 'published') === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></label>
        </div>
        <label class="field"><span>Image (JPG, PNG or WebP, up to 8 MB)</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="service-preview"><?php if (isset($errors['image'])): ?><small class="error"><?= e($errors['image']) ?></small><?php endif; ?></label>
        <img id="service-preview" class="upload-preview" alt="" <?= !empty($editing['image']) ? 'src="' . url($editing['image']) . '"' : 'hidden' ?>>
        <label class="check"><input type="checkbox" name="is_featured" value="1"<?= !empty($_POST['is_featured']) || !empty($editing['is_featured']) ? ' checked' : '' ?>> <span>Feature on the home page</span></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save service</button><a class="btn btn-ghost" href="<?= url('admin/services.php') ?>">Cancel</a></div>
    </form>
</section>
<?php endif; ?>
<section class="panel">
    <div class="panel-head">
        <form method="get" class="admin-search">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search services" aria-label="Search services">
            <select name="category" aria-label="Filter by category"><option value="0">All categories</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $cat === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
            <button class="btn btn-primary btn-sm" type="submit">Search</button>
        </form>
        <a class="btn btn-gold btn-sm" href="?action=new">+ Add service</a>
    </div>
    <p class="result-count"><?= $pager['total'] ?> services</p>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Image</th><th>Title</th><th>Category</th><th>Price from</th><th>Bookings</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td><img class="thumb" src="<?= url($s['image'] ?: 'uploads/images/branding.jpg') ?>" alt=""></td>
                    <td><?= e($s['title']) ?><?= $s['is_featured'] ? ' <span class="badge badge-approved">Featured</span>' : '' ?></td>
                    <td><?= e($s['category']) ?></td>
                    <td><?= money($s['price_from']) ?></td>
                    <td><?= (int) $s['bookings'] ?></td>
                    <td><?= status_badge($s['status']) ?></td>
                    <td class="actions"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $s['id'] ?>">Edit</a><?= admin_delete_form((string) $s['id'], 'Delete', 'Delete the service "' . $s['title'] . '"? Its bookings will also be deleted.') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($pager) ?>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
