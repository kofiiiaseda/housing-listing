<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pageTitle = 'My Profile';
$activePage = 'profile';
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');

    if ($action === 'update_profile') {
        $name = input('full_name');
        $phone = input('phone');
        $bio = input('bio');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors['full_name'] = 'Please enter your full name (3 to 100 characters).';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9 ]{9,15}$/', $phone)) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if (mb_strlen($bio) > 500) {
            $errors['bio'] = 'Your bio must be 500 characters or fewer.';
        }
        $avatar = $user['avatar'];
        if (!$errors && !empty($_FILES['avatar']['name'])) {
            $upload = handle_upload('avatar', 'avatars', ['image']);
            if ($upload['ok']) {
                delete_upload($user['avatar']);
                $avatar = $upload['path'];
            } else {
                $errors['avatar'] = $upload['error'];
            }
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET full_name = ?, phone = ?, bio = ?, avatar = ? WHERE id = ?')
                ->execute([$name, $phone ?: null, $bio ?: null, $avatar, $user['id']]);
            log_activity((int) $user['id'], 'profile_update', 'Updated profile details');
            flash('success', 'Your profile was updated.');
            redirect('profile.php');
        }
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        if (!password_verify((string) $current, $user['password_hash'])) {
            $errors['current_password'] = 'Your current password is incorrect.';
        } elseif ($msg = validate_password((string) $new)) {
            $errors['new_password'] = $msg;
        } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'The new passwords do not match.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            db()->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$user['id']]);
            session_regenerate_id(true);
            log_activity((int) $user['id'], 'password_change', 'Changed password');
            flash('success', 'Your password was changed.');
            redirect('profile.php');
        }
    }

    if ($action === 'cancel_booking') {
        $stmt = db()->prepare('UPDATE bookings SET status = "cancelled" WHERE id = ? AND user_id = ? AND status = "pending"');
        $stmt->execute([(int) input('booking_id'), $user['id']]);
        flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Your booking was cancelled.' : 'That booking cannot be cancelled.');
        redirect('profile.php#bookings');
    }

    if ($action === 'add_testimonial') {
        $serviceId = (int) input('service_id');
        $rating = (int) input('rating');
        $content = input('content');
        $owns = db()->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ? AND service_id = ?');
        $owns->execute([$user['id'], $serviceId]);
        if ((int) $owns->fetchColumn() === 0) {
            $errors['testimonial'] = 'Please choose a service you have booked.';
        } elseif ($rating < 1 || $rating > 5) {
            $errors['testimonial'] = 'Please choose a rating from 1 to 5.';
        } elseif (mb_strlen($content) < 20 || mb_strlen($content) > 600) {
            $errors['testimonial'] = 'Your review must be between 20 and 600 characters.';
        }
        if (!$errors) {
            db()->prepare('INSERT INTO testimonials (user_id, service_id, client_name, client_title, content, rating) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$user['id'], $serviceId, $user['full_name'], 'Client', $content, $rating]);
            flash('success', 'Thank you for your review! It will appear on the site after approval.');
            redirect('profile.php#reviews');
        }
    }
}

$bookings = db()->prepare(
    'SELECT b.id, b.preferred_date, b.amount, b.status, b.created_at, s.title, s.slug
     FROM bookings b JOIN services s ON s.id = b.service_id WHERE b.user_id = ? ORDER BY b.created_at DESC'
);
$bookings->execute([$user['id']]);
$bookings = $bookings->fetchAll();

$enquiries = db()->prepare('SELECT subject, status, created_at FROM enquiries WHERE user_id = ? OR email = ? ORDER BY created_at DESC');
$enquiries->execute([$user['id'], $user['email']]);
$enquiries = $enquiries->fetchAll();

$summary = db()->prepare(
    'SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN status <> "cancelled" THEN amount END), 0) AS spent,
            SUM(status = "completed") AS completed FROM bookings WHERE user_id = ?'
);
$summary->execute([$user['id']]);
$summary = $summary->fetch();

$serviceOptions = db()->prepare('SELECT DISTINCT s.id, s.title FROM bookings b JOIN services s ON s.id = b.service_id WHERE b.user_id = ? ORDER BY s.title');
$serviceOptions->execute([$user['id']]);
$serviceOptions = $serviceOptions->fetchAll();
$tabByAction = ['update_profile' => 'details', 'change_password' => 'security', 'add_testimonial' => 'reviews'];
$activeTab = $errors ? ($tabByAction[input('action')] ?? 'details') : '';
require __DIR__ . '/includes/header.php';
?>
<section class="band band-canvas profile-band">
    <div class="container">
        <div class="profile-head">
            <?php if ($user['avatar']): ?>
                <img src="<?= url($user['avatar']) ?>" alt="Your profile photo" class="avatar-lg">
            <?php else: ?>
                <div class="avatar-initials avatar-lg"><?= e(mb_substr($user['full_name'], 0, 1)) ?></div>
            <?php endif; ?>
            <div>
                <p class="eyebrow">My profile</p>
                <h1 class="headline"><?= tint_last($user['full_name'], 'blue') ?></h1>
                <p class="meta"><?= e($user['email']) ?> · <?= e(ucfirst($user['role'])) ?> · Member since <?= nice_date($user['created_at']) ?></p>
            </div>
        </div>
        <div class="stat-row">
            <div class="mini-stat"><strong><?= (int) $summary['total'] ?></strong><span>Bookings</span></div>
            <div class="mini-stat"><strong><?= (int) $summary['completed'] ?></strong><span>Completed</span></div>
            <div class="mini-stat"><strong><?= money($summary['spent']) ?></strong><span>Total value</span></div>
            <div class="mini-stat"><strong><?= count($enquiries) ?></strong><span>Enquiries</span></div>
        </div>

        <div class="tabs" data-tabs data-initial="<?= e($activeTab) ?>">
            <div class="tab-list" role="tablist">
                <button type="button" role="tab" aria-selected="true" data-tab="details">Profile details</button>
                <button type="button" role="tab" aria-selected="false" data-tab="bookings">My bookings</button>
                <button type="button" role="tab" aria-selected="false" data-tab="reviews">Reviews</button>
                <button type="button" role="tab" aria-selected="false" data-tab="security">Password</button>
            </div>

            <div class="tab-panel" data-panel="details" role="tabpanel">
                <form method="post" enctype="multipart/form-data" class="form-card" novalidate data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-row">
                        <label class="field"><span>Full name</span><input type="text" name="full_name" required minlength="3" maxlength="100" value="<?= old('full_name', $user['full_name']) ?>">
                            <?php if (isset($errors['full_name'])): ?><small class="error"><?= e($errors['full_name']) ?></small><?php endif; ?></label>
                        <label class="field"><span>Phone</span><input type="tel" name="phone" pattern="\+?[0-9 ]{9,15}" value="<?= old('phone', $user['phone'] ?? '') ?>">
                            <?php if (isset($errors['phone'])): ?><small class="error"><?= e($errors['phone']) ?></small><?php endif; ?></label>
                    </div>
                    <label class="field"><span>Short bio</span><textarea name="bio" rows="3" maxlength="500" data-counter><?= old('bio', $user['bio'] ?? '') ?></textarea>
                        <?php if (isset($errors['bio'])): ?><small class="error"><?= e($errors['bio']) ?></small><?php endif; ?></label>
                    <label class="field"><span>Profile photo (JPG, PNG or WebP, up to 8 MB)</span><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-preview="avatar-preview">
                        <?php if (isset($errors['avatar'])): ?><small class="error"><?= e($errors['avatar']) ?></small><?php endif; ?></label>
                    <img id="avatar-preview" class="upload-preview" alt="" hidden>
                    <button class="btn btn-primary" type="submit">Save changes</button>
                </form>
            </div>

            <div class="tab-panel" data-panel="bookings" role="tabpanel" id="bookings" hidden>
                <?php if (!$bookings): ?>
                    <div class="empty-state"><h2>No bookings yet</h2><p>Browse our services and book your first project.</p><a class="btn btn-primary" href="<?= url('services.php') ?>">Browse services</a></div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>Service</th><th>Preferred date</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>
                            <?php foreach ($bookings as $b): ?>
                                <tr>
                                    <td><a href="<?= url('service.php?slug=' . urlencode($b['slug'])) ?>"><?= e($b['title']) ?></a></td>
                                    <td><?= nice_date($b['preferred_date']) ?></td>
                                    <td><?= money($b['amount']) ?></td>
                                    <td><span class="badge badge-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span></td>
                                    <td>
                                        <?php if ($b['status'] === 'pending'): ?>
                                            <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="cancel_booking"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><button class="btn btn-danger btn-sm" type="submit" data-confirm="Cancel this booking?">Cancel</button></form>
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <?php if ($enquiries): ?>
                    <h2 class="sub-title mt">My enquiries</h2>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>Subject</th><th>Sent</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($enquiries as $q): ?>
                                <tr><td><?= e($q['subject']) ?></td><td><?= nice_date($q['created_at']) ?></td><td><span class="badge badge-<?= e($q['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $q['status']))) ?></span></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-panel" data-panel="reviews" role="tabpanel" id="reviews" hidden>
                <?php if (!$serviceOptions): ?>
                    <div class="empty-state"><h2>Book a service first</h2><p>You can review any service you have booked with us.</p></div>
                <?php else: ?>
                    <form method="post" class="form-card" novalidate data-validate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_testimonial">
                        <?php if (isset($errors['testimonial'])): ?><div class="alert alert-error"><span><?= e($errors['testimonial']) ?></span></div><?php endif; ?>
                        <div class="form-row">
                            <label class="field"><span>Service</span><select name="service_id" required>
                                <?php foreach ($serviceOptions as $o): ?><option value="<?= (int) $o['id'] ?>"><?= e($o['title']) ?></option><?php endforeach; ?>
                            </select></label>
                            <label class="field"><span>Rating</span><select name="rating" required>
                                <?php for ($r = 5; $r >= 1; $r--): ?><option value="<?= $r ?>"><?= $r ?> star<?= $r > 1 ? 's' : '' ?></option><?php endfor; ?>
                            </select></label>
                        </div>
                        <label class="field"><span>Your review</span><textarea name="content" rows="4" required minlength="20" maxlength="600" data-counter><?= old('content') ?></textarea></label>
                        <button class="btn btn-primary" type="submit">Submit review</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="tab-panel" data-panel="security" role="tabpanel" hidden>
                <form method="post" class="form-card" novalidate data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">
                    <label class="field"><span>Current password</span><span class="password-wrap"><input type="password" name="current_password" required autocomplete="current-password"><button type="button" class="toggle-password" aria-label="Show password">Show</button></span>
                        <?php if (isset($errors['current_password'])): ?><small class="error"><?= e($errors['current_password']) ?></small><?php endif; ?></label>
                    <label class="field"><span>New password</span><span class="password-wrap"><input type="password" name="new_password" required minlength="8" autocomplete="new-password" data-strength><button type="button" class="toggle-password" aria-label="Show password">Show</button></span>
                        <span class="strength" data-strength-meter><span></span></span>
                        <?php if (isset($errors['new_password'])): ?><small class="error"><?= e($errors['new_password']) ?></small><?php endif; ?></label>
                    <label class="field"><span>Confirm new password</span><span class="password-wrap"><input type="password" name="confirm_password" required data-match="new_password" autocomplete="new-password"><button type="button" class="toggle-password" aria-label="Show password">Show</button></span>
                        <?php if (isset($errors['confirm_password'])): ?><small class="error"><?= e($errors['confirm_password']) ?></small><?php endif; ?></label>
                    <button class="btn btn-primary" type="submit">Change password</button>
                </form>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
