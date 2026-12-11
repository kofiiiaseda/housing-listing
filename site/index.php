<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Home';
$activePage = 'home';

$featured = db()->query(
    'SELECT s.title, s.slug, s.summary, s.price_from, s.image, c.name AS category
     FROM services s JOIN categories c ON c.id = s.category_id
     WHERE s.status = "published" AND s.is_featured = 1
     ORDER BY s.id LIMIT 4'
)->fetchAll();

$stats = db()->query(
    'SELECT
        (SELECT COUNT(*) FROM services WHERE status = "published") AS services,
        (SELECT COUNT(*) FROM bookings WHERE status = "completed") AS projects,
        (SELECT COUNT(*) FROM users WHERE role_id = 3) AS clients,
        (SELECT ROUND(AVG(rating), 1) FROM testimonials WHERE is_approved = 1) AS rating'
)->fetch();

$testimonials = db()->query(
    'SELECT t.client_name, t.client_title, t.content, t.rating, s.title AS service
     FROM testimonials t LEFT JOIN services s ON s.id = t.service_id
     WHERE t.is_approved = 1 ORDER BY t.created_at DESC LIMIT 3'
)->fetchAll();

$posts = db()->query(
    'SELECT p.title, p.slug, p.excerpt, p.cover_image, p.published_at, c.name AS category
     FROM posts p JOIN categories c ON c.id = p.category_id
     WHERE p.status = "published" ORDER BY p.published_at DESC LIMIT 3'
)->fetchAll();

$gallery = db()->query(
    'SELECT title, description, file_path FROM media WHERE media_type = "image" AND file_path LIKE "uploads/images/%" ORDER BY id LIMIT 6'
)->fetchAll();

$minPrice = (float) db()->query('SELECT MIN(price_from) FROM services WHERE status = "published"')->fetchColumn();

$closer = [
    ['Brand identity', 'uploads/images/branding.jpg', 'Logos, colour palettes, stationery and packaging that feel at home in Accra and look sharp anywhere.', 'graphic-design'],
    ['Murals', 'uploads/images/mural.jpg', 'Large walls painted by hand with weather-resistant paints for schools, shops, hotels and offices.', 'fine-art'],
    ['Fine art', 'uploads/images/painting.jpg', 'Commissioned paintings inspired by kente, Adinkra symbols and everyday life in Ghana.', 'fine-art'],
    ['Ceramics', 'uploads/images/ceramics.jpg', 'Hand-thrown terracotta vases, bowls and gifts made on the wheel in our studio.', 'craft-ceramics'],
    ['Photography', 'uploads/images/photography.jpg', 'Product shoots, portraits and event coverage with a full lighting studio.', 'photography'],
    ['Weekend classes', 'uploads/images/workshop.jpg', 'Small friendly classes in painting, screen printing and digital art for all ages.', 'training'],
];

$localNav = [
    'title' => 'Ronnie Daisy Studios',
    'links' => [['#highlights', 'Highlights'], ['#closer-look', 'Closer look'], ['#watch', 'Watch'], ['#work', 'Work'], ['#reviews', 'Reviews']],
    'cta'   => [url('services.php'), 'Book'],
];
require __DIR__ . '/includes/header.php';
?>
<section class="band band-white home-hero" id="top">
    <div class="container">
        <div class="hero-head">
            <div class="hero-copy">
                <p class="eyebrow reveal"><img src="<?= url('assets/img/rds-mark.svg') ?>" alt="" width="18" height="18"> Ronnie Daisy Studios</p>
                <h1 class="display reveal">Art and design that <span class="tint-green">grows</span> with Ghana.</h1>
            </div>
            <div class="buy-stack reveal">
                <p class="buy-price">Services from <?= money($minPrice) ?></p>
                <div class="buy-actions">
                    <a class="btn btn-primary" href="<?= url('services.php') ?>">Book a service</a>
                    <a class="link-arrow" href="<?= url('contact.php') ?>">Start a project</a>
                </div>
            </div>
        </div>
        <div class="hero-cluster" data-hero-cluster>
            <img class="hc-main" src="<?= url('uploads/images/mural.jpg') ?>" alt="Faces of Jamestown mural painted by the studio in Accra" width="1400" height="1050">
            <img class="hc-left" src="<?= url('uploads/images/painting.jpg') ?>" alt="Artist painting an Adinkra-inspired canvas" width="1400" height="1050" data-parallax="0.08">
            <img class="hc-right" src="<?= url('uploads/images/ceramics.jpg') ?>" alt="Potter shaping a terracotta vase" width="1400" height="1050" data-parallax="0.16">
        </div>
        <div class="hero-foot">
            <p class="hero-note reveal">Branding, fine art, murals, photography and ceramics, made by hand in our studio in East Legon, Accra.</p>
            <dl class="stat-strip">
                <div><dt>Creative services</dt><dd data-count="<?= (int) $stats['services'] ?>"><?= (int) $stats['services'] ?></dd></div>
                <div><dt>Projects delivered</dt><dd data-count="<?= (int) $stats['projects'] ?>"><?= (int) $stats['projects'] ?></dd></div>
                <div><dt>Registered clients</dt><dd data-count="<?= (int) $stats['clients'] ?>"><?= (int) $stats['clients'] ?></dd></div>
                <div><dt>Average rating</dt><dd><?= e((string) $stats['rating']) ?>/5</dd></div>
            </dl>
        </div>
    </div>
</section>

<section class="band band-canvas" id="highlights">
    <div class="container">
        <p class="eyebrow reveal">What we do</p>
        <h2 class="headline reveal">Get the <span class="tint-blue">highlights</span>.</h2>
    </div>
    <div class="carousel" data-carousel data-autoplay>
        <ul class="carousel-track" tabindex="0" aria-label="Featured services, scroll sideways">
            <?php foreach ($featured as $i => $s): ?>
                <li class="carousel-item" id="hl-<?= $i + 1 ?>">
                    <article class="feature-card">
                        <img src="<?= url($s['image']) ?>" alt="<?= e($s['title']) ?>" loading="lazy" width="1400" height="1050">
                        <div class="feature-caption">
                            <p class="eyebrow"><?= e($s['category']) ?></p>
                            <h3><?= e($s['title']) ?></h3>
                            <p><?= e($s['summary']) ?></p>
                            <p class="feature-price">From <?= money($s['price_from']) ?></p>
                            <a class="link-arrow" href="<?= url('service.php?slug=' . urlencode($s['slug'])) ?>">View details<span class="sr-only"> for <?= e($s['title']) ?></span></a>
                        </div>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="container carousel-controls">
            <div class="dots-pill" role="group" aria-label="Choose a highlight">
                <?php foreach ($featured as $i => $s): ?>
                    <a class="dot<?= $i === 0 ? ' active' : '' ?>" href="#hl-<?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><span class="sr-only">Show <?= e($s['title']) ?></span></a>
                <?php endforeach; ?>
            </div>
            <button type="button" class="play-btn" data-carousel-play hidden aria-label="Play highlights"><span class="icon-play" aria-hidden="true"></span></button>
        </div>
    </div>
</section>

<section class="band band-white" id="closer-look">
    <div class="container">
        <p class="eyebrow reveal">Our craft</p>
        <h2 class="headline reveal">Take a <span class="tint-violet">closer</span> look.</h2>
        <div class="closer" data-closer>
            <div class="closer-list">
                <?php foreach ($closer as $i => [$title, $img, $text, $slug]): ?>
                    <details class="disclosure" name="closer-look" data-image="<?= url($img) ?>" data-alt="<?= e($title) ?> at Ronnie Daisy Studios"<?= $i === 0 ? ' open' : '' ?>>
                        <summary><span class="plus" aria-hidden="true"></span><?= e($title) ?></summary>
                        <div class="disclosure-body">
                            <p><?= e($text) ?></p>
                            <a class="link-arrow" href="<?= url('services.php?category=' . $slug) ?>">See <?= e(strtolower($title)) ?> services</a>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
            <figure class="closer-figure">
                <img src="<?= url($closer[0][1]) ?>" alt="<?= e($closer[0][0]) ?> at Ronnie Daisy Studios" width="1400" height="1050" data-closer-image>
            </figure>
        </div>
    </div>
</section>

<section class="band band-canvas" id="watch">
    <div class="container split">
        <div class="video-frame reveal" data-parallax="0.04">
            <video controls preload="metadata" poster="<?= url('uploads/media/video-poster.jpg') ?>">
                <source src="<?= url('uploads/media/promo-video.mp4') ?>" type="video/mp4">
                Your browser does not support video.
            </video>
        </div>
        <div>
            <p class="eyebrow reveal">Watch and listen</p>
            <h2 class="headline reveal">See the studio in <span class="tint-teal">45</span> seconds.</h2>
            <p>Our promotional video and radio advert introduce the team, our work and how to book. Both were made in-house for this website.</p>
            <div class="audio-card">
                <img src="<?= url('assets/img/daisy-animated.svg') ?>" alt="Animated Ronnie Daisy Studios daisy mark" width="64" height="64">
                <div>
                    <h3>Radio advert</h3>
                    <audio controls preload="none" src="<?= url('uploads/media/audio-ad.mp3') ?>">Your browser does not support audio.</audio>
                </div>
            </div>
            <p><a class="btn btn-secondary" href="<?= url('uploads/media/flyer.pdf') ?>" download>Download our flyer (PDF)</a></p>
        </div>
    </div>
</section>

<section class="band band-white" id="work">
    <div class="container">
        <p class="eyebrow reveal">Recent work</p>
        <h2 class="headline reveal">Made by <span class="tint-orange">hand</span> in Accra.</h2>
    </div>
    <div class="carousel" data-carousel>
        <ul class="carousel-track small-track" tabindex="0" aria-label="Recent work, scroll sideways">
            <?php foreach ($gallery as $i => $g): ?>
                <li class="carousel-item" id="work-<?= $i + 1 ?>">
                    <article class="tile-card">
                        <a href="<?= url($g['file_path']) ?>" data-lightbox data-caption="<?= e($g['title']) ?>">
                            <img src="<?= url($g['file_path']) ?>" alt="<?= e($g['title']) ?>" loading="lazy" width="600" height="600">
                        </a>
                        <h3><?= e($g['title']) ?></h3>
                        <p><?= e($g['description']) ?></p>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="container carousel-controls">
            <div class="dots-pill arrows" data-carousel-arrows hidden>
                <button type="button" data-carousel-prev aria-label="Previous work">‹</button>
                <button type="button" data-carousel-next aria-label="Next work">›</button>
            </div>
            <a class="btn btn-secondary" href="<?= url('gallery.php') ?>">Open the gallery</a>
        </div>
    </div>
</section>

<section class="band band-canvas" id="reviews">
    <div class="container">
        <p class="eyebrow reveal">Kind words</p>
        <h2 class="headline reveal">What clients <span class="tint-green">say</span>.</h2>
        <div class="testimonial-grid">
            <?php foreach ($testimonials as $t): ?>
                <figure class="testimonial reveal">
                    <div class="stars" aria-label="<?= (int) $t['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $t['rating']) . str_repeat('☆', 5 - (int) $t['rating']) ?></div>
                    <blockquote><?= e($t['content']) ?></blockquote>
                    <figcaption><strong><?= e($t['client_name']) ?></strong><span><?= e($t['client_title']) ?></span></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="band band-white">
    <div class="container">
        <p class="eyebrow reveal">Studio news</p>
        <h2 class="headline reveal">Latest from the <span class="tint-blue">blog</span>.</h2>
        <div class="card-grid three">
            <?php foreach ($posts as $p): ?>
                <article class="card card-soft reveal">
                    <img src="<?= url($p['cover_image']) ?>" alt="" loading="lazy" class="card-img">
                    <div class="card-body">
                        <p class="eyebrow"><?= e($p['category']) ?></p>
                        <h3><a href="<?= url('post.php?slug=' . urlencode($p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
                        <p><?= e($p['excerpt']) ?></p>
                        <p class="meta"><?= nice_date($p['published_at']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <a class="banner-cta reveal" href="<?= url('services.php?category=training') ?>"><img src="<?= url('uploads/media/banner-workshops.png') ?>" alt="Weekend workshops at Ronnie Daisy Studios. Book a class today." width="1600" height="500" loading="lazy"></a>
    </div>
</section>

<section class="band band-canvas closing">
    <div class="container split">
        <figure class="closing-figure reveal" data-parallax="0.05"><img src="<?= url('uploads/images/studio-interior.jpg') ?>" alt="The team at work inside the Ronnie Daisy Studios space" loading="lazy" width="1400" height="788"></figure>
        <div>
            <p class="eyebrow reveal">Start a project</p>
            <h2 class="headline reveal">Let's make something <span class="tint-violet">unforgettable</span>.</h2>
            <p>Tell us about your idea and we will send a clear quote within one working day.</p>
            <div class="buy-actions">
                <a class="btn btn-primary" href="<?= url('contact.php') ?>">Contact the studio</a>
                <a class="link-arrow" href="<?= url('about.php') ?>">Meet the team</a>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
