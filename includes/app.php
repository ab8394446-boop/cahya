<?php
/**
 * Bootstrap aplikasi.
 * Memuat konfigurasi dasar, helper, koneksi database, dan modul domain.
 */

// Muat konfigurasi (mendefinisikan BASE_URL dan variabel lain).
require_once __DIR__ . '/config.php';

// Tetapkan path root aplikasi.
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Pastikan session aktif.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konstanta aplikasi dasar.
const APP_NAME = 'Perpustakaan Digital';
const APP_VERSION = '3.0.0';
const COVERS_PATH = BASE_URL . '/assets/images/covers/';
const COVERS_DIR = BASE_PATH . '/assets/images/covers';
const PROFILE_PHOTOS_PATH = BASE_URL . '/assets/images/profiles/';
const PROFILE_PHOTOS_DIR = BASE_PATH . '/assets/images/profiles';
const ADMIN_CONTACT_EMAIL = 'admin@perpustakaan.local';
const ADMIN_CONTACT_WHATSAPP = '6281234567800';
const DAILY_FINE_RUPIAH = 1000;


// Muat helper, koneksi, dan modul.
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/books.php';
require_once __DIR__ . '/members.php';
require_once __DIR__ . '/loans.php';
require_once __DIR__ . '/exports.php';
