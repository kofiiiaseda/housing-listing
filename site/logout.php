<?php
require __DIR__ . '/includes/bootstrap.php';
if (!is_post()) {
    redirect('index.php');
}
verify_csrf();
logout_user();
start_secure_session();
flash('success', 'You have been logged out.');
redirect('login.php');
