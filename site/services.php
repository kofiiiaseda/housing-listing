<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Services';
$activePage = 'services';

$search = query_param('q');
$category = query_param('category');
$sort = query_param('sort', 'featured');
$sortOptions = [
    'featured'   => 's.is_featured DESC, s.title ASC',
    'price_low'  => 's.price_from ASC',
    'price_high' => 's.price_from DESC',
    'name'       => 's.title ASC',
];
$orderBy = $sortOptions[$sort] ?? $sortOptions['featured'];

$where = ['s.status = "published"'];
$params = [];
if ($search !== '') {
    $where[] = '(s.title LIKE ? OR s.summary LIKE ? OR s.description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($category !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $category;
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM services s JOIN categories c ON c.id = s.category_id WHERE $whereSql");
$countStmt->execute($params);
$pager = paginate((int) $countStmt->fetchColumn(), (int) setting('items_per_page', '6'), (int) query_param('page', '1'));

$stmt = db()->prepare(
    "SELECT s.title, s.slug, s.summary, s.price_from, s.duration, s.image, c.name AS category
     FROM services s JOIN categories c ON c.id = s.category_id
     WHERE $whereSql ORDER BY $orderBy LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$services = $stmt->fetchAll();
$categories = db()->query('SELECT name, slug FROM categories WHERE type = "service" ORDER BY name')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<?php page_header('Services', tint('Creative services for every budget.', 'budget', 'blue'), 'Search, filter and compare what we offer, then book online in minutes.'); ?>
<section class="band band-canvas tight-top">
    <div class="container">
        <form class="filter-bar" method="get" action="<?= url('services.php') ?>">
            <label class="field grow"><span>Search services</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="e.g. logo, mural, class"></label>
            <label class="field"><span>Category</span>
                <select name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= e($c['slug']) ?>"<?= $category === $c['slug'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field"><span>Sort by</span>
                <select name="sort">
                    <option value="featured"<?= $sort === 'featured' ? ' selected' : '' ?>>Featured</option>
                    <option value="price_low"<?= $sort === 'price_low' ? ' selected' : '' ?>>Price: low to high</option>
                    <option value="price_high"<?= $sort === 'price_high' ? ' selected' : '' ?>>Price: high to low</option>
                    <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>Name A to Z</option>
                </select>
            </label>
            <div class="filter-actions"><button class="btn btn-secondary" type="submit">Apply</button><a class="btn btn-secondary" href="<?= url('services.php') ?>">Reset</a></div>
        </form>

        <p class="result-count"><?= $pager['total'] ?> service<?= $pager['total'] === 1 ? '' : 's' ?> found<?= $search !== '' ? ' for “' . e($search) . '”' : '' ?></p>

        <?php if (!$services): ?>
            <div class="empty-state"><h2>No services match your search</h2><p>Try another word or clear the filters.</p></div>
        <?php else: ?>
            <div class="card-grid three">
                <?php foreach ($services as $s): ?>
                    <article class="card">
                        <img src="<?= url($s['image'] ?: 'uploads/images/branding.jpg') ?>" alt="<?= e($s['title']) ?>" loading="lazy" class="card-img">
                        <div class="card-body">
                            <p class="eyebrow"><?= e($s['category']) ?></p>
                            <h3><?= e($s['title']) ?></h3>
                            <p><?= e($s['summary']) ?></p>
                            <ul class="facts"><li><?= e($s['duration']) ?></li></ul>
                            <div class="card-foot"><span class="price">From <?= money($s['price_from']) ?></span><a class="btn btn-primary btn-sm" href="<?= url('service.php?slug=' . urlencode($s['slug'])) ?>">View details<span class="sr-only"> for <?= e($s['title']) ?></span></a></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?= pagination_links($pager) ?>
        <?php endif; ?>

        <div class="table-wrap compare">
            <h2 class="table-title">Quick price guide</h2>
            <table class="data-table">
                <thead><tr><th>Category</th><th>Services</th><th>Starting price</th></tr></thead>
                <tbody>
                <?php
                $guide = db()->query(
                    'SELECT c.name, COUNT(s.id) AS total, MIN(s.price_from) AS min_price
                     FROM categories c JOIN services s ON s.category_id = c.id AND s.status = "published"
                     WHERE c.type = "service" GROUP BY c.id, c.name ORDER BY min_price'
                )->fetchAll();
                foreach ($guide as $g): ?>
                    <tr><td><?= e($g['name']) ?></td><td><?= (int) $g['total'] ?></td><td><?= money($g['min_price']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
