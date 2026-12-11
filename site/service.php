<?php
require __DIR__ . '/includes/bootstrap.php';
$activePage = 'services';

$stmt = db()->prepare(
    'SELECT s.*, c.name AS category, c.slug AS category_slug
     FROM services s JOIN categories c ON c.id = s.category_id
     WHERE s.slug = ? AND s.status = "published"'
);
$stmt->execute([query_param('slug')]);
$service = $stmt->fetch();
if (!$service) {
    http_response_code(404);
    $pageTitle = 'Service not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="band band-canvas"><div class="container empty-state"><h1>Service not found</h1><p>The service you are looking for does not exist.</p><a class="btn btn-primary" href="' . url('services.php') . '">Back to services</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
if (is_post()) {
    verify_csrf();
    $user = require_login();
    $date = input('preferred_date');
    $notes = input('notes');
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        $errors['preferred_date'] = 'Please choose a valid date.';
    } elseif ($date <= date('Y-m-d')) {
        $errors['preferred_date'] = 'Please choose a date after today.';
    }
    if (mb_strlen($notes) > 500) {
        $errors['notes'] = 'Notes must be 500 characters or fewer.';
    }
    if (!$errors) {
        $insert = db()->prepare('INSERT INTO bookings (user_id, service_id, preferred_date, notes, amount) VALUES (?, ?, ?, ?, ?)');
        $insert->execute([$user['id'], $service['id'], $date, $notes ?: null, $service['price_from']]);
        log_activity((int) $user['id'], 'booking', 'Booked ' . $service['title']);
        flash('success', 'Thank you! Your booking for ' . $service['title'] . ' was received. We will confirm within one working day.');
        redirect('profile.php#bookings');
    }
}

$related = db()->prepare('SELECT title, slug, image, price_from FROM services WHERE category_id = ? AND id <> ? AND status = "published" LIMIT 3');
$related->execute([$service['category_id'], $service['id']]);
$related = $related->fetchAll();

$reviews = db()->prepare('SELECT client_name, client_title, content, rating FROM testimonials WHERE service_id = ? AND is_approved = 1');
$reviews->execute([$service['id']]);
$reviews = $reviews->fetchAll();

$pageTitle = $service['title'];
$metaDescription = $service['summary'];
$user = current_user();
$localNav = [
    'title' => $service['title'],
    'links' => [['#overview', 'Overview'], ['#details', 'Details']],
    'cta'   => ['#book', 'Book'],
];
if ($reviews) {
    $localNav['links'][] = ['#reviews', 'Reviews'];
}
if ($related) {
    $localNav['links'][] = ['#related', 'Related'];
}
require __DIR__ . '/includes/header.php';
?>
<section class="band band-white page-header" id="overview">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('services.php') ?>">Services</a> / <span><?= e($service['title']) ?></span></nav>
        <p class="eyebrow reveal"><?= e($service['category']) ?></p>
        <h1 class="headline reveal"><?= tint_last($service['title'], 'green') ?></h1>
        <p class="lead reveal"><?= e($service['summary']) ?></p>
    </div>
</section>
<section class="band band-canvas tight-top" id="details">
    <div class="container">
        <div class="detail-grid">
            <div>
                <img class="detail-img" src="<?= url($service['image'] ?: 'uploads/images/branding.jpg') ?>" alt="<?= e($service['title']) ?>" width="1400" height="1050">
                <div class="detail-copy">
                    <h2 class="sub-title">About this service</h2>
                    <p><?= nl2br(e($service['description'])) ?></p>
                    <table class="data-table spec-table">
                        <tbody>
                            <tr><th scope="row">Starting price</th><td><?= money($service['price_from']) ?></td></tr>
                            <tr><th scope="row">Typical duration</th><td><?= e($service['duration']) ?></td></tr>
                            <tr><th scope="row">Category</th><td><a href="<?= url('services.php?category=' . urlencode($service['category_slug'])) ?>"><?= e($service['category']) ?></a></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <aside class="booking-card" id="book">
                <h2 class="sub-title">Book this service</h2>
                <p class="buy-price">Starting from</p>
                <p class="price-big"><?= money($service['price_from']) ?></p>
                <?php if ($user): ?>
                    <form method="post" novalidate data-validate>
                        <?= csrf_field() ?>
                        <label class="field"><span>Preferred start date</span>
                            <input type="date" name="preferred_date" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= old('preferred_date') ?>">
                            <?php if (isset($errors['preferred_date'])): ?><small class="error"><?= e($errors['preferred_date']) ?></small><?php endif; ?>
                        </label>
                        <label class="field"><span>Notes (optional)</span>
                            <textarea name="notes" rows="4" maxlength="500" data-counter placeholder="Tell us about your project"><?= old('notes') ?></textarea>
                            <?php if (isset($errors['notes'])): ?><small class="error"><?= e($errors['notes']) ?></small><?php endif; ?>
                        </label>
                        <button class="btn btn-primary btn-block" type="submit" data-confirm="Send a booking request for <?= e($service['title']) ?>?">Request booking</button>
                    </form>
                <?php else: ?>
                    <p>Please log in or create a free account to book this service.</p>
                    <a class="btn btn-primary btn-block" href="<?= url('login.php') ?>">Log in to book</a>
                    <a class="btn btn-secondary btn-block" href="<?= url('register.php') ?>">Create an account</a>
                <?php endif; ?>
                <p class="small">Have a question first? <a href="<?= url('contact.php?service=' . (int) $service['id']) ?>">Send us an enquiry</a>.</p>
            </aside>
        </div>

        <?php if ($reviews): ?>
            <div id="reviews" class="sub-section">
            <p class="eyebrow reveal">Kind words</p>
            <h2 class="headline reveal">Client <span class="tint-blue">reviews</span>.</h2>
            <div class="testimonial-grid">
                <?php foreach ($reviews as $t): ?>
                    <figure class="testimonial">
                        <div class="stars" aria-label="<?= (int) $t['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $t['rating']) . str_repeat('☆', 5 - (int) $t['rating']) ?></div>
                        <blockquote><?= e($t['content']) ?></blockquote>
                        <figcaption><strong><?= e($t['client_name']) ?></strong><span><?= e($t['client_title']) ?></span></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            </div>
        <?php endif; ?>

        <?php if ($related): ?>
            <div id="related" class="sub-section">
            <p class="eyebrow reveal">Keep exploring</p>
            <h2 class="headline reveal">Related <span class="tint-violet">services</span>.</h2>
            <div class="card-grid three">
                <?php foreach ($related as $r): ?>
                    <article class="card">
                        <img src="<?= url($r['image'] ?: 'uploads/images/branding.jpg') ?>" alt="" class="card-img" loading="lazy">
                        <div class="card-body"><h3><?= e($r['title']) ?></h3><p class="price">From <?= money($r['price_from']) ?></p><a class="link-arrow" href="<?= url('service.php?slug=' . urlencode($r['slug'])) ?>">View details<span class="sr-only"> for <?= e($r['title']) ?></span></a></div>
                    </article>
                <?php endforeach; ?>
            </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
