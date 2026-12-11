<?php
require __DIR__ . '/init.php';
$pageTitle = 'Media Library';
$adminPage = 'media';
$categories = category_options('media');
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');

    if ($action === 'delete') {
        $stmt = db()->prepare('SELECT file_path FROM media WHERE id = ?');
        $stmt->execute([$id]);
        $path = $stmt->fetchColumn();
        db()->prepare('DELETE FROM media WHERE id = ?')->execute([$id]);
        $inUse = db()->prepare('SELECT (SELECT COUNT(*) FROM services WHERE image = ?) + (SELECT COUNT(*) FROM posts WHERE cover_image = ?)');
        $inUse->execute([$path, $path]);
        if ($path && (int) $inUse->fetchColumn() === 0) {
            delete_upload((string) $path);
        }
        log_activity((int) $admin['id'], 'media_delete', (string) $path);
        flash('success', 'Media item deleted.');
        redirect('admin/media.php');
    }

    if ($action === 'save') {
        $title = input('title');
        $description = input('description');
        $categoryId = (int) input('category_id');
        if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
            $errors['title'] = 'Title must be 3 to 120 characters.';
        }
        if (!in_array($categoryId, array_map('intval', array_column($categories, 'id')), true)) {
            $errors['category_id'] = 'Choose a category.';
        }
        if ($id > 0) {
            if (!$errors) {
                db()->prepare('UPDATE media SET title = ?, description = ?, category_id = ? WHERE id = ?')->execute([$title, $description ?: null, $categoryId, $id]);
                flash('success', 'Media details updated.');
                redirect('admin/media.php');
            }
        } else {
            $upload = $errors ? null : handle_upload('file', 'media', ['image', 'video', 'audio']);
            if ($upload && !$upload['ok']) {
                $errors['file'] = $upload['error'];
            }
            if (!$errors) {
                db()->prepare('INSERT INTO media (category_id, title, description, file_path, media_type, mime_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$categoryId, $title, $description ?: null, $upload['path'], $upload['kind'], $upload['mime'], $upload['size'], $admin['id']]);
                log_activity((int) $admin['id'], 'media_upload', $title);
                flash('success', 'File uploaded to the media library.');
                redirect('admin/media.php');
            }
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM media WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$search = query_param('q');
$type = query_param('type');
$where = ['1 = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(m.title LIKE ? OR m.description LIKE ?)';
    array_push($params, "%$search%", "%$search%");
}
if (in_array($type, ['image', 'video', 'audio'], true)) {
    $where[] = 'm.media_type = ?';
    $params[] = $type;
}
$whereSql = implode(' AND ', $where);
$count = db()->prepare("SELECT COUNT(*) FROM media m WHERE $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), 12, (int) query_param('page', '1'));
$stmt = db()->prepare(
    "SELECT m.*, c.name AS category, u.full_name AS uploader FROM media m
     JOIN categories c ON c.id = m.category_id LEFT JOIN users u ON u.id = m.uploaded_by
     WHERE $whereSql ORDER BY m.id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$items = $stmt->fetchAll();
$usage = db()->query('SELECT media_type, COUNT(*) AS files, SUM(file_size) AS bytes FROM media GROUP BY media_type')->fetchAll();
$v = fn(string $k, string $d = '') => old($k, (string) ($editing[$k] ?? $d));
require __DIR__ . '/layout-top.php';
?>
<div class="admin-two-col">
    <section class="panel">
        <h2><?= $editing ? 'Edit media details' : 'Upload a file' ?></h2>
        <form method="post" enctype="multipart/form-data" class="admin-form" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <label class="field"><span>Title</span><input type="text" name="title" required minlength="3" maxlength="120" value="<?= $v('title') ?>"><?php if (isset($errors['title'])): ?><small class="error"><?= e($errors['title']) ?></small><?php endif; ?></label>
            <label class="field"><span>Category</span><select name="category_id" required><option value="">Choose…</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) ($_POST['category_id'] ?? $editing['category_id'] ?? '') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?php if (isset($errors['category_id'])): ?><small class="error"><?= e($errors['category_id']) ?></small><?php endif; ?></label>
            <label class="field"><span>Description</span><textarea name="description" rows="3" maxlength="500"><?= $v('description') ?></textarea></label>
            <?php if (!$editing): ?>
                <label class="field"><span>File (JPG, PNG, WebP, GIF, MP4 or MP3, up to 8 MB)</span><input type="file" name="file" required accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.mp3" data-preview="media-preview"><?php if (isset($errors['file'])): ?><small class="error"><?= e($errors['file']) ?></small><?php endif; ?></label>
                <img id="media-preview" class="upload-preview" alt="" hidden>
            <?php endif; ?>
            <div class="form-actions"><button class="btn btn-primary" type="submit"><?= $editing ? 'Save details' : 'Upload' ?></button><?php if ($editing): ?><a class="btn btn-ghost" href="<?= url('admin/media.php') ?>">Cancel</a><?php endif; ?></div>
        </form>
        <h3 class="mt">Storage by type</h3>
        <table class="data-table"><thead><tr><th>Type</th><th>Files</th><th>Size</th></tr></thead><tbody>
            <?php foreach ($usage as $u): ?><tr><td><?= e(ucfirst($u['media_type'])) ?></td><td><?= (int) $u['files'] ?></td><td><?= number_format($u['bytes'] / 1048576, 1) ?> MB</td></tr><?php endforeach; ?>
        </tbody></table>
    </section>
    <section class="panel">
        <div class="panel-head">
            <form method="get" class="admin-search">
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search media" aria-label="Search media">
                <select name="type" aria-label="Filter by type"><option value="">All types</option><?php foreach (['image', 'video', 'audio'] as $t): ?><option value="<?= $t ?>"<?= $type === $t ? ' selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select>
                <button class="btn btn-primary btn-sm" type="submit">Search</button>
            </form>
        </div>
        <p class="result-count"><?= $pager['total'] ?> files</p>
        <div class="media-grid">
            <?php foreach ($items as $m): ?>
                <figure class="media-card">
                    <?php if ($m['media_type'] === 'image'): ?>
                        <a href="<?= url($m['file_path']) ?>" data-lightbox data-caption="<?= e($m['title']) ?>"><img src="<?= url($m['file_path']) ?>" alt="<?= e($m['title']) ?>" loading="lazy"<?= in_array($m['mime_type'], ['image/png', 'image/gif'], true) ? ' class="fit-contain"' : '' ?>></a>
                    <?php elseif ($m['media_type'] === 'video'): ?>
                        <video src="<?= url($m['file_path']) ?>" controls preload="none" poster="<?= url('uploads/media/video-poster.jpg') ?>"></video>
                    <?php else: ?>
                        <div class="audio-tile small-tile"><audio src="<?= url($m['file_path']) ?>" controls preload="none"></audio></div>
                    <?php endif; ?>
                    <figcaption>
                        <strong><?= e($m['title']) ?></strong>
                        <span><?= e($m['category']) ?> · <?= e(strtoupper(pathinfo($m['file_path'], PATHINFO_EXTENSION))) ?> · <?= number_format($m['file_size'] / 1024, 0) ?> KB</span>
                        <span class="actions"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $m['id'] ?>">Edit</a><?= admin_delete_form((string) $m['id'], 'Delete', 'Delete "' . $m['title'] . '" from the media library?') ?></span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
        <?= pagination_links($pager) ?>
    </section>
</div>
<?php require __DIR__ . '/layout-bottom.php'; ?>
