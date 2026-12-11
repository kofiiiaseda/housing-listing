<?php
require __DIR__ . '/includes/bootstrap.php';
$activePage = 'blog';
$stmt = db()->prepare(
    'SELECT p.*, c.name AS category, u.full_name AS author FROM posts p
     JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id
     WHERE p.slug = ? AND p.status = "published"'
);
$stmt->execute([query_param('slug')]);
$post = $stmt->fetch();
if (!$post) {
    http_response_code(404);
    $pageTitle = 'Article not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="band band-canvas"><div class="container empty-state"><h1>Article not found</h1><a class="btn btn-primary" href="' . url('blog.php') . '">Back to news</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$more = db()->prepare('SELECT title, slug, published_at FROM posts WHERE id <> ? AND status = "published" ORDER BY published_at DESC LIMIT 3');
$more->execute([$post['id']]);
$more = $more->fetchAll();
$pageTitle = $post['title'];
$metaDescription = $post['excerpt'];
require __DIR__ . '/includes/header.php';
?>
<article class="band band-white article">
    <div class="container narrow">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('blog.php') ?>">News</a> / <span><?= e($post['title']) ?></span></nav>
        <p class="eyebrow"><?= e($post['category']) ?></p>
        <h1 class="headline"><?= tint_last($post['title'], 'orange') ?></h1>
        <p class="meta">By <?= e($post['author'] ?? 'Studio team') ?> · <?= nice_date($post['published_at']) ?></p>
        <img class="detail-img" src="<?= url($post['cover_image'] ?: 'uploads/images/studio-interior.jpg') ?>" alt="">
        <div class="prose">
            <?php foreach (preg_split('/\R{2,}/', $post['body']) as $paragraph): ?>
                <p><?= nl2br(e($paragraph)) ?></p>
            <?php endforeach; ?>
        </div>
        <div class="share-row">
            <span>Share:</span>
            <button type="button" class="btn btn-secondary btn-sm" data-copy-link>Copy link</button>
        </div>
        <?php if ($more): ?>
            <h2 class="sub-title mt">More articles</h2>
            <ul class="side-list more-list">
                <?php foreach ($more as $m): ?>
                    <li><a href="<?= url('post.php?slug=' . urlencode($m['slug'])) ?>"><?= e($m['title']) ?></a> <span class="meta"><?= nice_date($m['published_at']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
