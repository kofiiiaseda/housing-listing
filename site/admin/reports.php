<?php
require __DIR__ . '/init.php';
require __DIR__ . '/report-queries.php';
$pageTitle = 'Reports';
$adminPage = 'reports';
$reports = report_queries();
unset($reports['bookings']);

$overview = db()->query(
    'SELECT COUNT(*) AS bookings,
            COALESCE(SUM(CASE WHEN status IN ("confirmed","completed") THEN amount END), 0) AS revenue,
            COALESCE(AVG(CASE WHEN status IN ("confirmed","completed") THEN amount END), 0) AS average,
            MAX(amount) AS largest,
            ROUND(100 * SUM(status = "cancelled") / COUNT(*), 1) AS cancel_rate
     FROM bookings'
)->fetch();
$results = [];
foreach ($reports as $key => $report) {
    $results[$key] = db()->query($report['sql'])->fetchAll();
}
$activity = db()->query(
    'SELECT a.action, a.details, a.created_at, u.full_name FROM activity_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 10'
)->fetchAll();
require __DIR__ . '/layout-top.php';
?>
<div class="stat-cards">
    <div class="stat-card"><span>Revenue</span><strong><?= money($overview['revenue']) ?></strong><small>Confirmed and completed</small></div>
    <div class="stat-card"><span>Average booking</span><strong><?= money($overview['average']) ?></strong><small>AVG() of booking amounts</small></div>
    <div class="stat-card"><span>Largest booking</span><strong><?= money($overview['largest']) ?></strong><small>MAX() of booking amounts</small></div>
    <div class="stat-card"><span>Cancellation rate</span><strong><?= e((string) $overview['cancel_rate']) ?>%</strong><small>Of <?= (int) $overview['bookings'] ?> bookings</small></div>
</div>
<?php foreach ($results as $key => $rows): ?>
    <section class="panel">
        <div class="panel-head"><h2><?= e($reports[$key]['title']) ?></h2><a class="btn btn-ghost btn-sm" href="<?= url('admin/export.php?report=' . $key) ?>">Export CSV</a></div>
        <div class="table-wrap">
            <table class="data-table">
                <?php if ($rows): ?>
                    <thead><tr><?php foreach (array_keys($rows[0]) as $col): ?><th><?= e($col) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr><?php foreach ($row as $col => $value): ?><td><?= in_array($col, ['Revenue', 'Value'], true) ? money($value) : e((string) $value) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                    </tbody>
                <?php else: ?>
                    <tbody><tr><td>No data yet.</td></tr></tbody>
                <?php endif; ?>
            </table>
        </div>
    </section>
<?php endforeach; ?>
<section class="panel">
    <h2>Recent activity</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
            <tbody>
            <?php foreach ($activity as $a): ?>
                <tr><td><?= date('j M Y, g:i a', strtotime($a['created_at'])) ?></td><td><?= e($a['full_name'] ?? 'System') ?></td><td><?= e($a['action']) ?></td><td><?= e($a['details']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
