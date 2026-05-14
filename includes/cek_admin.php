<?php
include __DIR__ . '/cek_login.php';

if ($login_role !== 'admin') {
    if ($login_role === 'siswa') {
        header('Location: ' . BASE_URL . '/siswa/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/index.php');
    }
    exit;
}
