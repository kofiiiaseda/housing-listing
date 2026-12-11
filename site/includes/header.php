<?php
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$localNav = $localNav ?? null;
$navItems = [
    'home'     => ['index.php', 'Home'],
    'about'    => ['about.php', 'About'],
    'services' => ['services.php', 'Services'],
    'gallery'  => ['gallery.php', 'Gallery'],
    'blog'     => ['blog.php', 'News'],
    'faq'      => ['faq.php', 'FAQ'],
    'contact'  => ['contact.php', 'Contact'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($metaDescription ?? 'Ronnie Daisy Studios is an art and design studio in Accra, Ghana offering branding, fine art, murals, photography, ceramics and creative classes.') ?>">
    <title><?= e($pageTitle) ?> | <?= e(setting('site_name', APP_NAME)) ?></title>
    <link rel="icon" href="<?= url('assets/img/favicon.ico') ?>">
    <link rel="preload" href="<?= url('assets/fonts/Inter.ttf') ?>" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="<?= url('assets/css/style.css?v=2') ?>">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="utility-bar">
    <p>Weekend art classes are now booking in East Legon. <a href="<?= url('services.php?category=training') ?>">Book a class ›</a></p>
</div>
<header class="site-header<?= $localNav ? ' has-local' : '' ?>">
    <div class="nav-inner">
        <a class="brand" href="<?= url('index.php') ?>" aria-label="<?= e(APP_NAME) ?> home">
            <img src="<?= url('assets/img/rds-mark.svg') ?>" alt="" width="28" height="28" class="brand-mark">
            <span class="brand-name">Ronnie Daisy <span>Studios</span></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="nav-toggle-bar"></span><span class="sr-only">Open menu</span>
        </button>
        <nav class="site-nav" id="site-nav" aria-label="Main">
            <ul class="nav-links">
                <?php foreach ($navItems as $key => [$href, $label]): ?>
                    <li><a href="<?= url($href) ?>"<?= $activePage === $key ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <div class="nav-actions">
                <form class="nav-search" method="get" action="<?= url('services.php') ?>" role="search">
                    <label class="sr-only" for="nav-search-input">Search services</label>
                    <svg aria-hidden="true" viewBox="0 0 16 16" width="14" height="14"><circle cx="7" cy="7" r="5.25" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3.5 3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                    <input id="nav-search-input" type="search" name="q" placeholder="Search services">
                </form>
                <?php if ($user): ?>
                    <?php if (in_array($user['role'], ['admin', 'staff'], true)): ?>
                        <a class="nav-pill" href="<?= url('admin/index.php') ?>">Dashboard</a>
                    <?php endif; ?>
                    <a class="nav-pill<?= $activePage === 'profile' ? ' active' : '' ?>" href="<?= url('profile.php') ?>"<?= $activePage === 'profile' ? ' aria-current="page"' : '' ?>>My Profile</a>
                    <form method="post" action="<?= url('logout.php') ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <button class="nav-pill" type="submit">Log Out</button>
                    </form>
                <?php else: ?>
                    <a class="nav-pill<?= $activePage === 'login' ? ' active' : '' ?>" href="<?= url('login.php') ?>">Log In</a>
                    <a class="nav-pill<?= $activePage === 'register' ? ' active' : '' ?>" href="<?= url('register.php') ?>">Register</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<?php if ($localNav): ?>
<nav class="local-nav" aria-label="<?= e($localNav['title']) ?> sections" data-local-nav>
    <div class="local-inner">
        <p class="local-title"><?= e($localNav['title']) ?></p>
        <ul class="local-links">
            <?php foreach ($localNav['links'] as [$href, $label]): ?>
                <li><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <a class="btn btn-primary btn-xs" href="<?= e($localNav['cta'][0]) ?>"><?= e($localNav['cta'][1]) ?></a>
    </div>
</nav>
<?php endif; ?>
<?php $flashes = get_flashes(); if ($flashes): ?>
<div class="container flash-stack">
    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="status"><span><?= e($f['message']) ?></span><button type="button" class="alert-close" aria-label="Dismiss">×</button></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<main id="main">
