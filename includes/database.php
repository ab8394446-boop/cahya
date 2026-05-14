<?php
/**
 * Helper akses database berbasis PDO.
 * Menyediakan konfigurasi koneksi dan pembungkus query sederhana.
 */

// Ambil konfigurasi database dari environment.
function dbConfig(): array {
    return [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_NAME') ?: 'perpustakaan_digital',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ];
}


// Bangun koneksi PDO.
function db(): PDO {
    static $pdo = null;

    // Pakai koneksi yang sudah dibuat.
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('Ekstensi pdo_mysql belum terpasang. Aktifkan php-mysql/php8.4-mysql untuk menjalankan aplikasi ini.');
    }

    $config = dbConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    // Aktifkan mode exception untuk query yang gagal.
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}


// Pembungkus query umum untuk kebutuhan baca dan tulis sederhana.
function dbFetchAll(string $sql, array $params = []): array {
    // Jalankan query dan ambil semua baris.
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function dbFetchOne(string $sql, array $params = []): ?array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    // Ubah hasil kosong menjadi null.
    return $row === false ? null : $row;
}

function dbExecute(string $sql, array $params = []): bool {
    $stmt = db()->prepare($sql);
    return $stmt->execute($params);
}

function dbLastInsertId(): int {
    return (int) db()->lastInsertId();
}
