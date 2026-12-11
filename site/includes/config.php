<?php
declare(strict_types=1);

$db_host = '127.0.0.1';
$db_port = '3306';
$db_name = 'ronnie_daisy_studios';
$db_user = 'root';
$db_pass = '';

define('DB_HOST', getenv('DB_HOST') ?: $db_host);
define('DB_PORT', getenv('DB_PORT') ?: $db_port);
define('DB_NAME', getenv('DB_NAME') ?: $db_name);
define('DB_USER', getenv('DB_USER') ?: $db_user);
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : $db_pass);

define('APP_NAME', 'Ronnie Daisy Studios');
define('APP_ROOT', dirname(__DIR__));
define('APP_DEBUG', getenv('APP_DEBUG') === '1');
define('REMEMBER_DAYS', 30);
define('MAX_UPLOAD_BYTES', 8 * 1024 * 1024);
define('ALLOWED_UPLOADS', [
    'image/jpeg' => ['jpg', 'image'],
    'image/png'  => ['png', 'image'],
    'image/webp' => ['webp', 'image'],
    'image/gif'  => ['gif', 'image'],
    'video/mp4'  => ['mp4', 'video'],
    'audio/mpeg' => ['mp3', 'audio'],
]);

$docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$appRoot = str_replace('\\', '/', (string) realpath(APP_ROOT));
$base = ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) ? substr($appRoot, strlen($docRoot)) : '';
define('BASE_URL', rtrim($base, '/'));

date_default_timezone_set('Africa/Accra');
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
