<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base_path = dirname(__DIR__); // filesystem path to project root
if (!defined('BASE_URL')) {
    // Determine application base URL (works when installed in subfolder like XAMPP's localhost/project)
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443 ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    $app_root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $base_uri = str_replace($doc_root, '', $app_root);
    if ($base_uri === false) $base_uri = '';
    define('BASE_URL', $protocol . $host . $base_uri);
}

$app_name = 'Perpustakaan Digital';
$app_version = '3.0.0';
$denda_per_hari = 1000;
$kontak_admin_email = 'admin@perpustakaan.local';
$kontak_admin_whatsapp = '6281234567800';

$db_host = '127.0.0.1';
$db_port = '3306';
$db_name = 'perpustakaan_digital';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_charset = 'utf8mb4';

$path_cover = BASE_URL . '/assets/images/covers/';
$path_foto = '/assets/images/profiles/';
$folder_cover = $base_path . '/assets/images/covers';
$folder_foto = $base_path . '/assets/images/profiles';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_COOKIE['theme']) || ($_COOKIE['theme'] !== 'dark' && $_COOKIE['theme'] !== 'light')) {
    $tema = 'light';
} else {
    $tema = $_COOKIE['theme'];
}
