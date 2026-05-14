<?php
include __DIR__ . '/cek_login.php';

if ($login_role !== 'siswa') {
    if ($login_role === 'admin') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/index.php');
    }
    exit;
}
