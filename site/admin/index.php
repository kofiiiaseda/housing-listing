<?php
require __DIR__ . '/init.php';
$pageTitle = 'Dashboard';
$adminPage = 'dashboard';

$cards = db()->query(
    'SELECT
        (SELECT COUNT(*) FROM users) AS users,
        (SELECT COUNT(*) FROM users WHERE role_id = 3 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS new_users,
        (SELECT COUNT(*) FROM services WHERE status = "published") AS services,
        (SELECT COUNT(*) FROM bookings) AS bookings,
        (SELECT COUNT(*) FROM bookings WHERE status = "pending") AS pending,
        (SELECT COALESCE(SUM(amount), 0) FROM bookings WHERE status IN ("confirmed","completed")) AS revenue,
        (SELECT COUNT(*) FROM enquiries WHERE status = "new") AS new_enquiries,
        (SELECT COUNT(*) FROM media) AS media,
        (SELECT COUNT(*) FROM posts WHERE status = "published") AS posts,
        (SELECT COUNT(*) FROM testimonials WHERE is_approved = 0) AS reviews_waiting'
)->fetch();

$monthly = db()->query(
    'SELECT DATE_FORMAT(created_at, "%Y-%m") AS ym, DATE_FORMAT(MIN(created_at), "%b %Y") AS label,
            COUNT(*) AS total, COALESCE(SUM(CASE WHEN status IN ("confirmed","completed") THEN amount END), 0) AS revenue
     FROM bookings WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym ORDER BY ym'
)->fetchAll();

$byStatus = db()->query('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status ORDER BY FIELD(status, "pending","confirmed","completed","cancelled")')->fetchAll();

$byCategory = db()->query(
    'SELECT c.name, COALESCE(SUM(b.amount), 0) AS revenue
     FROM categories c
     JOIN services s ON s.category_id = c.id
     LEFT JOIN bookings b ON b.service_id = s.id AND b.status IN ("confirmed","completed")
     WHERE c.type = "service" GROUP BY c.id, c.name ORDER BY revenue DESC'
)->fetchAll();

$recentBookings = db()->query(
    'SELECT b.id, u.full_name, s.title, b.amount, b.status, b.created_at
     FROM bookings b JOIN users u ON u.id = b.user_id JOIN services s ON s.id = b.service_id
     ORDER BY b.created_at DESC LIMIT 6'
)->fetchAll();

$recentEnquiries = db()->query('SELECT id, name, subject, status, created_at FROM enquiries ORDER BY created_at DESC LIMIT 5')->fetchAll();

$chartData = [
    'months'     => array_column($monthly, 'label'),
    'bookings'   => array_map('intval', array_column($monthly, 'total')),
    'revenue'    => array_map('floatval', array_column($monthly, 'revenue')),
    'statuses'   => array_map(fn($r) => ucfirst($r['status']), $byStatus),
    'statusData' => array_map('intval', array_column($byStatus, 'total')),
    'categories' => array_column($byCategory, 'name'),
    'catRevenue' => array_map('floatval', array_column($byCategory, 'revenue')),
];
require __DIR__ . '/layout-top.php';
?>
<p class="admin-welcome">Welcome back, <?= e(explode(' ', $admin['full_name'])[0]) ?>. Here is how the studio is doing today, <?= date('j F Y') ?>.</p>
<div class="stat-cards">
    <div class="stat-card"><span>Total revenue</span><strong><?= money($cards['revenue']) ?></strong><small>Confirmed and completed bookings</small></div>
    <div class="stat-card"><span>Bookings</span><strong><?= (int) $cards['bookings'] ?></strong><small><?= (int) $cards['pending'] ?> waiting for confirmation</small></div>
    <div class="stat-card"><span>Registered users</span><strong><?= (int) $cards['users'] ?></strong><small><?= (int) $cards['new_users'] ?> new in the last 30 days</small></div>
    <div class="stat-card"><span>New enquiries</span><strong><?= (int) $cards['new_enquiries'] ?></strong><small>Need a reply</small></div>
    <div class="stat-card"><span>Published services</span><strong><?= (int) $cards['services'] ?></strong><small>Live on the website</small></div>
    <div class="stat-card"><span>Media files</span><strong><?= (int) $cards['media'] ?></strong><small>Images, video and audio</small></div>
    <div class="stat-card"><span>News articles</span><strong><?= (int) $cards['posts'] ?></strong><small>Published</small></div>
    <div class="stat-card"><span>Reviews to approve</span><strong><?= (int) $cards['reviews_waiting'] ?></strong><small>Testimonials waiting</small></div>
</div>

<div class="chart-grid">
    <section class="panel chart-wide"><h2>Bookings and revenue, last 6 months</h2><div class="chart-box"><canvas id="chart-monthly" aria-label="Bookings and revenue per month" role="img"></canvas></div></section>
    <section class="panel"><h2>Bookings by status</h2><div class="chart-box"><canvas id="chart-status" aria-label="Bookings by status" role="img"></canvas></div></section>
    <section class="panel chart-wide"><h2>Revenue by service category</h2><div class="chart-box"><canvas id="chart-category" aria-label="Revenue by category" role="img"></canvas></div></section>
    <section class="panel">
        <h2>Latest enquiries</h2>
        <ul class="list-compact">
            <?php foreach ($recentEnquiries as $q): ?>
                <li><a href="<?= url('admin/enquiries.php?view=' . (int) $q['id']) ?>"><?= e($q['subject']) ?></a><span><?= e($q['name']) ?> · <?= nice_date($q['created_at']) ?></span><?= status_badge($q['status']) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<section class="panel">
    <div class="panel-head"><h2>Recent bookings</h2><a class="btn btn-ghost btn-sm" href="<?= url('admin/bookings.php') ?>">All bookings</a></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>#</th><th>Client</th><th>Service</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($recentBookings as $b): ?>
                <tr><td><?= (int) $b['id'] ?></td><td><?= e($b['full_name']) ?></td><td><?= e($b['title']) ?></td><td><?= money($b['amount']) ?></td><td><?= status_badge($b['status']) ?></td><td><?= nice_date($b['created_at']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<script id="chart-data" type="application/json"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= url('assets/js/vendor/chart.umd.min.js') ?>"></script>
<?php require __DIR__ . '/layout-bottom.php'; ?>
