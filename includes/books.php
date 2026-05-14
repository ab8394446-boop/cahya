<?php
/**
 * Modul data buku.
 * Menangani query, validasi, stok, dan berkas cover buku.
 */

// Ambil daftar buku sesuai filter yang diberikan.
function getBooks(array $filters = []): array {
    $sql = 'SELECT id, judul, pengarang, penerbit, tahun, isbn, kategori, stok, tersedia, cover, sinopsis FROM books WHERE 1=1';
    $params = [];

    // Tambahkan filter query sesuai input.
    if (!empty($filters['search'])) {
        $sql .= ' AND (judul LIKE :search OR pengarang LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }

    if (!empty($filters['kategori']) && $filters['kategori'] !== 'Semua') {
        $sql .= ' AND kategori = :kategori';
        $params['kategori'] = $filters['kategori'];
    }

    if (!empty($filters['available_only'])) {
        $sql .= ' AND tersedia > 0';
    }

    $sql .= ' ORDER BY judul ASC';

    return dbFetchAll($sql, $params);
}


// Validasi aturan buku dan stok sebelum data disimpan.
function getBookById(int $id): ?array {
    return dbFetchOne('SELECT id, judul, pengarang, penerbit, tahun, isbn, kategori, stok, tersedia, cover, sinopsis FROM books WHERE id = :id LIMIT 1', ['id' => $id]);
}

function validateBookData(array $data): void {
    if (($data['judul'] ?? '') === '' || ($data['pengarang'] ?? '') === '') {
        throw new RuntimeException('Judul dan pengarang wajib diisi.');
    }

    if (((int) ($data['stok'] ?? 0)) < 1) {
        throw new RuntimeException('Stok minimal 1 buku.');
    }
}

function validateBookStockForUpdate(int $bookId, int $stok): void {
    $activeLoans = getActiveLoanCountForBook($bookId);
    // Cegah stok lebih kecil dari pinjaman aktif.
    if ($stok < $activeLoans) {
        throw new RuntimeException('Stok tidak boleh lebih kecil dari jumlah buku yang sedang dipinjam.');
    }
}

function getActiveLoanCountForBook(int $bookId): int {
    $row = dbFetchOne('SELECT COUNT(*) AS total FROM loans WHERE book_id = :book_id AND status IN ("dipinjam", "terlambat")', ['book_id' => $bookId]);
    return (int) ($row['total'] ?? 0);
}


// Kelola unggahan dan penghapusan berkas cover buku.
function isManagedBookCover(?string $cover): bool {
    return is_string($cover) && $cover !== '' && str_starts_with($cover, 'cover-');
}

function deleteStoredBookCover(?string $cover): void {
    if (!isManagedBookCover($cover)) {
        return;
    }

    $fullPath = COVERS_DIR . '/' . $cover;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function storeUploadedBookCover(array $file, ?string $currentCover = null): ?string {
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        // Pakai cover lama jika tidak ada upload baru.
        return $currentCover;
    }

    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah cover buku.');
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran cover maksimal 2MB.');
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('File cover tidak valid.');
    }

    $mime = mime_content_type($tmpPath) ?: '';
    $extension = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        default => null,
    };

    if ($extension === null) {
        throw new RuntimeException('Format cover harus JPG atau PNG.');
    }

    if (!is_dir(COVERS_DIR) && !mkdir(COVERS_DIR, 0775, true) && !is_dir(COVERS_DIR)) {
        throw new RuntimeException('Folder cover buku tidak dapat dibuat.');
    }

    // Buat nama file cover baru.
    $filename = 'cover-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $targetPath = COVERS_DIR . '/' . $filename;
    if (!move_uploaded_file($tmpPath, $targetPath)) {
        throw new RuntimeException('Cover buku gagal disimpan.');
    }

    return $filename;
}



// Operasi stok dan CRUD buku untuk area admin.
function addBookStock(int $id, int $quantity): void {
    if ($quantity < 1) {
        throw new RuntimeException('Jumlah stok tambahan minimal 1 buku.');
    }

    $book = getBookById($id);
    if (!$book) {
        throw new RuntimeException('Buku tidak ditemukan.');
    }

    dbExecute(
        'UPDATE books SET stok = stok + :stok_increment, tersedia = tersedia + :tersedia_increment WHERE id = :id',
        [
            'id' => $id,
            'stok_increment' => $quantity,
            'tersedia_increment' => $quantity,
        ]
    );
}

function addBookStockBatch(array $updates): void {
    $normalized = [];

    foreach ($updates as $bookId => $quantity) {
        $id = (int) $bookId;
        $qty = max(0, (int) $quantity);
        if ($id > 0 && $qty > 0) {
            $normalized[$id] = $qty;
        }
    }

    if ($normalized === []) {
        throw new RuntimeException('Belum ada stok yang ditambahkan.');
    }

    // Jalankan batch update dalam transaksi.
    db()->beginTransaction();

    try {
        foreach ($normalized as $id => $qty) {
            $book = getBookById($id);
            if (!$book) {
                throw new RuntimeException('Buku tidak ditemukan.');
            }

            dbExecute(
                'UPDATE books SET stok = stok + :stok_increment, tersedia = tersedia + :tersedia_increment WHERE id = :id',
                [
                    'id' => $id,
                    'stok_increment' => $qty,
                    'tersedia_increment' => $qty,
                ]
            );
        }

        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function createBook(array $data): int {
    validateBookData($data);

    dbExecute(
        'INSERT INTO books (judul, pengarang, penerbit, tahun, isbn, kategori, stok, tersedia, cover, sinopsis) VALUES (:judul, :pengarang, :penerbit, :tahun, :isbn, :kategori, :stok, :tersedia, :cover, :sinopsis)',
        [
            'judul' => $data['judul'],
            'pengarang' => $data['pengarang'],
            'penerbit' => $data['penerbit'],
            'tahun' => $data['tahun'],
            'isbn' => $data['isbn'],
            'kategori' => $data['kategori'],
            'stok' => $data['stok'],
            'tersedia' => $data['stok'],
            'cover' => $data['cover'] ?? '',
            'sinopsis' => $data['sinopsis'] ?? '',
        ]
    );

    return dbLastInsertId();
}

function updateBook(int $id, array $data): void {
    validateBookData($data);
    validateBookStockForUpdate($id, (int) $data['stok']);

    $activeLoans = getActiveLoanCountForBook($id);
    // Hitung ulang stok tersedia.
    $available = max(0, ((int) $data['stok']) - $activeLoans);

    dbExecute(
        'UPDATE books SET judul = :judul, pengarang = :pengarang, penerbit = :penerbit, tahun = :tahun, isbn = :isbn, kategori = :kategori, stok = :stok, tersedia = :tersedia, cover = :cover, sinopsis = :sinopsis WHERE id = :id',
        [
            'id' => $id,
            'judul' => $data['judul'],
            'pengarang' => $data['pengarang'],
            'penerbit' => $data['penerbit'],
            'tahun' => $data['tahun'],
            'isbn' => $data['isbn'],
            'kategori' => $data['kategori'],
            'stok' => $data['stok'],
            'tersedia' => $available,
            'cover' => $data['cover'] ?? '',
            'sinopsis' => $data['sinopsis'] ?? '',
        ]
    );
}

function deleteBook(int $id): void {
    $book = getBookById($id);
    $loanExists = dbFetchOne('SELECT id FROM loans WHERE book_id = :id LIMIT 1', ['id' => $id]);
    if ($loanExists) {
        throw new RuntimeException('Buku tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
    }

    // Hapus file cover lama.
    dbExecute('DELETE FROM books WHERE id = :id', ['id' => $id]);
    deleteStoredBookCover($book['cover'] ?? null);
}
