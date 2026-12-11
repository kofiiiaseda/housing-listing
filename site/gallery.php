<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Multimedia Gallery';
$activePage = 'gallery';

$category = query_param('category');
$params = [];
$where = '1 = 1';
if ($category !== '') {
    $where = 'c.slug = ?';
    $params[] = $category;
}
$count = db()->prepare("SELECT COUNT(*) FROM media m JOIN categories c ON c.id = m.category_id WHERE $where");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), 12, (int) query_param('page', '1'));

$stmt = db()->prepare(
    "SELECT m.title, m.description, m.file_path, m.media_type, m.mime_type, c.name AS category
     FROM media m JOIN categories c ON c.id = m.category_id
     WHERE $where ORDER BY m.id LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$items = $stmt->fetchAll();
$categories = db()->query(
    'SELECT c.name, c.slug, COUNT(m.id) AS total FROM categories c JOIN media m ON m.category_id = c.id
     WHERE c.type = "media" GROUP BY c.id, c.name, c.slug ORDER BY c.name'
)->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<?php page_header('Gallery', tint('Our work in pictures, video and sound.', 'pictures', 'orange'), 'Paintings, murals, ceramics, photography and our promotional media.'); ?>

<section class="band band-canvas tight-top">
    <div class="container">
        <nav class="chip-row" aria-label="Gallery categories">
            <a class="chip<?= $category === '' ? ' active' : '' ?>" href="<?= url('gallery.php') ?>">All</a>
            <?php foreach ($categories as $c): ?>
                <a class="chip<?= $category === $c['slug'] ? ' active' : '' ?>" href="<?= url('gallery.php?category=' . urlencode($c['slug'])) ?>"><?= e($c['name']) ?> <span>(<?= (int) $c['total'] ?>)</span></a>
            <?php endforeach; ?>
        </nav>
        <div class="chip-row" role="group" aria-label="Show media type">
            <span class="chip-label">Show:</span>
            <button type="button" class="chip active" data-filter="all">Everything</button>
            <button type="button" class="chip" data-filter="image">Images</button>
            <button type="button" class="chip" data-filter="video">Video</button>
            <button type="button" class="chip" data-filter="audio">Audio</button>
        </div>
        <div class="gallery-grid" data-gallery>
            <?php foreach ($items as $item): ?>
                <figure class="gallery-item" data-type="<?= e($item['media_type']) ?>">
                    <?php if ($item['media_type'] === 'image'): ?>
                        <a href="<?= url($item['file_path']) ?>" data-lightbox data-caption="<?= e($item['title']) ?>">
                            <img src="<?= url($item['file_path']) ?>" alt="<?= e($item['title']) ?>" loading="lazy"<?= in_array($item['mime_type'], ['image/png', 'image/gif'], true) ? ' class="fit-contain"' : '' ?>>
                        </a>
                    <?php elseif ($item['media_type'] === 'video'): ?>
                        <video controls preload="none" poster="<?= url('uploads/media/video-poster.jpg') ?>"><source src="<?= url($item['file_path']) ?>" type="video/mp4"></video>
                    <?php else: ?>
                        <div class="audio-tile"><img src="<?= url('assets/img/daisy-animated.svg') ?>" alt="" width="64" height="64"><audio controls preload="none" src="<?= url($item['file_path']) ?>"></audio></div>
                    <?php endif; ?>
                    <figcaption><strong><?= e($item['title']) ?></strong><span><?= e($item['category']) ?> · <?= e(ucfirst($item['media_type'])) ?></span></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
        <p class="empty-state hidden" data-gallery-empty>No items of this type on this page.</p>
        <?= pagination_links($pager) ?>
    </div>
</section>

<div class="lightbox" data-lightbox-modal hidden>
    <button type="button" class="lightbox-close" aria-label="Close">×</button>
    <button type="button" class="lightbox-nav prev" aria-label="Previous image">‹</button>
    <figure><img src="" alt=""><figcaption></figcaption></figure>
    <button type="button" class="lightbox-nav next" aria-label="Next image">›</button>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
