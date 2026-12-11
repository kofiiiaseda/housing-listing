<?php
require __DIR__ . '/init.php';
$pageTitle = 'News & Announcements';
$adminPage = 'posts';
$categories = category_options('post');
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');

    if ($action === 'delete') {
        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
        log_activity((int) $admin['id'], 'post_delete', 'Deleted post #' . $id);
        flash('success', 'Article deleted.');
        redirect('admin/posts.php');
    }

    if ($action === 'save') {
        $title = input('title');
        $categoryId = (int) input('category_id');
        $excerpt = input('excerpt');
        $body = input('body');
        $status = input('status') === 'draft' ? 'draft' : 'published';
        if (mb_strlen($title) < 5 || mb_strlen($title) > 160) {
            $errors['title'] = 'Title must be 5 to 160 characters.';
        }
        if (!in_array($categoryId, array_map('intval', array_column($categories, 'id')), true)) {
            $errors['category_id'] = 'Choose a category.';
        }
        if (mb_strlen($excerpt) < 10 || mb_strlen($excerpt) > 300) {
            $errors['excerpt'] = 'Excerpt must be 10 to 300 characters.';
        }
        if (mb_strlen($body) < 50) {
            $errors['body'] = 'The article must be at least 50 characters.';
        }
        $cover = null;
        if ($id > 0) {
            $stmt = db()->prepare('SELECT cover_image FROM posts WHERE id = ?');
            $stmt->execute([$id]);
            $cover = $stmt->fetchColumn() ?: null;
        }
        if (!$errors && !empty($_FILES['cover_image']['name'])) {
            $upload = handle_upload('cover_image', 'posts', ['image']);
            if ($upload['ok']) {
                $cover = $upload['path'];
            } else {
                $errors['cover_image'] = $upload['error'];
            }
        }
        if (!$errors) {
            $slug = slugify($title);
            $dup = db()->prepare('SELECT COUNT(*) FROM posts WHERE slug = ? AND id <> ?');
            $dup->execute([$slug, $id]);
            if ((int) $dup->fetchColumn() > 0) {
                $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 6);
            }
            if ($id > 0) {
                db()->prepare('UPDATE posts SET category_id = ?, title = ?, slug = ?, excerpt = ?, body = ?, cover_image = ?, status = ?, published_at = COALESCE(published_at, IF(? = "published", NOW(), NULL)) WHERE id = ?')
                    ->execute([$categoryId, $title, $slug, $excerpt, $body, $cover, $status, $status, $id]);
                flash('success', 'Article updated.');
            } else {
                db()->prepare('INSERT INTO posts (category_id, author_id, title, slug, excerpt, body, cover_image, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, IF(? = "published", NOW(), NULL))')
                    ->execute([$categoryId, $admin['id'], $title, $slug, $excerpt, $body, $cover, $status, $status]);
                flash('success', 'Article created.');
            }
            log_activity((int) $admin['id'], 'post_save', $title);
            redirect('admin/posts.php');
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$showForm = query_param('action') === 'new' || $editing || $errors;
$search = query_param('q');
$status = query_param('status');
$where = ['1 = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(p.title LIKE ? OR p.body LIKE ?)';
    array_push($params, "%$search%", "%$search%");
}
if (in_array($status, ['published', 'draft'], true)) {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
$whereSql = implode(' AND ', $where);
$count = db()->prepare("SELECT COUNT(*) FROM posts p WHERE $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), 8, (int) query_param('page', '1'));
$stmt = db()->prepare(
    "SELECT p.id, p.title, p.slug, p.status, p.published_at, c.name AS category, u.full_name AS author
     FROM posts p JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id
     WHERE $whereSql ORDER BY p.created_at DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$posts = $stmt->fetchAll();
$v = fn(string $k, string $d = '') => old($k, (string) ($editing[$k] ?? $d));
require __DIR__ . '/layout-top.php';
?>
<?php if ($showForm): ?>
<section class="panel">
    <h2><?= $editing ? 'Edit article' : 'Write an article' ?></h2>
    <form method="post" enctype="multipart/form-data" class="admin-form" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="form-row">
            <label class="field"><span>Title</span><input type="text" name="title" required minlength="5" maxlength="160" value="<?= $v('title') ?>"><?php if (isset($errors['title'])): ?><small class="error"><?= e($errors['title']) ?></small><?php endif; ?></label>
            <label class="field"><span>Category</span><select name="category_id" required><option value="">Choose…</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) ($_POST['category_id'] ?? $editing['category_id'] ?? '') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?php if (isset($errors['category_id'])): ?><small class="error"><?= e($errors['category_id']) ?></small><?php endif; ?></label>
        </div>
        <label class="field"><span>Excerpt</span><textarea name="excerpt" rows="2" required minlength="10" maxlength="300"><?= $v('excerpt') ?></textarea><?php if (isset($errors['excerpt'])): ?><small class="error"><?= e($errors['excerpt']) ?></small><?php endif; ?></label>
        <label class="field"><span>Article text (leave a blank line between paragraphs)</span><textarea name="body" rows="9" required minlength="50"><?= $v('body') ?></textarea><?php if (isset($errors['body'])): ?><small class="error"><?= e($errors['body']) ?></small><?php endif; ?></label>
        <div class="form-row">
            <label class="field"><span>Cover image</span><input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" data-preview="post-preview"><?php if (isset($errors['cover_image'])): ?><small class="error"><?= e($errors['cover_image']) ?></small><?php endif; ?></label>
            <label class="field"><span>Status</span><select name="status"><?php foreach (['published', 'draft'] as $s): ?><option value="<?= $s ?>"<?= ($_POST['status'] ?? $editing['status'] ?? 'published') === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></label>
        </div>
        <img id="post-preview" class="upload-preview" alt="" <?= !empty($editing['cover_image']) ? 'src="' . url($editing['cover_image']) . '"' : 'hidden' ?>>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save article</button><a class="btn btn-ghost" href="<?= url('admin/posts.php') ?>">Cancel</a></div>
    </form>
</section>
<?php endif; ?>
<section class="panel">
    <div class="panel-head">
        <form method="get" class="admin-search">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search articles" aria-label="Search articles">
            <select name="status" aria-label="Filter by status"><option value="">All statuses</option><option value="published"<?= $status === 'published' ? ' selected' : '' ?>>Published</option><option value="draft"<?= $status === 'draft' ? ' selected' : '' ?>>Draft</option></select>
            <button class="btn btn-primary btn-sm" type="submit">Search</button>
        </form>
        <a class="btn btn-gold btn-sm" href="?action=new">+ New article</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Title</th><th>Category</th><th>Author</th><th>Published</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($posts as $p): ?>
                <tr><td><?= e($p['title']) ?></td><td><?= e($p['category']) ?></td><td><?= e($p['author'] ?? '—') ?></td><td><?= nice_date($p['published_at']) ?: '—' ?></td><td><?= status_badge($p['status']) ?></td>
                    <td class="actions"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $p['id'] ?>">Edit</a><?= admin_delete_form((string) $p['id'], 'Delete', 'Delete the article "' . $p['title'] . '"?') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($pager) ?>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
