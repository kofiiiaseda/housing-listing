<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('<h1>Session expired</h1><p>Your form has expired. Please go back, refresh the page and try again.</p>');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function query_param(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . time();
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$key] ?? $default;
}

function money(float|string $amount): string
{
    return 'GH₵ ' . number_format((float) $amount, 2);
}

function nice_date(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '';
}

function paginate(int $total, int $perPage, int $current): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $current = min(max(1, $current), $pages);
    return [
        'total'    => $total,
        'per_page' => $perPage,
        'page'     => $current,
        'pages'    => $pages,
        'offset'   => ($current - 1) * $perPage,
    ];
}

function pagination_links(array $p): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $params = $_GET;
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $params['page'] = $i;
        $href = '?' . http_build_query($params);
        $active = $i === $p['page'] ? ' class="active" aria-current="page"' : '';
        $html .= '<a href="' . e($href) . '"' . $active . '>' . $i . '</a>';
    }
    return $html . '</nav>';
}

function log_activity(?int $userId, string $action, string $details = ''): void
{
    $stmt = db()->prepare('INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $action, mb_substr($details, 0, 255), $_SERVER['REMOTE_ADDR'] ?? null]);
}

function handle_upload(string $field, string $folder, array $allowedKinds = ['image']): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please choose a file to upload.'];
    }
    $file = $_FILES[$field];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'The file is larger than 8 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'The upload failed. Please try again.'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'The file is larger than 8 MB.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    if (!isset(ALLOWED_UPLOADS[$mime]) || !in_array(ALLOWED_UPLOADS[$mime][1], $allowedKinds, true)) {
        return ['ok' => false, 'error' => 'This file type is not allowed.'];
    }
    if (ALLOWED_UPLOADS[$mime][1] === 'image' && @getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'The image file is damaged or not a real image.'];
    }
    [$extension, $kind] = ALLOWED_UPLOADS[$mime];
    $name = bin2hex(random_bytes(12)) . '.' . $extension;
    $relative = 'uploads/' . $folder . '/' . $name;
    $target = APP_ROOT . '/' . $relative;
    if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true)) {
        return ['ok' => false, 'error' => 'The upload folder could not be created.'];
    }
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['ok' => false, 'error' => 'The file could not be saved.'];
    }
    return ['ok' => true, 'path' => $relative, 'mime' => $mime, 'kind' => $kind, 'size' => (int) $file['size']];
}

function delete_upload(?string $relative): void
{
    if (!$relative || !str_starts_with($relative, 'uploads/')) {
        return;
    }
    $path = realpath(APP_ROOT . '/' . $relative);
    $uploads = realpath(APP_ROOT . '/uploads');
    if ($path && $uploads && str_starts_with($path, $uploads) && is_file($path)) {
        unlink($path);
    }
}

function validate_password(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must include an uppercase letter, a lowercase letter and a number.';
    }
    return null;
}

function category_options(string $type): array
{
    $stmt = db()->prepare('SELECT id, name FROM categories WHERE type = ? ORDER BY name');
    $stmt->execute([$type]);
    return $stmt->fetchAll();
}

function tint(string $text, string $word, string $tone = 'green'): string
{
    $safe = e($text);
    $target = e($word);
    $pos = $target === '' ? false : mb_strrpos($safe, $target);
    if ($pos === false) {
        return $safe;
    }
    return mb_substr($safe, 0, $pos) . '<span class="tint-' . e($tone) . '">' . $target . '</span>' . mb_substr($safe, $pos + mb_strlen($target));
}

function tint_last(string $text, string $tone = 'green'): string
{
    $words = preg_split('/\s+/', trim($text));
    $last = trim((string) end($words), '.,:;!?');
    return tint($text, $last, $tone);
}

function page_header(string $kicker, string $headlineHtml, string $lead = '', string $image = '', string $imageAlt = ''): void
{
    echo '<section class="band band-white page-header"><div class="container">';
    echo '<p class="eyebrow reveal">' . e($kicker) . '</p>';
    echo '<h1 class="headline reveal">' . $headlineHtml . '</h1>';
    if ($lead !== '') {
        echo '<p class="lead reveal">' . e($lead) . '</p>';
    }
    if ($image !== '') {
        echo '<figure class="header-figure reveal"><img src="' . url($image) . '" alt="' . e($imageAlt) . '" width="1400" height="600"></figure>';
    }
    echo '</div></section>';
}
