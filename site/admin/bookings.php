<?php
require __DIR__ . '/init.php';
$pageTitle = 'Bookings';
$adminPage = 'bookings';
$statuses = ['pending', 'confirmed', 'completed', 'cancelled'];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'delete') {
        db()->prepare('DELETE FROM bookings WHERE id = ?')->execute([$id]);
        flash('success', 'Booking deleted.');
    } elseif ($action === 'status' && in_array(input('status'), $statuses, true)) {
        db()->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([input('status'), $id]);
        log_activity((int) $admin['id'], 'booking_status', 'Booking #' . $id . ' set to ' . input('status'));
        flash('success', 'Booking #' . $id . ' updated.');
    }
    redirect('admin/bookings.php?' . http_build_query(array_filter(['q' => input('back_q'), 'status' => input('back_status')])));
}

$search = query_param('q');
$status = query_param('status');
$where = ['1 = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR s.title LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if (in_array($status, $statuses, true)) {
    $where[] = 'b.status = ?';
    $params[] = $status;
}
$whereSql = implode(' AND ', $where);
$count = db()->prepare("SELECT COUNT(*) FROM bookings b JOIN users u ON u.id = b.user_id JOIN services s ON s.id = b.service_id WHERE $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), 12, (int) query_param('page', '1'));
$stmt = db()->prepare(
    "SELECT b.*, u.full_name, u.email, s.title AS service
     FROM bookings b JOIN users u ON u.id = b.user_id JOIN services s ON s.id = b.service_id
     WHERE $whereSql ORDER BY b.created_at DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
$totals = db()->query('SELECT status, COUNT(*) AS n, SUM(amount) AS value FROM bookings GROUP BY status')->fetchAll(PDO::FETCH_UNIQUE);
require __DIR__ . '/layout-top.php';
?>
<div class="stat-cards">
    <?php foreach ($statuses as $s): ?>
        <a class="stat-card" href="?status=<?= $s ?>"><span><?= ucfirst($s) ?></span><strong><?= (int) ($totals[$s]['n'] ?? 0) ?></strong><small><?= money($totals[$s]['value'] ?? 0) ?></small></a>
    <?php endforeach; ?>
</div>
<section class="panel">
    <div class="panel-head">
        <form method="get" class="admin-search">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search client or service" aria-label="Search bookings">
            <select name="status" aria-label="Filter by status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $status === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
            <button class="btn btn-primary btn-sm" type="submit">Search</button>
        </form>
        <a class="btn btn-ghost btn-sm" href="<?= url('admin/export.php?report=bookings') ?>">Export CSV</a>
    </div>
    <p class="result-count"><?= $pager['total'] ?> bookings</p>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>#</th><th>Client</th><th>Service</th><th>Preferred date</th><th>Amount</th><th>Status</th><th>Change status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><?= (int) $b['id'] ?></td>
                    <td><?= e($b['full_name']) ?><br><small class="meta"><?= e($b['email']) ?></small></td>
                    <td><?= e($b['service']) ?><?php if ($b['notes']): ?><br><small class="meta"><?= e($b['notes']) ?></small><?php endif; ?></td>
                    <td><?= nice_date($b['preferred_date']) ?></td>
                    <td><?= money($b['amount']) ?></td>
                    <td><?= status_badge($b['status']) ?></td>
                    <td>
                        <form method="post" class="status-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                            <input type="hidden" name="back_q" value="<?= e($search) ?>"><input type="hidden" name="back_status" value="<?= e($status) ?>">
                            <select name="status" aria-label="New status for booking <?= (int) $b['id'] ?>"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $b['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
                            <button class="btn btn-primary btn-sm" type="submit">Save</button>
                        </form>
                    </td>
                    <td><?= admin_delete_form((string) $b['id'], 'Delete', 'Delete booking #' . $b['id'] . '?') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($pager) ?>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
