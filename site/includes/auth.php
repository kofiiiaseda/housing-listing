<?php
declare(strict_types=1);

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('RDS_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();

    $timeout = 60 * 60;
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $timeout) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'][] = ['type' => 'info', 'message' => 'Your session timed out. Please log in again.'];
    }
    $_SESSION['last_activity'] = time();
}

function current_user(): ?array
{
    static $cache = ['id' => null, 'user' => null];
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id === 0) {
        return null;
    }
    if ($cache['id'] === $id) {
        return $cache['user'];
    }
    $stmt = db()->prepare(
        'SELECT u.*, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.status = "active"'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch() ?: null;
    if ($user === null) {
        unset($_SESSION['user_id']);
        return null;
    }
    $cache = ['id' => $id, 'user' => $user];
    return $user;
}

function login_user(array $user, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['last_activity'] = time();
    db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);
    if ($remember) {
        issue_remember_cookie((int) $user['id']);
    }
    log_activity((int) $user['id'], 'login', 'User logged in');
}

function issue_remember_cookie(int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + REMEMBER_DAYS * 86400;
    $stmt = db()->prepare('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $selector, hash('sha256', $validator), date('Y-m-d H:i:s', $expires)]);
    setcookie('rds_remember', $selector . ':' . $validator, [
        'expires'  => $expires,
        'path'     => BASE_URL . '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function login_from_cookie(): void
{
    if (!empty($_SESSION['user_id']) || empty($_COOKIE['rds_remember'])) {
        return;
    }
    $parts = explode(':', (string) $_COOKIE['rds_remember']);
    if (count($parts) !== 2) {
        clear_remember_cookie();
        return;
    }
    [$selector, $validator] = $parts;
    $stmt = db()->prepare(
        'SELECT t.id AS token_id, t.user_id, t.token_hash FROM remember_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.selector = ? AND t.expires_at > NOW() AND u.status = "active"'
    );
    $stmt->execute([$selector]);
    $token = $stmt->fetch();
    if ($token && hash_equals($token['token_hash'], hash('sha256', $validator))) {
        db()->prepare('DELETE FROM remember_tokens WHERE id = ?')->execute([$token['token_id']]);
        login_user(['id' => $token['user_id']], true);
        return;
    }
    clear_remember_cookie();
}

function clear_remember_cookie(): void
{
    if (!empty($_COOKIE['rds_remember'])) {
        $selector = explode(':', (string) $_COOKIE['rds_remember'])[0];
        db()->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$selector]);
    }
    setcookie('rds_remember', '', ['expires' => time() - 3600, 'path' => BASE_URL . '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function logout_user(): void
{
    $user = current_user();
    if ($user) {
        log_activity((int) $user['id'], 'logout', 'User logged out');
    }
    clear_remember_cookie();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please log in to continue.');
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    return $user;
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('<h1>Access denied</h1><p>You do not have permission to view this page.</p>');
    }
    return $user;
}

function has_role(string ...$roles): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'], $roles, true);
}
