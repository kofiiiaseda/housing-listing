<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Create an Account';
$activePage = 'register';
if (current_user()) {
    redirect('profile.php');
}
$errors = [];
if (is_post()) {
    verify_csrf();
    $name = input('full_name');
    $email = strtolower(input('email'));
    $phone = input('phone');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $errors['full_name'] = 'Please enter your full name (3 to 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $check = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $check->execute([$email]);
        if ((int) $check->fetchColumn() > 0) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }
    if ($phone !== '' && !preg_match('/^\+?[0-9 ]{9,15}$/', $phone)) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }
    if ($msg = validate_password((string) $password)) {
        $errors['password'] = $msg;
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'The passwords do not match.';
    }
    if (empty($_POST['terms'])) {
        $errors['terms'] = 'Please accept the terms to continue.';
    }
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO users (role_id, full_name, email, phone, password_hash) VALUES (3, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT)]);
        $id = (int) db()->lastInsertId();
        log_activity($id, 'register', 'New customer account');
        login_user(['id' => $id]);
        flash('success', 'Welcome to Ronnie Daisy Studios, ' . $name . '! Your account is ready.');
        redirect('profile.php');
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="band band-canvas auth-section">
    <div class="container auth-grid">
        <figure class="auth-art">
            <img src="<?= url('uploads/images/digital-art.jpg') ?>" alt="Digital artist working on a portrait" width="1400" height="1050">
            <figcaption><p class="eyebrow">Ronnie Daisy Studios</p><h2 class="sub-title">Join the studio</h2><p>Book services, track your projects and leave reviews from one simple account.</p></figcaption>
        </figure>
        <form method="post" class="form-card" novalidate data-validate>
            <h1 class="headline">Create an <span class="tint-violet">account</span>.</h1>
            <?= csrf_field() ?>
            <label class="field"><span>Full name *</span><input type="text" name="full_name" required minlength="3" maxlength="100" autocomplete="name" value="<?= old('full_name') ?>">
                <?php if (isset($errors['full_name'])): ?><small class="error"><?= e($errors['full_name']) ?></small><?php endif; ?></label>
            <label class="field"><span>Email *</span><input type="email" name="email" required autocomplete="email" value="<?= old('email') ?>">
                <?php if (isset($errors['email'])): ?><small class="error"><?= e($errors['email']) ?></small><?php endif; ?></label>
            <label class="field"><span>Phone</span><input type="tel" name="phone" pattern="\+?[0-9 ]{9,15}" autocomplete="tel" value="<?= old('phone') ?>">
                <?php if (isset($errors['phone'])): ?><small class="error"><?= e($errors['phone']) ?></small><?php endif; ?></label>
            <label class="field"><span>Password *</span>
                <span class="password-wrap"><input type="password" name="password" required minlength="8" autocomplete="new-password" data-strength><button type="button" class="toggle-password" aria-label="Show password">Show</button></span>
                <span class="strength" data-strength-meter><span></span></span>
                <small class="hint">At least 8 characters with an uppercase letter, a lowercase letter and a number.</small>
                <?php if (isset($errors['password'])): ?><small class="error"><?= e($errors['password']) ?></small><?php endif; ?></label>
            <label class="field"><span>Confirm password *</span>
                <span class="password-wrap"><input type="password" name="password_confirm" required data-match="password" autocomplete="new-password"><button type="button" class="toggle-password" aria-label="Show password">Show</button></span>
                <?php if (isset($errors['password_confirm'])): ?><small class="error"><?= e($errors['password_confirm']) ?></small><?php endif; ?></label>
            <label class="check"><input type="checkbox" name="terms" value="1" required<?= !empty($_POST['terms']) ? ' checked' : '' ?>> <span>I agree to the studio terms and privacy policy.</span></label>
            <?php if (isset($errors['terms'])): ?><small class="error"><?= e($errors['terms']) ?></small><?php endif; ?>
            <button class="btn btn-primary btn-block" type="submit">Create account</button>
            <p class="small center">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
