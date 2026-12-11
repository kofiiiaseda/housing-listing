<?php
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Log In';
$activePage = 'login';
if (current_user()) {
    redirect('profile.php');
}
$error = '';
if (is_post()) {
    verify_csrf();
    $email = strtolower(input('email'));
    $password = $_POST['password'] ?? '';
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'time' => time()];
    if (time() - $attempts['time'] > 900) {
        $attempts = ['count' => 0, 'time' => time()];
    }
    if ($attempts['count'] >= 5) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $stmt = db()->prepare('SELECT id, password_hash, status FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify((string) $password, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                $error = 'This account is suspended. Please contact the studio.';
            } else {
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
                unset($_SESSION['login_attempts']);
                login_user($user, !empty($_POST['remember']));
                $next = $_SESSION['after_login'] ?? '';
                unset($_SESSION['after_login']);
                flash('success', 'Welcome back!');
                if ($next !== '' && str_starts_with($next, BASE_URL . '/') && !str_contains($next, '//')) {
                    header('Location: ' . $next);
                    exit;
                }
                redirect(has_role('admin', 'staff') ? 'admin/index.php' : 'profile.php');
            }
        } else {
            $attempts['count']++;
            $_SESSION['login_attempts'] = $attempts;
            $error = 'The email or password is incorrect.';
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="band band-canvas auth-section">
    <div class="container auth-grid">
        <figure class="auth-art">
            <img src="<?= url('uploads/images/painting.jpg') ?>" alt="Artist painting an Adinkra-inspired canvas" width="1400" height="1050">
            <figcaption><p class="eyebrow">Ronnie Daisy Studios</p><h2 class="sub-title">Welcome back</h2><p>Log in to manage your bookings, profile and reviews.</p></figcaption>
        </figure>
        <form method="post" class="form-card" novalidate data-validate>
            <h1 class="headline">Log <span class="tint-green">in</span>.</h1>
            <?php if ($error): ?><div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div><?php endif; ?>
            <?= csrf_field() ?>
            <label class="field"><span>Email</span><input type="email" name="email" required autocomplete="username" value="<?= old('email') ?>"></label>
            <label class="field"><span>Password</span>
                <span class="password-wrap"><input type="password" name="password" required autocomplete="current-password"><button type="button" class="toggle-password" aria-label="Show password">Show</button></span></label>
            <label class="check"><input type="checkbox" name="remember" value="1"> <span>Remember me for 30 days</span></label>
            <button class="btn btn-primary btn-block" type="submit">Log in</button>
            <p class="small center">New here? <a href="<?= url('register.php') ?>">Create an account</a></p>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
