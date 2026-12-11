<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Contact Us';
$activePage = 'contact';
$user = current_user();
$services = db()->query('SELECT id, title FROM services WHERE status = "published" ORDER BY title')->fetchAll();
$errors = [];

if (is_post()) {
    verify_csrf();
    $data = [
        'name'       => input('name'),
        'email'      => input('email'),
        'phone'      => input('phone'),
        'service_id' => input('service_id'),
        'subject'    => input('subject'),
        'message'    => input('message'),
    ];
    if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 100) {
        $errors['name'] = 'Please enter your full name.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($data['phone'] !== '' && !preg_match('/^\+?[0-9 ]{9,15}$/', $data['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }
    if (mb_strlen($data['subject']) < 3) {
        $errors['subject'] = 'Please enter a subject.';
    }
    if (mb_strlen($data['message']) < 10 || mb_strlen($data['message']) > 2000) {
        $errors['message'] = 'Your message must be between 10 and 2000 characters.';
    }
    $serviceId = ctype_digit($data['service_id']) ? (int) $data['service_id'] : null;
    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO enquiries (user_id, service_id, name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$user['id'] ?? null, $serviceId, $data['name'], $data['email'], $data['phone'] ?: null, $data['subject'], $data['message']]);
        flash('success', 'Thank you, ' . $data['name'] . '. Your message was sent and we will reply within one working day.');
        redirect('contact.php');
    }
}
$selectedService = $_POST['service_id'] ?? query_param('service');
require __DIR__ . '/includes/header.php';
?>
<?php page_header('Contact us', tint('Let\'s create something together.', 'together', 'green'), 'Tell us about your idea and we will send a clear quote.'); ?>
<section class="band band-canvas tight-top">
    <div class="container contact-grid">
        <form method="post" class="form-card" novalidate data-validate>
            <h2 class="sub-title">Send an enquiry</h2>
            <?= csrf_field() ?>
            <div class="form-row">
                <label class="field"><span>Full name *</span><input type="text" name="name" required minlength="2" maxlength="100" value="<?= old('name', $user['full_name'] ?? '') ?>">
                    <?php if (isset($errors['name'])): ?><small class="error"><?= e($errors['name']) ?></small><?php endif; ?></label>
                <label class="field"><span>Email *</span><input type="email" name="email" required value="<?= old('email', $user['email'] ?? '') ?>">
                    <?php if (isset($errors['email'])): ?><small class="error"><?= e($errors['email']) ?></small><?php endif; ?></label>
            </div>
            <div class="form-row">
                <label class="field"><span>Phone</span><input type="tel" name="phone" pattern="\+?[0-9 ]{9,15}" value="<?= old('phone', $user['phone'] ?? '') ?>">
                    <?php if (isset($errors['phone'])): ?><small class="error"><?= e($errors['phone']) ?></small><?php endif; ?></label>
                <label class="field"><span>Service</span>
                    <select name="service_id">
                        <option value="">General enquiry</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"<?= (string) $selectedService === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['title']) ?></option>
                        <?php endforeach; ?>
                    </select></label>
            </div>
            <label class="field"><span>Subject *</span><input type="text" name="subject" required minlength="3" maxlength="150" value="<?= old('subject') ?>">
                <?php if (isset($errors['subject'])): ?><small class="error"><?= e($errors['subject']) ?></small><?php endif; ?></label>
            <label class="field"><span>Message *</span><textarea name="message" rows="6" required minlength="10" maxlength="2000" data-counter><?= old('message') ?></textarea>
                <?php if (isset($errors['message'])): ?><small class="error"><?= e($errors['message']) ?></small><?php endif; ?></label>
            <button class="btn btn-primary" type="submit">Send message</button>
        </form>
        <aside class="contact-info">
            <div class="side-card">
                <h2 class="side-title">Visit the studio</h2>
                <table class="info-table">
                    <tbody>
                        <tr><th scope="row">Address</th><td><?= e(setting('address')) ?></td></tr>
                        <tr><th scope="row">Hours</th><td><?= e(setting('opening_hours')) ?></td></tr>
                        <tr><th scope="row">Phone</th><td><a href="tel:<?= e(str_replace(' ', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></td></tr>
                        <tr><th scope="row">Email</th><td><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></td></tr>
                    </tbody>
                </table>
            </div>
            <img src="<?= url('uploads/media/flyer.png') ?>" alt="Ronnie Daisy Studios flyer" class="flyer-thumb" loading="lazy">
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
