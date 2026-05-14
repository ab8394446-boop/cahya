<?php
/**
 * Kumpulan helper umum aplikasi.
 * Berisi utilitas environment, sanitasi, flash message, dan formatter.
 */

// Helper input, sanitasi, dan escape untuk data yang masuk ke view.
function env(string $key, ?string $default = null): ?string {
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function inputValue(mixed $input): string {
    return trim((string) $input);
}

function sanitize(mixed $input): string {
    return htmlspecialchars((string) $input, ENT_QUOTES, 'UTF-8');
}

function normalizeAssetPath(?string $path): ?string {
    if ($path === null) {
        return null;
    }

    $path = trim($path);
    if ($path === '') {
        return '';
    }

    if (preg_match('#^(https?:)?//#', $path)) {
        return $path;
    }

    if (str_starts_with($path, '/')) {
        return BASE_URL . $path;
    }

    if (str_starts_with($path, 'assets/')) {
        return BASE_URL . '/' . $path;
    }

    return $path;
}


function escapeRecord(array $record): array {
    // Escape semua nilai string di record.
    foreach ($record as $key => $value) {
        if (is_array($value)) {
            $record[$key] = escapeRecord($value);
        } elseif (is_string($value)) {
            if (in_array($key, ['foto', 'photo', 'photo_path'], true)) {
                $value = normalizeAssetPath($value) ?? '';
            }
            $record[$key] = sanitize($value);
        }
    }

    return $record;
}

function escapeRecords(array $records): array {
    return array_map(static fn(array $record): array => escapeRecord($record), $records);
}


// Formatter dan generator nilai utilitas yang dipakai lintas modul.
function generateKodeTransaksi(): string {
    // Buat kode transaksi baru.
    return 'TRX-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

function generateTemporaryPassword(): string {
    return 'Siswa' . random_int(1000, 9999);
}

function formatDate(string $date): string {
    return date('d M Y', strtotime($date));
}

function isOverdue(string $dueDate, ?string $referenceDate = null): bool {
    // Pakai tanggal referensi jika diberikan.
    $referenceDate ??= date('Y-m-d');
    return strtotime($dueDate) < strtotime($referenceDate);
}

function getTheme(): string {
    return $_COOKIE['theme'] ?? 'light';
}

function setFlash(string $type, string $message): void {
    // Simpan flash message.
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    // Ambil lalu hapus flash message.
    unset($_SESSION['flash']);
    return $flash;
}

function formatRupiah(int $amount): string {
    return 'Rp' . number_format($amount, 0, ',', '.');
}

function getAdminContactLabel(): string {
    return 'WhatsApp ' . ADMIN_CONTACT_WHATSAPP . ' atau email ' . ADMIN_CONTACT_EMAIL;
}

function getBlockedStudentMessage(): string {
    return 'Akun kamu sedang nonaktif. Hubungi admin perpustakaan via ' . getAdminContactLabel() . ' atau datang langsung ke perpustakaan.';
}

function loanStatusLabel(string $status): string {
    return match ($status) {
        'menunggu' => 'Menunggu Diambil',
        'dipinjam' => 'Dipinjam',
        'dikembalikan' => 'Dikembalikan',
        'terlambat' => 'Terlambat',
        'dibatalkan' => 'Dibatalkan',
        default => ucfirst($status),
    };
}
