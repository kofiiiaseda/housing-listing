<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'About Us';
$activePage = 'about';
$team = db()->query(
    'SELECT u.full_name, u.bio, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name IN ("admin","staff") ORDER BY u.id'
)->fetchAll();
$counts = db()->query(
    'SELECT c.name, COUNT(b.id) AS total
     FROM categories c
     LEFT JOIN services s ON s.category_id = c.id
     LEFT JOIN bookings b ON b.service_id = s.id AND b.status = "completed"
     WHERE c.type = "service"
     GROUP BY c.id, c.name ORDER BY total DESC'
)->fetchAll();
$values = [
    ['Rooted in Ghana', 'Our colours, patterns and stories come from Ghanaian heritage: kente, Adinkra symbols and the energy of Accra.'],
    ['Made by hand', 'Every painting, pot and print is made by our own artists, not outsourced or mass produced.'],
    ['Clear and honest', 'Fixed quotes, regular progress photos and deadlines we keep.'],
    ['Sharing skills', 'We train young creatives through weekend classes and paid internships.'],
];
$localNav = [
    'title' => 'About the studio',
    'links' => [['#story', 'Story'], ['#values', 'Values'], ['#team', 'Team']],
    'cta'   => [url('services.php'), 'Book'],
];
require __DIR__ . '/includes/header.php';
page_header('About us', tint('A creative home in East Legon.', 'East Legon', 'green'), 'Ronnie Daisy Studios brings painters, designers, photographers and makers together under one roof.', 'uploads/images/studio-interior.jpg', 'Inside the Ronnie Daisy Studios space in East Legon');
?>
<section class="band band-canvas" id="story">
    <div class="container split">
        <div>
            <p class="eyebrow reveal">Since 2026</p>
            <h2 class="headline reveal">Our <span class="tint-orange">story</span>.</h2>
            <p>Ronnie Daisy Studios was founded in 2026 by artist and designer Ronnie Daisy Mensah. After years of freelancing across Accra, she wanted one place where a business could get a logo, a mural, product photos and a set of handmade gifts from people who understand Ghanaian culture.</p>
            <p>Today our small team works with bakeries, schools, fashion labels, hotels and families. Our daisy logo stands for growth: eight petals for the eight creative skills we practise, around a kente-inspired centre.</p>
            <div class="mission-grid">
                <div class="mini-card"><h3>Mission</h3><p>To create beautiful, meaningful art and design that helps Ghanaian businesses and communities stand out.</p></div>
                <div class="mini-card"><h3>Vision</h3><p>To be West Africa's most trusted independent studio for heritage-inspired creative work.</p></div>
            </div>
        </div>
        <div class="about-media reveal" data-parallax="0.05">
            <img src="<?= url('uploads/images/painting.jpg') ?>" alt="Artist painting an Adinkra-inspired canvas" loading="lazy" width="1400" height="1050">
            <img src="<?= url('assets/img/daisy-animated.svg') ?>" alt="Animated daisy logo" class="about-badge" width="104" height="104">
        </div>
    </div>
</section>

<section class="band band-white" id="values">
    <div class="container">
        <p class="eyebrow reveal">What we value</p>
        <h2 class="headline reveal">Four ideas we <span class="tint-teal">live</span> by.</h2>
        <div class="value-grid">
            <?php $tones = ['green', 'blue', 'violet', 'orange']; foreach ($values as $i => [$title, $text]): ?>
                <div class="value reveal"><span class="value-num tint-<?= $tones[$i % 4] ?>"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="band band-canvas" id="team">
    <div class="container">
        <p class="eyebrow reveal">The people</p>
        <h2 class="headline reveal">Meet the <span class="tint-blue">team</span>.</h2>
        <div class="split top">
            <div class="team-grid">
                <?php foreach ($team as $member): ?>
                    <div class="team-card reveal">
                        <div class="avatar-initials"><?= e(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', $member['full_name']), 0, 2)))) ?></div>
                        <div><h3><?= e($member['full_name']) ?></h3><p class="meta"><?= e(ucfirst($member['role'])) ?></p><p><?= e($member['bio']) ?></p></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="table-wrap reveal">
                <h3 class="table-title">Completed projects by area</h3>
                <table class="data-table">
                    <thead><tr><th>Service area</th><th>Completed</th></tr></thead>
                    <tbody>
                    <?php foreach ($counts as $row): ?>
                        <tr><td><?= e($row['name']) ?></td><td><?= (int) $row['total'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <a class="banner-cta reveal" href="<?= url('contact.php') ?>"><img src="<?= url('uploads/media/banner-open-studio.png') ?>" alt="Open studio days every Saturday at Ronnie Daisy Studios" width="1600" height="500" loading="lazy"></a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
