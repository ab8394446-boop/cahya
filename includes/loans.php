<?php
/**
 * Modul peminjaman.
 * Menangani antrean, status peminjaman, denda, dan proses pengembalian.
 */

// Sinkronkan peminjaman aktif yang sudah lewat jatuh tempo.
function syncOverdueLoans(): void {
    db()->beginTransaction();

    try {
        // Kembalikan stok booking yang kedaluwarsa.
        dbExecute(
            'UPDATE books b
             INNER JOIN (
                 SELECT book_id, COUNT(*) AS total
                 FROM loans
                 WHERE status = "menunggu"
                   AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)
                 GROUP BY book_id
             ) expired ON expired.book_id = b.id
             SET b.tersedia = LEAST(b.stok, b.tersedia + expired.total)'
        );

        // Batalkan booking yang kedaluwarsa.
        dbExecute(
            'UPDATE loans SET status = "dibatalkan" WHERE status = "menunggu" AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)'
        );

        // Tandai pinjaman lewat jatuh tempo.
        dbExecute(
            'UPDATE loans SET status = "terlambat" WHERE status = "dipinjam" AND tanggal_kembali < CURDATE() AND tanggal_dikembalikan IS NULL'
        );

        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}


// Hitung denda dan metadata tampilan untuk setiap data peminjaman.
function getLoanFineAmount(array $peminjaman): int {
    $status = $peminjaman['status'] ?? '';
    if (in_array($status, ['menunggu', 'dibatalkan'], true)) {
        return 0;
    }

    // Pilih tanggal acuan denda.
    $referenceDate = $status === 'dikembalikan'
        ? ($peminjaman['tanggalDikembalikan'] ?? $peminjaman['tanggalKembali'])
        : date('Y-m-d');

    $dueTimestamp = strtotime($peminjaman['tanggalKembali']);
    $referenceTimestamp = strtotime($referenceDate);
    if ($referenceTimestamp <= $dueTimestamp) {
        return 0;
    }

    $daysLate = (int) floor(($referenceTimestamp - $dueTimestamp) / 86400);
    return max(0, $daysLate) * DAILY_FINE_RUPIAH;
}

// Metadata antrean dihitung langsung di query utama agar baca data tetap efisien.

function getLoanFineInfoMessage(array $peminjaman): ?string {
    $status = $peminjaman['status'] ?? '';
    if (in_array($status, ['menunggu', 'dibatalkan'], true)) {
        return null;
    }

    $amount = (int) ($peminjaman['fineAmount'] ?? 0);
    if ($amount <= 0) {
        return null;
    }

    if (($peminjaman['status'] ?? '') === 'dikembalikan') {
        return 'Info denda: ' . formatRupiah($amount) . ' · Nominal final saat buku dikembalikan. Status pembayaran denda dikonfirmasi oleh admin perpustakaan.';
    }

    return 'Info denda sementara: ' . formatRupiah($amount) . ' · Nominal dapat bertambah sampai buku dikembalikan. Status pembayaran denda dikonfirmasi oleh admin perpustakaan.';
}

function decorateLoanRecord(array $peminjaman): array {
    // Tambahkan field turunan untuk view.
    $peminjaman['fineAmount'] = getLoanFineAmount($peminjaman);
    $peminjaman['fineLabel'] = formatRupiah($peminjaman['fineAmount']);
    $peminjaman['fineInfo'] = getLoanFineInfoMessage($peminjaman);
    $peminjaman['queuePosition'] = null;
    $peminjaman['canConfirmNow'] = false;
    $peminjaman['queueNote'] = null;

    if (($peminjaman['status'] ?? '') === 'menunggu') {
        $peminjaman['canConfirmNow'] = true;
        $peminjaman['queueNote'] = 'Stok sudah dicadangkan. Menunggu konfirmasi admin perpustakaan.';
    }

    return $peminjaman;
}


// Ambil daftar peminjaman beserta data buku, anggota, dan posisi antrean.
function getLoans(array $filters = []): array {
    $sql = 'SELECT
                l.id,
                l.kode_transaksi AS kodeTransaksi,
                l.member_id AS anggotaId,
                m.nama AS anggotaNama,
                l.book_id AS bukuId,
                b.judul AS bukuJudul,
                b.cover AS bukuCover,
                b.tersedia AS bukuTersedia,
                l.tanggal_pinjam AS tanggalPinjam,
                l.tanggal_kembali AS tanggalKembali,
                l.tanggal_dikembalikan AS tanggalDikembalikan,
                l.status,
                l.created_at AS createdAt,
                NULL AS queuePosition
            FROM loans l
            INNER JOIN members m ON m.id = l.member_id
            INNER JOIN books b ON b.id = l.book_id
            WHERE 1=1';
    $params = [];

    if (!empty($filters['member_id'])) {
        $sql .= ' AND l.member_id = :member_id';
        $params['member_id'] = $filters['member_id'];
    }

    if (!empty($filters['status'])) {
        if (is_array($filters['status'])) {
            $placeholders = [];
            foreach ($filters['status'] as $index => $status) {
                $key = 'status_' . $index;
                $placeholders[] = ':' . $key;
                $params[$key] = $status;
            }
            $sql .= ' AND l.status IN (' . implode(', ', $placeholders) . ')';
        } else {
            $sql .= ' AND l.status = :status';
            $params['status'] = $filters['status'];
        }
    }

    if (!empty($filters['search'])) {
        $sql .= ' AND (b.judul LIKE :search OR m.nama LIKE :search OR l.kode_transaksi LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }

    $sql .= ' ORDER BY l.created_at DESC, l.id DESC';

    return array_map('decorateLoanRecord', dbFetchAll($sql, $params));
}

function getLoanById(int $id): ?array {
    $loan = dbFetchOne(
        'SELECT
            l.id,
            l.kode_transaksi AS kodeTransaksi,
            l.member_id AS anggotaId,
            m.nama AS anggotaNama,
            l.book_id AS bukuId,
            b.judul AS bukuJudul,
            b.cover AS bukuCover,
            b.tersedia AS bukuTersedia,
            l.tanggal_pinjam AS tanggalPinjam,
            l.tanggal_kembali AS tanggalKembali,
            l.tanggal_dikembalikan AS tanggalDikembalikan,
            l.status,
            l.created_at AS createdAt,
            NULL AS queuePosition
        FROM loans l
        INNER JOIN members m ON m.id = l.member_id
        INNER JOIN books b ON b.id = l.book_id
        WHERE l.id = :id
        LIMIT 1',
        ['id' => $id]
    );

    return $loan ? decorateLoanRecord($loan) : null;
}


// Operasi utama peminjaman: buat, konfirmasi, dan kembalikan buku.
function hasOpenLoanForMemberBook(int $memberId, int $bookId): bool {
    return dbFetchOne('SELECT id FROM loans WHERE member_id = :member_id AND book_id = :book_id AND status IN ("menunggu", "dipinjam", "terlambat") LIMIT 1', ['member_id' => $memberId, 'book_id' => $bookId]) !== null;
}

function createLoan(int $memberId, int $bookId, string $tanggalKembali, string $status = 'menunggu'): int {
    $member = getMemberById($memberId);
    if (!$member || ($member['status'] ?? 'nonaktif') !== 'aktif') {
        throw new RuntimeException('Status anggota tidak aktif.');
    }

    if (hasOpenLoanForMemberBook($memberId, $bookId)) {
        throw new RuntimeException('Buku ini sudah ada dalam peminjaman atau antrean kamu.');
    }

    // Buat pinjaman dalam transaksi.
    db()->beginTransaction();

    try {
        $book = dbFetchOne('SELECT id, stok, tersedia FROM books WHERE id = :id FOR UPDATE', ['id' => $bookId]);
        if (!$book) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }

        if (in_array($status, ['menunggu', 'dipinjam', 'terlambat'], true)) {
            if ((int) ($book['tersedia'] ?? 0) < 1) {
                throw new RuntimeException('Stok buku sedang habis.');
            }

            // Kurangi stok tersedia.
            dbExecute('UPDATE books SET tersedia = tersedia - 1 WHERE id = :id AND tersedia > 0', ['id' => $bookId]);
        }

        dbExecute(
            'INSERT INTO loans (kode_transaksi, member_id, book_id, tanggal_pinjam, tanggal_kembali, tanggal_dikembalikan, status) VALUES (:kode, :member_id, :book_id, CURDATE(), :tanggal_kembali, NULL, :status)',
            [
                'kode' => generateKodeTransaksi(),
                'member_id' => $memberId,
                'book_id' => $bookId,
                'tanggal_kembali' => $tanggalKembali,
                'status' => $status,
            ]
        );

        $loanId = dbLastInsertId();
        db()->commit();

        return $loanId;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function confirmLoan(int $loanId): void {
    db()->beginTransaction();

    try {
        $loan = dbFetchOne('SELECT id, status FROM loans WHERE id = :id FOR UPDATE', ['id' => $loanId]);
        if (!$loan || ($loan['status'] ?? '') !== 'menunggu') {
            throw new RuntimeException('Transaksi tidak dapat dikonfirmasi.');
        }

        // Ubah status booking menjadi dipinjam.
        dbExecute('UPDATE loans SET status = "dipinjam" WHERE id = :id', ['id' => $loanId]);

        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function returnLoan(int $loanId): void {
    db()->beginTransaction();

    try {
        $loan = dbFetchOne('SELECT id, book_id, status FROM loans WHERE id = :id FOR UPDATE', ['id' => $loanId]);
        if (!$loan || !in_array($loan['status'], ['dipinjam', 'terlambat'], true)) {
            throw new RuntimeException('Transaksi tidak dapat dikembalikan.');
        }

        $book = dbFetchOne('SELECT id, stok, tersedia FROM books WHERE id = :id FOR UPDATE', ['id' => $loan['book_id']]);
        if (!$book) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }

        // Simpan status dan tanggal pengembalian.
        dbExecute('UPDATE loans SET status = "dikembalikan", tanggal_dikembalikan = CURDATE() WHERE id = :id AND status IN ("dipinjam", "terlambat")', ['id' => $loanId]);
        dbExecute('UPDATE books SET tersedia = LEAST(stok, tersedia + 1) WHERE id = :book_id', ['book_id' => $loan['book_id']]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function cancelLoan(int $loanId, ?int $memberId = null): void {
    db()->beginTransaction();

    try {
        $loan = dbFetchOne('SELECT id, member_id, book_id, status FROM loans WHERE id = :id FOR UPDATE', ['id' => $loanId]);
        if (!$loan || ($loan['status'] ?? '') !== 'menunggu') {
            throw new RuntimeException('Booking tidak dapat dibatalkan.');
        }

        if ($memberId !== null && (int) $loan['member_id'] !== $memberId) {
            throw new RuntimeException('Anda tidak memiliki akses untuk membatalkan transaksi ini.');
        }

        $book = dbFetchOne('SELECT id, stok, tersedia FROM books WHERE id = :id FOR UPDATE', ['id' => $loan['book_id']]);
        if (!$book) {
            throw new RuntimeException('Buku tidak ditemukan.');
        }

        // Kembalikan stok dari booking yang dibatalkan.
        dbExecute('UPDATE books SET tersedia = LEAST(stok, tersedia + 1) WHERE id = :book_id', ['book_id' => $loan['book_id']]);
        dbExecute('UPDATE loans SET status = "dibatalkan" WHERE id = :id AND status = "menunggu"', ['id' => $loanId]);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function canManageLoan(array $loan): bool {
    return getUserRole() === 'admin' || ((int) $loan['anggotaId'] === (int) getCurrentMemberId());
}
