<?php
include __DIR__ . '/koneksi.php';

if (empty($_SESSION['login'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$login_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
$login_role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
$login_nama = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Guest';
$login_username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$login_member_id = isset($_SESSION['member_id']) && $_SESSION['member_id'] !== null ? (int) $_SESSION['member_id'] : null;
$login_photo = isset($_SESSION['photo_path']) ? $_SESSION['photo_path'] : '';

if ($login_role === 'siswa' && $login_member_id) {
    $cek_status = mysqli_query($koneksi, "SELECT status FROM members WHERE id = " . (int) $login_member_id . " LIMIT 1");
    if ($cek_status && mysqli_num_rows($cek_status) > 0) {
        $data_status = mysqli_fetch_assoc($cek_status);
        if (($data_status['status'] ?? 'nonaktif') !== 'aktif') {
            $_SESSION = [];
            session_destroy();
            session_start();
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Akun kamu sedang nonaktif. Hubungi admin perpustakaan via WhatsApp ' . $kontak_admin_whatsapp . ' atau email ' . $kontak_admin_email . '.';
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
    }
}
