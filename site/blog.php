<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'News & Blog';
$activePage = 'blog';

$search = query_param('q');
$category = query_param('category');
$where = ['p.status = "published"'];
$params = [];
if ($search !== '') {
    $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.body LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($category !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $category;
}
$whereSql = implode(' AND ', $where);
$count = db()->prepare("SELECT COUNT(*) FROM posts p JOIN categories c ON c.id = p.category_id WHERE $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), (int) setting('items_per_page', '6'), (int) query_param('page', '1'));
$stmt = db()->prepare(
    "SELECT p.title, p.slug, p.excerpt, p.cover_image, p.published_at, c.name AS category, u.full_name AS author
     FROM posts p JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id
     WHERE $whereSql ORDER BY p.published_at DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$posts = $stmt->fetchAll();
$categories = db()->query(
    'SELECT c.name, c.slug, COUNT(p.id) AS total FROM categories c LEFT JOIN posts p ON p.category_id = c.id AND p.status = "published"
     WHERE c.type = "post" GROUP BY c.id, c.name, c.slug ORDER BY c.name'
)->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<?php page_header('News & blog', tint('Stories from the studio.', 'studio', 'teal'), 'Announcements, events and practical tips for creatives and clients.'); ?>
<section class="band band-canvas tight-top">
    <div class="container blog-layout">
        <div>
            <p class="result-count"><?= $pager['total'] ?> article<?= $pager['total'] === 1 ? '' : 's' ?><?= $search !== '' ? ' matching “' . e($search) . '”' : '' ?></p>
            <?php if (!$posts): ?>
                <div class="empty-state"><h2>No articles found</h2><p>Try another search.</p></div>
            <?php endif; ?>
            <div class="card-grid two">
                <?php foreach ($posts as $p): ?>
                    <article class="card">
                        <img src="<?= url($p['cover_image'] ?: 'uploads/images/studio-interior.jpg') ?>" alt="" class="card-img" loading="lazy">
                        <div class="card-body">
                            <p class="eyebrow"><?= e($p['category']) ?></p>
                            <h2 class="h3"><a href="<?= url('post.php?slug=' . urlencode($p['slug'])) ?>"><?= e($p['title']) ?></a></h2>
                            <p><?= e($p['excerpt']) ?></p>
                            <p class="meta"><?= nice_date($p['published_at']) ?> · <?= e($p['author'] ?? 'Studio team') ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?= pagination_links($pager) ?>
        </div>
        <aside class="sidebar">
            <form method="get" class="side-card">
                <label class="field"><span>Search articles</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search…"></label>
                <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
                <button class="btn btn-secondary btn-block" type="submit">Search</button>
            </form>
            <div class="side-card">
                <h2 class="side-title">Categories</h2>
                <ul class="side-list">
                    <li><a href="<?= url('blog.php') ?>"<?= $category === '' ? ' class="active"' : '' ?>>All articles</a></li>
                    <?php foreach ($categories as $c): ?>
                        <li><a href="<?= url('blog.php?category=' . urlencode($c['slug'])) ?>"<?= $category === $c['slug'] ? ' class="active"' : '' ?>><?= e($c['name']) ?> <span>(<?= (int) $c['total'] ?>)</span></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
