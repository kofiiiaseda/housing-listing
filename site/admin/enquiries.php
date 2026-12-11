<?php
require __DIR__ . '/init.php';
$pageTitle = 'Customer Enquiries';
$adminPage = 'enquiries';
$statuses = ['new', 'in_progress', 'resolved'];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'delete') {
        db()->prepare('DELETE FROM enquiries WHERE id = ?')->execute([$id]);
        flash('success', 'Enquiry deleted.');
        redirect('admin/enquiries.php');
    }
    if ($action === 'update') {
        $status = input('status');
        $notes = input('admin_notes');
        if (in_array($status, $statuses, true) && mb_strlen($notes) <= 500) {
            db()->prepare('UPDATE enquiries SET status = ?, admin_notes = ? WHERE id = ?')->execute([$status, $notes ?: null, $id]);
            log_activity((int) $admin['id'], 'enquiry_update', 'Enquiry #' . $id . ' set to ' . $status);
            flash('success', 'Enquiry updated.');
        } else {
            flash('error', 'Please choose a valid status and keep notes under 500 characters.');
        }
        redirect('admin/enquiries.php?view=' . $id);
    }
}

$viewing = null;
if (isset($_GET['view'])) {
    $stmt = db()->prepare('SELECT q.*, s.title AS service FROM enquiries q LEFT JOIN services s ON s.id = q.service_id WHERE q.id = ?');
    $stmt->execute([(int) $_GET['view']]);
    $viewing = $stmt->fetch() ?: null;
}
$search = query_param('q');
$status = query_param('status');
$where = ['1 = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(q.name LIKE ? OR q.email LIKE ? OR q.subject LIKE ? OR q.message LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
}
if (in_array($status, $statuses, true)) {
    $where[] = 'q.status = ?';
    $params[] = $status;
}
$whereSql = implode(' AND ', $where);
$count = db()->prepare("SELECT COUNT(*) FROM enquiries q WHERE $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn(), 10, (int) query_param('page', '1'));
$stmt = db()->prepare(
    "SELECT q.id, q.name, q.email, q.subject, q.status, q.created_at, s.title AS service
     FROM enquiries q LEFT JOIN services s ON s.id = q.service_id
     WHERE $whereSql ORDER BY FIELD(q.status, 'new', 'in_progress', 'resolved'), q.created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
$stmt->execute($params);
$enquiries = $stmt->fetchAll();
$summary = db()->query('SELECT status, COUNT(*) AS total FROM enquiries GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
require __DIR__ . '/layout-top.php';
?>
<div class="stat-cards small">
    <?php foreach ($statuses as $s): ?>
        <a class="stat-card" href="?status=<?= $s ?>"><span><?= e(ucwords(str_replace('_', ' ', $s))) ?></span><strong><?= (int) ($summary[$s] ?? 0) ?></strong></a>
    <?php endforeach; ?>
</div>
<?php if ($viewing): ?>
<section class="panel">
    <div class="panel-head"><h2><?= e($viewing['subject']) ?></h2><?= status_badge($viewing['status']) ?></div>
    <table class="data-table spec-table">
        <tbody>
            <tr><th scope="row">From</th><td><?= e($viewing['name']) ?> (<a href="mailto:<?= e($viewing['email']) ?>"><?= e($viewing['email']) ?></a>)</td></tr>
            <tr><th scope="row">Phone</th><td><?= e($viewing['phone'] ?? '—') ?></td></tr>
            <tr><th scope="row">Service</th><td><?= e($viewing['service'] ?? 'General enquiry') ?></td></tr>
            <tr><th scope="row">Received</th><td><?= date('j M Y, g:i a', strtotime($viewing['created_at'])) ?></td></tr>
        </tbody>
    </table>
    <div class="message-box"><?= nl2br(e($viewing['message'])) ?></div>
    <form method="post" class="admin-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int) $viewing['id'] ?>">
        <div class="form-row">
            <label class="field"><span>Status</span><select name="status"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $viewing['status'] === $s ? ' selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span>Internal notes</span><input type="text" name="admin_notes" maxlength="500" value="<?= e($viewing['admin_notes'] ?? '') ?>"></label>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Update enquiry</button><a class="btn btn-ghost" href="mailto:<?= e($viewing['email']) ?>?subject=<?= rawurlencode('Re: ' . $viewing['subject']) ?>">Reply by email</a><a class="btn btn-ghost" href="<?= url('admin/enquiries.php') ?>">Close</a></div>
    </form>
</section>
<?php endif; ?>
<section class="panel">
    <div class="panel-head">
        <form method="get" class="admin-search">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, email or subject" aria-label="Search enquiries">
            <select name="status" aria-label="Filter by status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $status === $s ? ' selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?></select>
            <button class="btn btn-primary btn-sm" type="submit">Search</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>From</th><th>Subject</th><th>Service</th><th>Received</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($enquiries as $q): ?>
                <tr><td><?= e($q['name']) ?><br><small class="meta"><?= e($q['email']) ?></small></td><td><?= e($q['subject']) ?></td><td><?= e($q['service'] ?? 'General') ?></td><td><?= nice_date($q['created_at']) ?></td><td><?= status_badge($q['status']) ?></td>
                    <td class="actions"><a class="btn btn-ghost btn-sm" href="?view=<?= (int) $q['id'] ?>">Open</a><?= admin_delete_form((string) $q['id'], 'Delete', 'Delete this enquiry from ' . $q['name'] . '?') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($pager) ?>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
