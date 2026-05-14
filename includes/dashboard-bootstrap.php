<?php
mysqli_query($koneksi, "UPDATE books b
INNER JOIN (
    SELECT book_id, COUNT(*) AS total
    FROM loans
    WHERE status = 'menunggu'
      AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)
    GROUP BY book_id
) expired ON expired.book_id = b.id
SET b.tersedia = LEAST(b.stok, b.tersedia + expired.total)");

mysqli_query($koneksi, "UPDATE loans SET status = 'dibatalkan' WHERE status = 'menunggu' AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");
mysqli_query($koneksi, "UPDATE loans SET status = 'terlambat' WHERE status = 'dipinjam' AND tanggal_kembali < CURDATE() AND tanggal_dikembalikan IS NULL");

$userRole = $login_role;
$userName = $login_nama;

$daftarBuku = [];
$anggota = [];
$daftarTransaksi = [];
$recentPeminjaman = [];
$popularBooks = [];
$myPeminjaman = [];
$myDikembalikan = [];
$myTerlambat = [];
$chartKategoriBuku = [];
$chartPeminjamanBulanan = [];

$bulanMap = [
    'Jan' => 'Jan',
    'Feb' => 'Feb',
    'Mar' => 'Mar',
    'Apr' => 'Apr',
    'May' => 'Mei',
    'Jun' => 'Jun',
    'Jul' => 'Jul',
    'Aug' => 'Agu',
    'Sep' => 'Sep',
    'Oct' => 'Okt',
    'Nov' => 'Nov',
    'Dec' => 'Des',
];

$query_buku = mysqli_query($koneksi, "SELECT id, judul, pengarang, penerbit, tahun, isbn, kategori, stok, tersedia, cover, sinopsis FROM books ORDER BY judul ASC");
if ($query_buku) {
    while ($row = mysqli_fetch_assoc($query_buku)) {
        $daftarBuku[] = $row;
    }
}

$query_anggota = mysqli_query($koneksi, "SELECT id, nis, nama, kelas, email, telepon, status, alamat, foto FROM members WHERE role = 'siswa' ORDER BY nama ASC");
if ($query_anggota) {
    while ($row = mysqli_fetch_assoc($query_anggota)) {
        $anggota[] = $row;
    }
}

$query_transaksi = mysqli_query($koneksi, "SELECT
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
    l.created_at AS createdAt
FROM loans l
INNER JOIN members m ON m.id = l.member_id
INNER JOIN books b ON b.id = l.book_id
ORDER BY l.created_at DESC, l.id DESC");

if ($query_transaksi) {
    while ($row = mysqli_fetch_assoc($query_transaksi)) {
        $fineAmount = 0;
        $queueNote = '';
        $fineInfo = '';
        $canConfirmNow = false;

        if ($row['status'] === 'menunggu') {
            $queueNote = 'Stok sudah dicadangkan. Menunggu konfirmasi admin perpustakaan.';
            $canConfirmNow = true;
        }

        if ($row['status'] !== 'menunggu' && $row['status'] !== 'dibatalkan') {
            $tanggalAcuan = date('Y-m-d');
            if ($row['status'] === 'dikembalikan' && !empty($row['tanggalDikembalikan'])) {
                $tanggalAcuan = $row['tanggalDikembalikan'];
            }

            if (strtotime($tanggalAcuan) > strtotime($row['tanggalKembali'])) {
                $selisihHari = floor((strtotime($tanggalAcuan) - strtotime($row['tanggalKembali'])) / 86400);
                if ($selisihHari > 0) {
                    $fineAmount = $selisihHari * $denda_per_hari;
                }
            }
        }

        if ($fineAmount > 0) {
            if ($row['status'] === 'dikembalikan') {
                $fineInfo = 'Info denda: Rp' . number_format($fineAmount, 0, ',', '.') . ' · Nominal final saat buku dikembalikan. Status pembayaran denda dikonfirmasi oleh admin perpustakaan.';
            } else {
                $fineInfo = 'Info denda sementara: Rp' . number_format($fineAmount, 0, ',', '.') . ' · Nominal dapat bertambah sampai buku dikembalikan. Status pembayaran denda dikonfirmasi oleh admin perpustakaan.';
            }
        }

        $row['fineAmount'] = $fineAmount;
        $row['fineLabel'] = 'Rp' . number_format($fineAmount, 0, ',', '.');
        $row['queueNote'] = $queueNote;
        $row['fineInfo'] = $fineInfo;
        $row['canConfirmNow'] = $canConfirmNow;
        $daftarTransaksi[] = $row;
    }
}

$totalBuku = 0;
$bukuDipinjam = 0;
$terlambat = 0;
$anggotaAktif = 0;
$bukuTersedia = 0;

foreach ($daftarBuku as $buku) {
    $totalBuku += (int) $buku['stok'];
    $bukuTersedia += (int) $buku['tersedia'];
}

foreach ($daftarTransaksi as $transaksi) {
    if ($transaksi['status'] === 'dipinjam') {
        $bukuDipinjam++;
    }
    if ($transaksi['status'] === 'terlambat') {
        $terlambat++;
    }
}

foreach ($anggota as $member) {
    if (($member['status'] ?? '') === 'aktif') {
        $anggotaAktif++;
    }
}

for ($i = 0; $i < count($daftarTransaksi) && $i < 5; $i++) {
    $recentPeminjaman[] = $daftarTransaksi[$i];
}

$query_populer = mysqli_query($koneksi, "SELECT id, judul, pengarang, penerbit, tahun, isbn, kategori, stok, tersedia, cover, sinopsis FROM books WHERE tersedia > 0 ORDER BY tersedia DESC, judul ASC LIMIT 4");
if ($query_populer) {
    while ($row = mysqli_fetch_assoc($query_populer)) {
        $popularBooks[] = $row;
    }
}

$chartKategoriMap = [];
foreach ($daftarBuku as $buku) {
    $kategori = $buku['kategori'] !== '' ? $buku['kategori'] : 'Lainnya';
    if (!isset($chartKategoriMap[$kategori])) {
        $chartKategoriMap[$kategori] = 0;
    }
    $chartKategoriMap[$kategori] += (int) $buku['stok'];
}

arsort($chartKategoriMap);
$countKategori = 0;
$kategoriTotal = 0;
foreach ($chartKategoriMap as $kategori => $jumlah) {
    if ($countKategori >= 4) {
        break;
    }
    $chartKategoriBuku[] = ['kategori' => $kategori, 'jumlah' => $jumlah];
    $kategoriTotal += (int) $jumlah;
    $countKategori++;
}

$chartPeminjamanMap = [];
for ($offset = 5; $offset >= 0; $offset--) {
    $monthKey = date('Y-m', strtotime('-' . $offset . ' months'));
    $monthLabel = $bulanMap[date('M', strtotime($monthKey . '-01'))] ?? date('M', strtotime($monthKey . '-01'));
    $chartPeminjamanMap[$monthKey] = ['bulan' => $monthLabel, 'peminjaman' => 0, 'pengembalian' => 0];
}

foreach ($daftarTransaksi as $transaksi) {
    $pinjamKey = date('Y-m', strtotime($transaksi['tanggalPinjam']));
    if (isset($chartPeminjamanMap[$pinjamKey])) {
        $chartPeminjamanMap[$pinjamKey]['peminjaman']++;
    }

    if (!empty($transaksi['tanggalDikembalikan'])) {
        $kembaliKey = date('Y-m', strtotime($transaksi['tanggalDikembalikan']));
        if (isset($chartPeminjamanMap[$kembaliKey])) {
            $chartPeminjamanMap[$kembaliKey]['pengembalian']++;
        }
    }
}

foreach ($chartPeminjamanMap as $row) {
    $chartPeminjamanBulanan[] = $row;
}

$myActiveFine = 0;
if ($login_member_id !== null) {
    foreach ($daftarTransaksi as $transaksi) {
        if ((int) ($transaksi['anggotaId'] ?? 0) === (int) $login_member_id) {
            if ($transaksi['status'] === 'menunggu' || $transaksi['status'] === 'dipinjam' || $transaksi['status'] === 'terlambat') {
                $myPeminjaman[] = $transaksi;
                $myActiveFine += (int) ($transaksi['fineAmount'] ?? 0);
            }
            if ($transaksi['status'] === 'dikembalikan') {
                $myDikembalikan[] = $transaksi;
            }
            if ($transaksi['status'] === 'terlambat') {
                $myTerlambat[] = $transaksi;
            }
        }
    }
}

$quickActions = [
    ['href' => BASE_URL . '/admin/buku/index.php', 'label' => 'Kelola Buku', 'description' => 'Tambah dan rapikan koleksi'],
    ['href' => BASE_URL . '/admin/anggota/index.php', 'label' => 'Kelola Anggota', 'description' => 'Pantau data siswa aktif'],
    ['href' => BASE_URL . '/admin/peminjaman/index.php', 'label' => 'Transaksi', 'description' => 'Konfirmasi pinjam & kembali'],
    ['href' => BASE_URL . '/admin/settings.php', 'label' => 'Pengaturan', 'description' => 'Atur profil dan preferensi'],
];

$rupiahMyActiveFine = 'Rp' . number_format($myActiveFine, 0, ',', '.');

$arrays_untuk_escape = [
    'daftarBuku' => &$daftarBuku,
    'anggota' => &$anggota,
    'daftarTransaksi' => &$daftarTransaksi,
    'recentPeminjaman' => &$recentPeminjaman,
    'popularBooks' => &$popularBooks,
    'myPeminjaman' => &$myPeminjaman,
    'myDikembalikan' => &$myDikembalikan,
    'myTerlambat' => &$myTerlambat,
    'chartKategoriBuku' => &$chartKategoriBuku,
    'chartPeminjamanBulanan' => &$chartPeminjamanBulanan,
];

foreach ($arrays_untuk_escape as $namaArray => &$items) {
    for ($i = 0; $i < count($items); $i++) {
        foreach ($items[$i] as $key => $value) {
            if (is_string($value)) {
                $items[$i][$key] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
        }
    }
}
unset($items);

$userName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
