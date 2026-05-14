<?php

/**
 * Halaman data buku
 * Admin: kelola data buku dan stok
 * Siswa: lihat katalog dan ajukan peminjaman
 */

require_once dirname(__DIR__, 2) . '/includes/app.php';
requireAdmin();

$userRole = getUserRole();
$userName = getUserName();
$isAdmin = true;
// Pilih mode halaman.
$view = $_GET['view'] ?? ($isAdmin ? 'admin' : 'catalog');
$csrfToken = generateCsrfToken();

// Tangani submit form sebelum data halaman dimuat.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add' && $isAdmin) {
        $newCover = null;

        try {
            $bookData = [
                'judul' => inputValue($_POST['judul'] ?? ''),
                'pengarang' => inputValue($_POST['pengarang'] ?? ''),
                'penerbit' => inputValue($_POST['penerbit'] ?? ''),
                'tahun' => (int) ($_POST['tahun'] ?? 0),
                'isbn' => inputValue($_POST['isbn'] ?? ''),
                'kategori' => inputValue($_POST['kategori'] ?? ''),
                'stok' => max(1, (int) ($_POST['stok'] ?? 1)),
                'cover' => '',
                'sinopsis' => inputValue($_POST['sinopsis'] ?? ''),
            ];

            validateBookData($bookData);
            $newCover = storeUploadedBookCover($_FILES['cover'] ?? []);
            $bookData['cover'] = $newCover ?? '';
            createBook($bookData);
            setFlash('success', 'Buku berhasil ditambahkan!');
        } catch (RuntimeException $e) {
            if ($newCover !== null) {
                deleteStoredBookCover($newCover);
            }
            setFlash('error', $e->getMessage());
        }
        header('Location: data-buku.php');
        exit;
    }

    if ($action === 'edit' && $isAdmin) {
        $newCover = null;
        $existingCover = null;

        try {
            $bookId = (int) ($_POST['id'] ?? 0);
            $existingBook = getBookById($bookId);
            if (!$existingBook) {
                throw new RuntimeException('Buku tidak ditemukan.');
            }

            $existingCover = $existingBook['cover'] ?? null;
            $bookData = [
                'judul' => inputValue($_POST['judul'] ?? ''),
                'pengarang' => inputValue($_POST['pengarang'] ?? ''),
                'penerbit' => inputValue($_POST['penerbit'] ?? ''),
                'tahun' => (int) ($_POST['tahun'] ?? 0),
                'isbn' => inputValue($_POST['isbn'] ?? ''),
                'kategori' => inputValue($_POST['kategori'] ?? ''),
                'stok' => max(0, (int) ($_POST['stok'] ?? 0)),
                'cover' => $existingCover,
                'sinopsis' => inputValue($_POST['sinopsis'] ?? ''),
            ];

            validateBookData($bookData);
            validateBookStockForUpdate($bookId, (int) $bookData['stok']);
            $newCover = storeUploadedBookCover($_FILES['cover'] ?? [], $existingCover);
            $bookData['cover'] = $newCover ?? $existingCover;
            updateBook($bookId, $bookData);

            if ($newCover !== null && $newCover !== $existingCover) {
                deleteStoredBookCover($existingCover);
            }

            setFlash('success', 'Buku berhasil diperbarui!');
        } catch (RuntimeException $e) {
            if ($newCover !== null && $newCover !== $existingCover) {
                deleteStoredBookCover($newCover);
            }
            setFlash('error', $e->getMessage());
        }
        header('Location: data-buku.php');
        exit;
    }

    if ($action === 'delete' && $isAdmin) {
        try {
            deleteBook((int) $_POST['id']);
            setFlash('success', 'Buku berhasil dihapus!');
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        header('Location: data-buku.php');
        exit;
    }

    if ($action === 'save_stock_batch' && $isAdmin) {
        try {
            $updates = json_decode($_POST['stock_updates'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
            addBookStockBatch($updates);
            setFlash('success', 'Stok buku berhasil diperbarui!');
        } catch (JsonException $e) {
            setFlash('error', 'Format update stok tidak valid.');
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        header('Location: data-buku.php');
        exit;
    }

    if ($action === 'pinjam' && !$isAdmin) {
        $bukuId = (int) ($_POST['buku_id'] ?? 0);
        $tanggalKembali = $_POST['tanggal_kembali'] ?? date('Y-m-d', strtotime('+7 days'));

        $today = date('Y-m-d');
        $maxDate = date('Y-m-d', strtotime('+30 days'));
        if ($tanggalKembali < $today || $tanggalKembali > $maxDate) {
            $tanggalKembali = date('Y-m-d', strtotime('+7 days'));
        }

        try {
            $memberId = getCurrentMemberId();
            if (!$memberId) {
                throw new RuntimeException('Akun siswa belum terhubung dengan data anggota.');
            }

            $loanId = createLoan($memberId, $bukuId, $tanggalKembali, 'menunggu');
            $loan = getLoanById($loanId);
            $kode = $loan['kodeTransaksi'] ?? '-';
            $queueNote = $loan['queueNote'] ?? 'Stok sudah dicadangkan. Menunggu konfirmasi admin perpustakaan.';
            setFlash('success', "Booking berhasil! Kode: $kode - $queueNote");
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        header('Location: data-buku.php?view=catalog');
        exit;
    }
}

// Siapkan filter dan urutan data sesuai input pengguna.
$search = inputValue($_GET['search'] ?? '');
$sortOrder = (($_GET['sort'] ?? 'asc') === 'desc') ? 'desc' : 'asc';
$categoryFilter = inputValue($_GET['category'] ?? '');
$kategori = $_GET['kategori'] ?? 'Semua';
$books = getBooks();
$adminCategories = array_values(array_filter(array_unique(array_column($books, 'kategori'))));

$filteredBooks = array_values(array_filter($books, function (array $book) use ($search, $isAdmin, $categoryFilter, $kategori): bool {
    $matchesSearch = $search === ''
        || stripos($book['judul'], $search) !== false
        || stripos($book['pengarang'], $search) !== false;

    if (!$matchesSearch) {
        return false;
    }

    if ($isAdmin) {
        return $categoryFilter === '' || $book['kategori'] === $categoryFilter;
    }

    return $kategori === 'Semua' || $book['kategori'] === $kategori;
}));

usort($filteredBooks, function (array $a, array $b) use ($sortOrder): int {
    $result = strcmp($a['judul'], $b['judul']);
    return $sortOrder === 'asc' ? $result : -$result;
});

$kategoris = array_values(array_unique(array_merge(['Semua'], array_column($books, 'kategori'))));
$bookSortOptions = [
    'asc' => 'A-Z',
    'desc' => 'Z-A',
];
$bookFilterOptions = ['' => 'Semua'];
foreach ($adminCategories as $category) {
    $bookFilterOptions[$category] = $category;
}

// Ambil data buku yang sedang dibuka untuk edit.
$editBook = isset($_GET['edit']) ? getBookById((int) $_GET['edit']) : null;

// Ambil data buku yang sedang dibuka di modal detail.
$detailBook = isset($_GET['detail']) ? getBookById((int) $_GET['detail']) : null;

$books = escapeRecords($books);
$filteredBooks = escapeRecords($filteredBooks);
$editBook = $editBook ? escapeRecord($editBook) : null;
$detailBook = $detailBook ? escapeRecord($detailBook) : null;

$pageTitle = $isAdmin ? 'Data Buku' : 'Katalog Buku';
$currentPage = $isAdmin ? 'buku' : 'katalog';
// Render layout halaman.
include BASE_PATH . '/includes/partials/header.php';
?>

<div class="min-h-screen bg-background">
    <?php include BASE_PATH . '/includes/partials/sidebar.php'; ?>

    <main class="xl:ml-64 p-4 sm:p-6 xl:p-8 pt-20 sm:pt-24 xl:pt-8">
        <?php if (!$isAdmin || $view === 'catalog'): ?>
            <!-- Tampilan katalog untuk siswa -->
            <div class="space-y-5">
                <div>
                    <h2 class="text-2xl font-bold text-foreground">Katalog Buku</h2>
                    <p class="text-muted-foreground mt-1">Temukan buku favoritmu dan pinjam sekarang</p>
                </div>

                <!-- Pencarian dan filter katalog -->
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.3-4.3"></path>
                        </svg>
                        <input
                            type="text"
                            placeholder="Cari judul atau pengarang..."
                            value="<?php echo sanitize($search); ?>"
                            class="w-full h-10 rounded-md border border-input bg-background pl-9 pr-3 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                            onchange="window.location.href='?view=catalog&search='+encodeURIComponent(this.value)+'&kategori=<?php echo urlencode($kategori); ?>'">
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <?php foreach ($kategoris as $k): ?>
                            <a
                                href="?view=catalog&search=<?php echo urlencode($search); ?>&kategori=<?php echo urlencode($k); ?>"
                                class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all <?php echo $kategori === $k ? 'bg-primary text-primary-foreground shadow-md' : 'bg-muted text-muted-foreground hover:bg-secondary'; ?>">
                                <?php echo $k; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Daftar buku katalog -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                    <?php foreach ($filteredBooks as $b): ?>
                        <div class="bg-card rounded-2xl border border-border shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden group animate-fade-in">
                            <div class="aspect-[2/3] overflow-hidden bg-muted relative cursor-pointer" onclick="openDetailModal(<?php echo $b['id']; ?>)">
                                <?php if ($b['cover']): ?>
                                    <img src="<?php echo COVERS_PATH . $b['cover']; ?>" alt="<?php echo $b['judul']; ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/30">
                                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                <div class="absolute top-2 right-2">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shadow-sm <?php echo $b['tersedia'] > 0 ? 'bg-success text-success-foreground' : 'bg-destructive text-destructive-foreground'; ?>">
                                        <?php echo $b['tersedia'] > 0 ? $b['tersedia'] . ' tersedia' : 'Habis'; ?>
                                    </span>
                                </div>
                                <div class="absolute inset-0 bg-foreground/60 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                    <div class="bg-background/90 backdrop-blur-sm rounded-full p-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-foreground">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <div class="p-3.5">
                                <span class="text-[10px] font-semibold text-primary bg-primary/10 px-2 py-0.5 rounded-full"><?php echo $b['kategori']; ?></span>
                                <h3 class="text-sm font-bold text-card-foreground mt-1.5 line-clamp-2 leading-tight"><?php echo $b['judul']; ?></h3>
                                <p class="text-xs text-muted-foreground mt-1"><?php echo $b['pengarang']; ?></p>
                                <p class="text-[10px] text-muted-foreground/70 mt-0.5"><?php echo $b['penerbit']; ?> · <?php echo $b['tahun']; ?></p>
                                <button type="button" onclick="openPinjamModal(<?php echo $b['id']; ?>)" class="w-full mt-3 h-8 rounded-md text-xs font-medium transition-colors flex items-center justify-center gap-1.5 <?php echo $b['tersedia'] > 0 ? 'bg-primary text-primary-foreground hover:bg-primary/90' : 'bg-muted text-muted-foreground cursor-not-allowed'; ?>" <?php echo $b['tersedia'] > 0 ? '' : 'disabled'; ?>>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="8" cy="21" r="1"></circle>
                                        <circle cx="19" cy="21" r="1"></circle>
                                        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                                    </svg>
                                    <?php echo $b['tersedia'] > 0 ? 'Pinjam Buku' : 'Stok Habis'; ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (count($filteredBooks) === 0): ?>
                    <div class="text-center py-16 text-muted-foreground">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto mb-3 opacity-30">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                        </svg>
                        <p class="font-medium">Tidak ada buku ditemukan</p>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- Tampilan tabel admin -->
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-2xl font-bold text-foreground">Data Buku</h2>
                        <p class="text-sm text-muted-foreground mt-0.5"><?php echo count($filteredBooks); ?> buku ditampilkan</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                        <div class="relative flex-1 sm:w-64">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.3-4.3"></path>
                            </svg>
                            <input
                                type="text"
                                placeholder="Cari judul, pengarang..."
                                value="<?php echo sanitize($search); ?>"
                                class="w-full h-10 rounded-md border border-input bg-background pl-9 pr-3 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                                onchange="window.location.href='?search='+encodeURIComponent(this.value)+'&category=<?php echo urlencode($categoryFilter); ?>&sort=<?php echo urlencode($sortOrder); ?>'">
                        </div>
                        <details id="bookFilterMenu" class="relative">
                            <summary class="list-none h-10 px-3 sm:px-4 rounded-md border border-input bg-background text-sm font-medium hover:bg-muted transition-colors flex items-center gap-2 cursor-pointer whitespace-nowrap">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                                </svg>
                                <span class="hidden sm:inline">Filter</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden sm:block text-muted-foreground">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </summary>
                            <div class="js-dropdown-panel absolute right-0 z-20 mt-2 w-[min(18rem,calc(100vw-2rem))] sm:w-72 rounded-2xl border border-border bg-card shadow-xl p-3 space-y-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-2">Kategori</p>
                                    <div class="flex gap-2 flex-wrap">
                                        <?php foreach ($bookFilterOptions as $value => $label): ?>
                                            <a
                                                href="?search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($value); ?>&sort=<?php echo urlencode($sortOrder); ?>"
                                                class="px-3 py-1.5 rounded-full text-xs font-semibold transition-all <?php echo $categoryFilter === $value ? 'bg-primary text-primary-foreground shadow-md' : 'bg-muted text-muted-foreground hover:bg-secondary'; ?>">
                                                <?php echo sanitize($label); ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="border-t border-border pt-3">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-2">Urutkan</p>
                                    <div class="grid grid-cols-2 gap-2">
                                        <?php foreach ($bookSortOptions as $value => $label): ?>
                                            <a
                                                href="?search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($categoryFilter); ?>&sort=<?php echo urlencode($value); ?>"
                                                class="px-3 py-2 rounded-xl text-xs font-semibold text-center transition-all <?php echo $sortOrder === $value ? 'bg-primary text-primary-foreground shadow-md' : 'bg-muted text-muted-foreground hover:bg-secondary'; ?>">
                                                <?php echo $label; ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </details>
                        <button type="button" onclick="openExportModal()" aria-label="Export Buku" class="h-10 w-10 sm:w-auto sm:px-4 rounded-md border border-input bg-background text-sm font-medium hover:bg-muted transition-colors flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3v12"></path>
                                <path d="m7 10 5 5 5-5"></path>
                                <path d="M5 21h14"></path>
                            </svg>
                            <span class="hidden sm:inline">Export</span>
                        </button>
                        <button type="button" onclick="toggleStockMode()" id="stockModeToggle" class="h-10 w-10 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors flex items-center justify-center" title="Mode Stok">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14"></path>
                                <path d="M12 5v14"></path>
                            </svg>
                        </button>
                        <button type="button" onclick="resetAddBookModal();openModal('addModal')" id="addBookButton" aria-label="Tambah Buku" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14"></path>
                                <path d="M12 5v14"></path>
                            </svg>
                            Tambah
                        </button>
                    </div>
                </div>

                <!-- Tabel data -->
                <div class="bg-card rounded-2xl border border-border shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-border bg-muted/50">
                                    <th class="text-left px-4 py-3 font-semibold text-muted-foreground">Buku</th>
                                    <th class="text-left px-4 py-3 font-semibold text-muted-foreground hidden md:table-cell">Pengarang</th>
                                    <th class="text-left px-4 py-3 font-semibold text-muted-foreground hidden lg:table-cell">Kategori</th>
                                    <th class="text-center px-4 py-3 font-semibold text-muted-foreground">Stok</th>
                                    <th class="text-center px-4 py-3 font-semibold text-muted-foreground">Tersedia</th>
                                    <th class="text-center px-4 py-3 font-semibold text-muted-foreground">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <?php foreach ($filteredBooks as $b): ?>
                                    <tr class="hover:bg-muted/30 transition-colors cursor-pointer" onclick="openDetailModal(<?php echo $b['id']; ?>)">
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-3">
                                                <?php if ($b['cover']): ?>
                                                    <img src="<?php echo COVERS_PATH . $b['cover']; ?>" alt="<?php echo $b['judul']; ?>" class="w-9 h-12 rounded-lg object-cover shadow-sm flex-shrink-0">
                                                <?php else: ?>
                                                    <div class="w-9 h-12 rounded-lg bg-muted flex items-center justify-center flex-shrink-0">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/40">
                                                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                                        </svg>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <p class="font-semibold text-card-foreground"><?php echo $b['judul']; ?></p>
                                                    <p class="text-xs text-muted-foreground md:hidden"><?php echo $b['pengarang']; ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-muted-foreground hidden md:table-cell"><?php echo $b['pengarang']; ?></td>
                                        <td class="px-4 py-3 hidden lg:table-cell">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary"><?php echo $b['kategori']; ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-center font-medium"><?php echo $b['stok']; ?></td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="font-bold <?php echo $b['tersedia'] > 0 ? 'text-success' : 'text-destructive'; ?>"><?php echo $b['tersedia']; ?></span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="stock-default-actions flex items-center justify-center gap-1" onclick="event.stopPropagation()">
                                                <button type="button" onclick="openDetailModal(<?php echo $b['id']; ?>)" class="p-1.5 rounded-lg hover:bg-muted text-muted-foreground transition-colors">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                                        <circle cx="12" cy="12" r="3"></circle>
                                                    </svg>
                                                </button>
                                                <button type="button" onclick="openEditModal(<?php echo $b['id']; ?>)" class="p-1.5 rounded-lg hover:bg-primary/10 text-primary transition-colors">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                                                        <path d="m15 5 4 4"></path>
                                                    </svg>
                                                </button>
                                                <button type="button" onclick='openDeleteModal(<?php echo (int) $b['id']; ?>, <?php echo json_encode($b['judul']); ?>)' class="p-1.5 rounded-lg hover:bg-destructive/10 text-destructive transition-colors">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M3 6h18"></path>
                                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="stock-mode-controls hidden justify-center" onclick="event.stopPropagation()">
                                                <div class="stock-stepper flex items-center gap-2">
                                                    <button type="button" onclick="adjustStockValue(<?php echo $b['id']; ?>, -1)" class="w-9 h-9 rounded-xl border border-input bg-background text-base font-bold hover:bg-muted transition-colors">-</button>
                                                    <input type="number" data-book-id="<?php echo $b['id']; ?>" id="stock-input-row-<?php echo $b['id']; ?>" min="0" value="0" class="w-16 h-9 rounded-xl border border-input bg-background text-center text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-ring" oninput="syncStockValue(<?php echo $b['id']; ?>, this.value)">
                                                    <button type="button" onclick="adjustStockValue(<?php echo $b['id']; ?>, 1)" class="w-9 h-9 rounded-xl border border-input bg-background text-base font-bold hover:bg-muted transition-colors">+</button>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (count($filteredBooks) === 0): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-8 text-muted-foreground">Tidak ada buku ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($isAdmin): ?>
                    <div id="floating-stock-actions" class="hidden fixed bottom-6 right-6 z-50 rounded-2xl border border-success/20 bg-card/95 backdrop-blur px-4 py-3 shadow-2xl">
                        <form id="stockBatchForm" method="POST" class="flex items-center gap-3">
                            <input type="hidden" name="action" value="save_stock_batch">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="stock_updates" id="stockUpdatesField" value="{}">
                            <div class="min-w-[140px]">
                                <p id="stockChangeCount" class="text-sm font-semibold text-foreground">0 buku diubah</p>
                                <p id="stockChangeTotal" class="text-xs text-muted-foreground">+0 stok</p>
                            </div>
                            <button type="button" onclick="cancelStockMode()" class="h-10 px-4 rounded-xl border border-input bg-background text-sm font-medium hover:bg-muted transition-colors">Batal</button>
                            <button type="button" id="stockSaveButton" onclick="submitStockBatch()" class="h-10 px-4 rounded-xl bg-success text-success-foreground text-sm font-medium shadow-md hover:bg-success/90 transition-colors disabled:cursor-not-allowed disabled:opacity-50" disabled>Simpan</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- Modal detail -->
<div id="detailModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('detailModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-xl pointer-events-auto animate-fade-in max-h-[90vh] overflow-y-auto">
            <div class="p-6" id="detailContent">
                <!-- Content loaded via JS -->
            </div>
        </div>
    </div>
</div>

<div id="exportModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('exportModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-lg pointer-events-auto animate-fade-in">
            <form method="GET" action="export.php" class="p-6 space-y-5">
                <input type="hidden" name="dataset" value="books">
                <input type="hidden" name="search" value="<?php echo sanitize($search); ?>">
                <input type="hidden" name="sort" value="<?php echo sanitize($sortOrder); ?>">
                <input type="hidden" name="category" value="<?php echo sanitize($categoryFilter); ?>">
                <input type="hidden" name="kategori" value="<?php echo sanitize($kategori); ?>">
                <input type="hidden" name="view" value="<?php echo sanitize($view); ?>">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-foreground">Export Data Buku</h3>
                        <p class="text-sm text-muted-foreground mt-1">Pilih periode, jumlah data, dan format file export.</p>
                    </div>
                    <button type="button" onclick="closeModal('exportModal')" class="p-1.5 rounded-lg hover:bg-muted">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18"></path>
                            <path d="m6 6 12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="space-y-2">
                    <label for="exportPeriode" class="text-sm font-medium text-foreground">Periode</label>
                    <select name="periode" id="exportPeriode" onchange="updateExportModalState()" class="w-full h-11 rounded-xl border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        <option value="day">1 Hari</option>
                        <option value="week">1 Minggu</option>
                        <option value="month" selected>1 Bulan</option>
                        <option value="year">1 Tahun</option>
                        <option value="custom">Kustom</option>
                    </select>
                </div>
                <div id="exportCustomRange" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-2">
                        <label for="exportFromDate" class="text-sm font-medium text-foreground">Dari Tanggal</label>
                        <input type="date" name="from_date" id="exportFromDate" onchange="updateExportModalState()" class="w-full h-11 rounded-xl border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                    </div>
                    <div class="space-y-2">
                        <label for="exportToDate" class="text-sm font-medium text-foreground">Sampai Tanggal</label>
                        <input type="date" name="to_date" id="exportToDate" onchange="updateExportModalState()" class="w-full h-11 rounded-xl border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-2">
                        <label for="exportLimit" class="text-sm font-medium text-foreground">Jumlah Data</label>
                        <select name="limit" id="exportLimit" onchange="updateExportModalState()" class="w-full h-11 rounded-xl border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                            <option value="10">10</option>
                            <option value="50">50</option>
                            <option value="100" selected>100</option>
                            <option value="500">500</option>
                            <option value="all">Semua</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label for="exportFormat" class="text-sm font-medium text-foreground">Format Output</label>
                        <select name="format" id="exportFormat" onchange="updateExportModalState()" class="w-full h-11 rounded-xl border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                            <option value="pdf">PDF</option>
                            <option value="xlsx" selected>XLSX</option>
                            <option value="csv">CSV</option>
                        </select>
                    </div>
                </div>
                <div class="rounded-2xl border border-border bg-muted/30 p-4 space-y-1 text-sm">
                    <p class="font-semibold text-foreground">Ringkasan Export</p>
                    <p class="text-muted-foreground">Sumber: <span class="text-foreground font-medium"><?php echo $isAdmin ? 'Data Buku' : 'Katalog Buku'; ?></span></p>
                    <p class="text-muted-foreground">Periode: <span id="exportSummaryPeriode" class="text-foreground font-medium">1 Bulan</span></p>
                    <p class="text-muted-foreground">Jumlah: <span id="exportSummaryLimit" class="text-foreground font-medium">100</span></p>
                    <p class="text-muted-foreground">Format: <span id="exportSummaryFormat" class="text-foreground font-medium">XLSX</span></p>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal('exportModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Batal</button>
                    <button type="submit" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md">Export Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal konfirmasi pinjam -->
<div id="pinjamModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('pinjamModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-lg pointer-events-auto animate-fade-in">
            <div class="p-6" id="pinjamContent">
                <!-- Content loaded via JS -->
            </div>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
    <!-- Modal tambah data -->
    <div id="addModal" class="fixed inset-0 z-50 hidden">
        <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('addModal')"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-xl pointer-events-auto animate-fade-in max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-6 border-b border-border">
                    <h3 class="text-lg font-bold text-card-foreground">Tambah Buku Baru</h3>
                    <button type="button" onclick="closeModal('addModal')" class="p-1.5 rounded-lg hover:bg-muted">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18"></path>
                            <path d="m6 6 12 12"></path>
                        </svg>
                    </button>
                </div>
                <form method="POST" enctype="multipart/form-data" class="p-6">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <div class="space-y-5">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-foreground">Cover Buku</label>
                            <div class="flex flex-col sm:flex-row gap-4 items-start">
                                <div class="w-24 aspect-[2/3] rounded-2xl border border-border bg-muted/50 flex items-center justify-center overflow-hidden shadow-sm">
                                    <img id="addBookCoverPreview" src="" alt="Preview cover buku" class="hidden w-full h-full object-cover">
                                    <div id="addBookCoverPlaceholder" class="flex flex-col items-center justify-center text-center text-muted-foreground px-3">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                        </svg>
                                        <span class="mt-2 text-[11px] font-medium">Belum ada cover</span>
                                    </div>
                                </div>
                                <div class="flex-1 w-full space-y-2">
                                    <input type="file" name="cover" id="addBookCoverInput" accept="image/jpeg,image/png" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-foreground">
                                    <p class="text-xs text-muted-foreground">Format JPG/PNG, maksimal 2MB.</p>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2 space-y-1">
                                <label class="text-sm font-medium text-foreground">Judul</label>
                                <input type="text" name="judul" required class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Masukkan judul buku">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Pengarang</label>
                                <input type="text" name="pengarang" required class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Nama pengarang">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Penerbit</label>
                                <input type="text" name="penerbit" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Nama penerbit">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Tahun</label>
                                <input type="number" name="tahun" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="2026">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">ISBN</label>
                                <input type="text" name="isbn" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="978-xxx-xxx">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Kategori</label>
                                <input type="text" name="kategori" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Novel, Pelajaran, dll">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Stok</label>
                                <input type="number" name="stok" min="1" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="1">
                            </div>
                            <div class="sm:col-span-2 space-y-1">
                                <label class="text-sm font-medium text-foreground">Sinopsis</label>
                                <textarea name="sinopsis" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Sinopsis buku..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 mt-5">
                        <button type="button" onclick="closeModal('addModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Batal</button>
                        <button type="submit" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>



    <!-- Modal edit data -->
    <div id="editModal" class="fixed inset-0 z-50 hidden">
        <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('editModal')"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-xl pointer-events-auto animate-fade-in max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-6 border-b border-border">
                    <h3 class="text-lg font-bold text-card-foreground">Edit Buku</h3>
                    <button type="button" onclick="closeModal('editModal')" class="p-1.5 rounded-lg hover:bg-muted">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18"></path>
                            <path d="m6 6 12 12"></path>
                        </svg>
                    </button>
                </div>
                <form method="POST" enctype="multipart/form-data" id="editForm" class="p-6">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="id" id="editId">
                    <div class="space-y-5">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-foreground">Cover Buku</label>
                            <div class="flex flex-col sm:flex-row gap-4 items-start">
                                <div class="w-24 aspect-[2/3] rounded-2xl border border-border bg-muted/50 flex items-center justify-center overflow-hidden shadow-sm">
                                    <img id="editBookCoverPreview" src="" alt="Preview cover buku" class="hidden w-full h-full object-cover">
                                    <div id="editBookCoverPlaceholder" class="flex flex-col items-center justify-center text-center text-muted-foreground px-3">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                        </svg>
                                        <span class="mt-2 text-[11px] font-medium">Belum ada cover</span>
                                    </div>
                                </div>
                                <div class="flex-1 w-full space-y-2">
                                    <input type="file" name="cover" id="editCover" accept="image/jpeg,image/png" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-foreground">
                                    <p class="text-xs text-muted-foreground">Kosongkan jika cover tidak diganti. Format JPG/PNG, maksimal 2MB.</p>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2 space-y-1">
                                <label class="text-sm font-medium text-foreground">Judul</label>
                                <input type="text" name="judul" id="editJudul" required class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Masukkan judul buku">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Pengarang</label>
                                <input type="text" name="pengarang" id="editPengarang" required class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Nama pengarang">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Penerbit</label>
                                <input type="text" name="penerbit" id="editPenerbit" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Nama penerbit">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Tahun</label>
                                <input type="number" name="tahun" id="editTahun" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="2026">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">ISBN</label>
                                <input type="text" name="isbn" id="editIsbn" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="978-xxx-xxx">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Kategori</label>
                                <input type="text" name="kategori" id="editKategori" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Novel, Pelajaran, dll">
                            </div>
                            <div class="space-y-1">
                                <label class="text-sm font-medium text-foreground">Stok</label>
                                <input type="number" name="stok" id="editStok" min="1" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="1">
                            </div>
                            <div class="sm:col-span-2 space-y-1">
                                <label class="text-sm font-medium text-foreground">Sinopsis</label>
                                <textarea name="sinopsis" id="editSinopsis" rows="3" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Sinopsis buku..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 mt-5">
                        <button type="button" onclick="closeModal('editModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Batal</button>
                        <button type="submit" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="deleteModal" class="fixed inset-0 z-50 hidden">
        <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('deleteModal')"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
            <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-md pointer-events-auto animate-fade-in">
                <div class="p-6 space-y-5">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-destructive/10 text-destructive flex items-center justify-center flex-shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"></path>
                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                            </svg>
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-lg font-semibold text-foreground">Hapus Buku</h3>
                            <p class="text-sm text-muted-foreground">Buku <span id="deleteModalName" class="font-semibold text-foreground"></span> akan dihapus permanen dari katalog.</p>
                            <p class="text-xs text-destructive">Tindakan ini tidak bisa dibatalkan.</p>
                        </div>
                    </div>
                    <form method="POST" class="flex justify-end gap-2">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="id" id="deleteModalId">
                        <button type="button" onclick="closeModal('deleteModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Batal</button>
                        <button type="submit" class="h-10 px-4 bg-destructive text-destructive-foreground rounded-md text-sm font-medium hover:bg-destructive/90 transition-colors shadow-md">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    const booksData = <?php echo json_encode($books); ?>;
    const csrfToken = <?php echo json_encode($csrfToken); ?>;

    function openExportModal() {
        updateExportModalState();
        openModal('exportModal');
    }

    function updateExportModalState() {
        const periodeSelect = document.getElementById('exportPeriode');
        const limitSelect = document.getElementById('exportLimit');
        const formatSelect = document.getElementById('exportFormat');
        const customRange = document.getElementById('exportCustomRange');
        const fromDate = document.getElementById('exportFromDate');
        const toDate = document.getElementById('exportToDate');
        const summaryPeriode = document.getElementById('exportSummaryPeriode');
        const summaryLimit = document.getElementById('exportSummaryLimit');
        const summaryFormat = document.getElementById('exportSummaryFormat');
        if (!periodeSelect || !limitSelect || !formatSelect) return;

        const isCustom = periodeSelect.value === 'custom';
        if (customRange) customRange.classList.toggle('hidden', !isCustom);
        if (fromDate) {
            fromDate.disabled = !isCustom;
            fromDate.required = isCustom;
        }
        if (toDate) {
            toDate.disabled = !isCustom;
            toDate.required = isCustom;
        }

        let periodeLabel = periodeSelect.options[periodeSelect.selectedIndex].text;
        if (isCustom) {
            if ((fromDate?.value || '') !== '' && (toDate?.value || '') !== '') {
                periodeLabel = `${fromDate.value} s/d ${toDate.value}`;
            } else {
                periodeLabel = 'Kustom';
            }
        }

        if (summaryPeriode) summaryPeriode.textContent = periodeLabel;
        if (summaryLimit) summaryLimit.textContent = limitSelect.options[limitSelect.selectedIndex].text;
        if (summaryFormat) summaryFormat.textContent = formatSelect.options[formatSelect.selectedIndex].text;
    }

    function openDeleteModal(id, title) {
        const modalName = document.getElementById('deleteModalName');
        const modalId = document.getElementById('deleteModalId');
        if (!modalName || !modalId) return;

        modalName.textContent = `"${title}"`;
        modalId.value = String(id);
        openModal('deleteModal');
    }

    function openDetailModal(id) {
        const book = booksData.find(b => b.id === id);
        if (!book) return;

        const content = document.getElementById('detailContent');
        content.innerHTML = `
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-foreground">Detail Buku</h3>
            <button type="button" onclick="closeModal('detailModal')" class="p-1.5 rounded-lg hover:bg-muted">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        </div>
        <div class="space-y-4">
            <div class="flex gap-4">
                ${book.cover ? `<img src="<?php echo COVERS_PATH; ?>${book.cover}" alt="${book.judul}" class="w-24 h-36 rounded-xl object-cover shadow-md flex-shrink-0">` : '<div class="w-24 h-36 rounded-xl bg-muted flex items-center justify-center flex-shrink-0"><svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/30"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg></div>'}
                <div class="flex-1">
                    <span class="text-[10px] font-semibold text-primary bg-primary/10 px-2 py-0.5 rounded-full">${book.kategori}</span>
                    <h3 class="text-lg font-bold text-foreground mt-1">${book.judul}</h3>
                    <p class="text-sm text-muted-foreground">${book.pengarang}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9h18"></path><path d="M3 15h18"></path><path d="M5 9a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v6a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4V9Z"></path></svg>
                    <span>Penerbit: <strong class="text-foreground">${book.penerbit}</strong></span>
                </div>
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect><line x1="16" x2="16" y1="2" y2="6"></line><line x1="8" x2="8" y1="2" y2="6"></line><line x1="3" x2="21" y1="10" y2="10"></line></svg>
                    <span>Tahun: <strong class="text-foreground">${book.tahun}</strong></span>
                </div>
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5V2a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v3"></path><path d="M21 5v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5"></path><path d="M7 9h10"></path><path d="M7 13h10"></path></svg>
                    <span>ISBN: <strong class="text-foreground">${book.isbn}</strong></span>
                </div>
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg>
                    <span>Stok: <strong class="text-foreground">${book.stok}</strong> (${book.tersedia} tersedia)</span>
                </div>
            </div>
            ${book.sinopsis ? `<div><h4 class="text-sm font-semibold text-foreground mb-1">Sinopsis</h4><p class="text-sm text-muted-foreground leading-relaxed">${book.sinopsis}</p></div>` : ''}
        </div>
    `;

        openModal('detailModal');
    }

    function openPinjamModal(id) {
        const book = booksData.find(b => b.id === id);
        if (!book || Number(book.tersedia) < 1) return;

        // Calculate min and max dates
        const today = new Date();
        const minDate = today.toISOString().split('T')[0];
        const maxDate = new Date(today.getTime() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
        const defaultReturn = new Date(today.getTime() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];

        const content = document.getElementById('pinjamContent');
        content.innerHTML = `
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-foreground">Konfirmasi Peminjaman</h3>
            <button type="button" onclick="closeModal('pinjamModal')" class="p-1.5 rounded-lg hover:bg-muted">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        </div>
        <div class="space-y-4">
            <div class="flex gap-4 items-start">
                ${book.cover ? `<img src="<?php echo COVERS_PATH; ?>${book.cover}" alt="${book.judul}" class="w-16 h-24 rounded-xl object-cover shadow-sm flex-shrink-0">` : ''}
                <div>
                    <h3 class="font-bold text-foreground">${book.judul}</h3>
                    <p class="text-sm text-muted-foreground">${book.pengarang}</p>
                    <p class="text-xs text-muted-foreground mt-1">${book.tersedia} tersedia dari ${book.stok} stok</p>
                    <p class="text-xs text-primary mt-2">Setelah booking dikirim, stok langsung dicadangkan untukmu. Admin perpustakaan lalu mengonfirmasi saat buku fisik diserahkan.</p>
                </div>
            </div>
            <div class="bg-muted/50 rounded-xl p-3 text-sm space-y-2">
                <p class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect><line x1="16" x2="16" y1="2" y2="6"></line><line x1="8" x2="8" y1="2" y2="6"></line><line x1="3" x2="21" y1="10" y2="10"></line></svg>
                    Tanggal Pinjam: <strong class="text-foreground">${minDate}</strong>
                </p>
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect><line x1="16" x2="16" y1="2" y2="6"></line><line x1="8" x2="8" y1="2" y2="6"></line><line x1="3" x2="21" y1="10" y2="10"></line></svg>
                    <label for="tanggal_kembali" class="whitespace-nowrap">Batas Kembali:</label>
                    <input type="date" id="tanggal_kembali" name="tanggal_kembali" value="${defaultReturn}" min="${minDate}" max="${maxDate}" class="h-8 rounded-md border border-input bg-background px-2 text-sm font-semibold text-foreground focus:outline-none focus:ring-2 focus:ring-ring">
                </div>
            </div>
            <form method="POST" class="flex justify-end gap-2">
                <input type="hidden" name="action" value="pinjam">
                <input type="hidden" name="csrf_token" value="${csrfToken}">
                <input type="hidden" name="buku_id" value="${id}">
                <input type="hidden" name="tanggal_kembali" id="form_tanggal_kembali">
                <button type="button" onclick="closeModal('pinjamModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Batal</button>
                <button type="submit" onclick="document.getElementById('form_tanggal_kembali').value = document.getElementById('tanggal_kembali').value" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                    Konfirmasi Pinjam
                </button>
            </form>
        </div>
    `;

        openModal('pinjamModal');
    }

    <?php if ($isAdmin): ?>
        let stockModeActive = false;

        function revokePreviewObjectUrl(image) {
            const currentUrl = image.dataset.objectUrl || '';
            if (currentUrl !== '') {
                URL.revokeObjectURL(currentUrl);
                image.dataset.objectUrl = '';
            }
        }

        function renderBookCoverPreview(imageId, placeholderId, src = '') {
            const image = document.getElementById(imageId);
            const placeholder = document.getElementById(placeholderId);
            if (!image || !placeholder) return;

            if (src) {
                image.src = src;
                image.classList.remove('hidden');
                placeholder.classList.add('hidden');
                return;
            }

            image.removeAttribute('src');
            image.classList.add('hidden');
            placeholder.classList.remove('hidden');
        }

        function updateBookCoverPreview(input, imageId, placeholderId) {
            const image = document.getElementById(imageId);
            if (!image) return;

            revokePreviewObjectUrl(image);

            const file = input.files && input.files[0] ? input.files[0] : null;
            if (file) {
                const previewUrl = URL.createObjectURL(file);
                image.dataset.objectUrl = previewUrl;
                renderBookCoverPreview(imageId, placeholderId, previewUrl);
                return;
            }

            renderBookCoverPreview(imageId, placeholderId, input.dataset.currentSrc || '');
        }

        function resetAddBookModal() {
            const form = document.querySelector('#addModal form');
            const input = document.getElementById('addBookCoverInput');
            if (form) form.reset();
            if (input) {
                input.dataset.currentSrc = '';
            }
            const image = document.getElementById('addBookCoverPreview');
            if (image) revokePreviewObjectUrl(image);
            renderBookCoverPreview('addBookCoverPreview', 'addBookCoverPlaceholder');
        }

        function setStockValue(id, value) {
            const nextValue = Math.max(0, parseInt(value || '0', 10) || 0);
            document.querySelectorAll(`[data-book-id="${id}"]`).forEach((input) => {
                input.value = nextValue;
            });
            updateStockSummary();
        }

        function syncStockValue(id, value) {
            setStockValue(id, value);
        }

        function adjustStockValue(id, delta) {
            const current = document.querySelector(`[data-book-id="${id}"]`);
            if (!current) return;
            setStockValue(id, (parseInt(current.value || '0', 10) || 0) + delta);
        }

        function updateStockSummary() {
            const values = {};
            document.querySelectorAll('[data-book-id]').forEach((input) => {
                values[input.dataset.bookId] = Math.max(0, parseInt(input.value || '0', 10) || 0);
            });

            const changedEntries = Object.entries(values).filter(([, qty]) => qty > 0);
            const changedCount = changedEntries.length;
            const totalAdded = changedEntries.reduce((sum, [, qty]) => sum + qty, 0);

            const countEl = document.getElementById('stockChangeCount');
            const totalEl = document.getElementById('stockChangeTotal');
            const saveBtn = document.getElementById('stockSaveButton');

            if (countEl) countEl.textContent = `${changedCount} buku diubah`;
            if (totalEl) totalEl.textContent = `+${totalAdded} stok`;
            if (saveBtn) saveBtn.disabled = changedCount === 0;
        }

        function toggleStockMode() {
            stockModeActive = !stockModeActive;

            document.querySelectorAll('.stock-default-actions').forEach((el) => {
                el.classList.toggle('hidden', stockModeActive);
            });
            document.querySelectorAll('.stock-mode-controls').forEach((el) => {
                el.classList.toggle('hidden', !stockModeActive);
            });

            const floatingBar = document.getElementById('floating-stock-actions');
            const toggle = document.getElementById('stockModeToggle');
            const toggleText = document.getElementById('stockModeToggleText');
            const addBookButton = document.getElementById('addBookButton');

            if (floatingBar) floatingBar.classList.toggle('hidden', !stockModeActive);
            if (toggle) toggle.classList.toggle('bg-success', stockModeActive);
            if (toggle) toggle.classList.toggle('text-success-foreground', stockModeActive);
            if (toggleText) toggleText.textContent = stockModeActive ? 'Keluar Mode Stok' : 'Mode Stok';
            if (addBookButton) addBookButton.classList.toggle('hidden', stockModeActive);

            if (!stockModeActive) {
                document.querySelectorAll('[data-book-id]').forEach((input) => {
                    input.value = 0;
                });
            }

            updateStockSummary();
        }

        function submitStockBatch() {
            const updates = {};
            document.querySelectorAll('[data-book-id]').forEach((input) => {
                const qty = Math.max(0, parseInt(input.value || '0', 10) || 0);
                if (qty > 0) {
                    updates[input.dataset.bookId] = qty;
                }
            });

            if (Object.keys(updates).length === 0) {
                showToast('Belum ada stok yang ditambahkan.', 'warning');
                return;
            }

            document.getElementById('stockUpdatesField').value = JSON.stringify(updates);
            document.getElementById('stockBatchForm').submit();
        }

        function cancelStockMode() {
            if (!stockModeActive) return;
            stockModeActive = true;
            toggleStockMode();
        }

        function openEditModal(id) {
            const book = booksData.find(b => b.id === id);
            if (!book) return;

            document.getElementById('editId').value = book.id;
            document.getElementById('editJudul').value = book.judul;
            document.getElementById('editPengarang').value = book.pengarang;
            document.getElementById('editPenerbit').value = book.penerbit;
            document.getElementById('editTahun').value = book.tahun;
            document.getElementById('editIsbn').value = book.isbn;
            document.getElementById('editKategori').value = book.kategori;
            document.getElementById('editStok').value = book.stok;
            document.getElementById('editSinopsis').value = book.sinopsis || '';

            const input = document.getElementById('editCover');
            const image = document.getElementById('editBookCoverPreview');
            if (image) revokePreviewObjectUrl(image);
            if (input) {
                input.value = '';
                input.dataset.currentSrc = book.cover ? `<?php echo COVERS_PATH; ?>${book.cover}` : '';
            }
            renderBookCoverPreview('editBookCoverPreview', 'editBookCoverPlaceholder', input?.dataset.currentSrc || '');

            openModal('editModal');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const addInput = document.getElementById('addBookCoverInput');
            const editInput = document.getElementById('editCover');

            if (addInput) {
                addInput.addEventListener('change', function() {
                    updateBookCoverPreview(this, 'addBookCoverPreview', 'addBookCoverPlaceholder');
                });
            }

            if (editInput) {
                editInput.addEventListener('change', function() {
                    updateBookCoverPreview(this, 'editBookCoverPreview', 'editBookCoverPlaceholder');
                });
            }

            resetAddBookModal();
        });
    <?php endif; ?>

    <?php if ($detailBook): ?>
        document.addEventListener('DOMContentLoaded', function() {
            openDetailModal(<?php echo (int) $detailBook['id']; ?>);
        });
    <?php endif; ?>
</script>

<?php include BASE_PATH . '/includes/partials/footer.php'; ?>