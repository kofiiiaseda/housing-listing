<?php
if (!isset($admin)) {
    http_response_code(404);
    exit;
}
$adminPage = $adminPage ?? '';
$menu = [
    'dashboard'    => ['index.php', 'Dashboard', false],
    'bookings'     => ['bookings.php', 'Bookings', false],
    'enquiries'    => ['enquiries.php', 'Enquiries', false],
    'services'     => ['services.php', 'Services', false],
    'categories'   => ['categories.php', 'Categories', true],
    'media'        => ['media.php', 'Media library', false],
    'posts'        => ['posts.php', 'News', false],
    'testimonials' => ['testimonials.php', 'Testimonials', false],
    'faqs'         => ['faqs.php', 'FAQs', false],
    'users'        => ['users.php', 'Users', true],
    'reports'      => ['reports.php', 'Reports', false],
    'settings'     => ['settings.php', 'Settings', true],
];
$newEnquiries = (int) db()->query('SELECT COUNT(*) FROM enquiries WHERE status = "new"')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle ?? 'Dashboard') ?> | Admin | <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= url('assets/img/favicon.ico') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css?v=2') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css?v=2') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="admin-brand" href="<?= url('admin/index.php') ?>">
            <img src="<?= url('assets/img/rds-mark.svg') ?>" alt="" width="28" height="28">
            <span><strong>Ronnie Daisy</strong><small>Studio admin</small></span>
        </a>
        <nav aria-label="Admin">
            <ul>
                <?php foreach ($menu as $key => [$href, $label, $adminOnly]): ?>
                    <?php if ($adminOnly && !has_role('admin')) continue; ?>
                    <li><a href="<?= url('admin/' . $href) ?>"<?= $adminPage === $key ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?><?php if ($key === 'enquiries' && $newEnquiries > 0): ?><span class="count"><?= $newEnquiries ?></span><?php endif; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <a class="admin-back" href="<?= url('index.php') ?>">View website ›</a>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <button type="button" class="admin-menu-btn" data-admin-menu aria-controls="admin-sidebar" aria-expanded="false">Menu</button>
            <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
            <div class="admin-user">
                <span class="admin-user-name"><?= e($admin['full_name']) ?> <small><?= e(ucfirst($admin['role'])) ?></small></span>
                <form method="post" action="<?= url('logout.php') ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-secondary btn-sm" type="submit">Log out</button></form>
            </div>
        </header>
        <?php foreach (get_flashes() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" role="status"><span><?= e($f['message']) ?></span><button type="button" class="alert-close" aria-label="Dismiss">×</button></div>
        <?php endforeach; ?>
        <div class="admin-content">
