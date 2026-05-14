<?php
/**
 * Halaman transaksi peminjaman.
 * Admin mengelola transaksi.
 * Siswa melihat dan membatalkan booking.
 */

require_once dirname(__DIR__, 2) . '/includes/app.php';
requireLogin();

if (getUserRole() !== 'siswa') {
    header('Location: ' . BASE_URL . '/admin/peminjaman/index.php');
    exit;
}

$userRole = getUserRole();
$userName = getUserName();
$isAdmin = false;
$csrfToken = generateCsrfToken();
// Perbarui status pinjaman.
syncOverdueLoans();

// Tangani aksi form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'konfirmasi' && $isAdmin) {
        try {
            confirmLoan((int) $_POST['id']);
            setFlash('success', 'Pengambilan dikonfirmasi! Buku sudah diserahkan.');
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        header('Location: peminjaman.php');
        exit;
    }
    
    if ($action === 'batalkan') {
        try {
            $loan = getLoanById((int) $_POST['id']);
            if (!$loan || ($loan['status'] ?? '') !== 'menunggu') {
                throw new RuntimeException('Booking tidak dapat dibatalkan.');
            }

            if (!$isAdmin && (int) ($loan['anggotaId'] ?? 0) !== (int) getCurrentMemberId()) {
                throw new RuntimeException('Anda tidak memiliki akses untuk membatalkan transaksi ini.');
            }

            cancelLoan((int) $_POST['id'], $isAdmin ? null : getCurrentMemberId());
            setFlash('success', 'Booking berhasil dibatalkan.');
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        header('Location: peminjaman.php');
        exit;
    }
    
    if ($action === 'kembalikan') {
        try {
            if (!$isAdmin) {
                throw new RuntimeException('Anda tidak memiliki akses untuk mengembalikan transaksi ini.');
            }

            $loan = getLoanById((int) $_POST['id']);
            if (!$loan || ($loan['status'] ?? '') === 'dikembalikan') {
                throw new RuntimeException('Transaksi tidak dapat dikembalikan.');
            }
            returnLoan((int) $_POST['id']);
            setFlash('success', 'Buku berhasil dikembalikan!');
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        header('Location: peminjaman.php');
        exit;
    }
    
    if ($action === 'add' && $isAdmin) {
        try {
            $tanggalKembali = inputValue($_POST['tanggal_kembali'] ?? '');
            $today = date('Y-m-d');
            if ($tanggalKembali === '' || strtotime($tanggalKembali) === false || $tanggalKembali < $today) {
                throw new RuntimeException('Tanggal kembali tidak valid.');
            }

            $loanId = createLoan((int) ($_POST['anggota_id'] ?? 0), (int) ($_POST['buku_id'] ?? 0), $tanggalKembali, 'menunggu');
            $loan = getLoanById($loanId);
            setFlash('success', 'Peminjaman dibuat! Kode: ' . ($loan['kodeTransaksi'] ?? '-'));
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        header('Location: peminjaman.php');
        exit;
    }
}

// Muat data referensi dan transaksi.
$members = getMembers();
$books = getBooks();
$transactions = getLoans($isAdmin ? [] : ['member_id' => getCurrentMemberId()]);
$filteredTransactions = $transactions;

// Search
$search = $_GET['search'] ?? '';
if ($search) {
    $filteredTransactions = array_filter($filteredTransactions, function($t) use ($search) {
        return stripos($t['bukuJudul'], $search) !== false ||
               stripos($t['anggotaNama'], $search) !== false ||
               stripos($t['kodeTransaksi'], $search) !== false;
    });
}

$statusFilter = $_GET['status'] ?? '';
$allowedStatusFilters = ['menunggu', 'dipinjam', 'terlambat', 'dikembalikan', 'dibatalkan'];
if (in_array($statusFilter, $allowedStatusFilters, true)) {
    $filteredTransactions = array_filter($filteredTransactions, function($t) use ($statusFilter) {
        return $t['status'] === $statusFilter;
    });
}

$sortOrder = ($_GET['sort'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
$filteredTransactions = array_values($filteredTransactions);
usort($filteredTransactions, function($a, $b) use ($sortOrder) {
    $dateA = strtotime($a['tanggalPinjam'] ?? '1970-01-01');
    $dateB = strtotime($b['tanggalPinjam'] ?? '1970-01-01');

    if ($dateA === $dateB) {
        return $sortOrder === 'asc'
            ? (($a['id'] ?? 0) <=> ($b['id'] ?? 0))
            : (($b['id'] ?? 0) <=> ($a['id'] ?? 0));
    }

    return $sortOrder === 'asc'
        ? ($dateA <=> $dateB)
        : ($dateB <=> $dateA);
});

// Get transaction for detail modal auto-open
$detailTransaction = null;
if (isset($_GET['detail'])) {
    $detailId = (int) $_GET['detail'];
    foreach ($transactions as $transaction) {
        if ($transaction['id'] === $detailId) {
            $belongsToUser = $isAdmin || (int) ($transaction['anggotaId'] ?? 0) === (int) getCurrentMemberId();
            if ($belongsToUser) {
                $detailTransaction = $transaction;
            }
            break;
        }
    }
}

// Status config
$statusConfig = [
    'menunggu' => ['label' => 'Menunggu Diambil', 'color' => 'bg-warning/10 text-warning'],
    'dipinjam' => ['label' => 'Dipinjam', 'color' => 'bg-primary/10 text-primary'],
    'dikembalikan' => ['label' => 'Dikembalikan', 'color' => 'bg-success/10 text-success'],
    'terlambat' => ['label' => 'Terlambat', 'color' => 'bg-destructive/10 text-destructive'],
    'dibatalkan' => ['label' => 'Dibatalkan', 'color' => 'bg-muted text-muted-foreground'],
];

function getTransactionStatusPresentation(array $transaction, array $statusConfig): array {
    return $statusConfig[$transaction['status']] ?? ['label' => ucfirst($transaction['status']), 'color' => 'bg-muted text-muted-foreground'];
}

$statusFilters = [
    '' => 'Semua',
    'menunggu' => 'Menunggu',
    'dipinjam' => 'Dipinjam',
    'terlambat' => 'Terlambat',
    'dikembalikan' => 'Dikembalikan',
    'dibatalkan' => 'Dibatalkan',
];
$sortOptions = [
    'desc' => 'Terbaru dulu',
    'asc' => 'Terlama dulu',
];

$isReturnedView = $statusFilter === 'dikembalikan';

$pageTitle = 'Transaksi Peminjaman';
$currentPage = 'peminjaman';
// Render layout halaman.
include BASE_PATH . '/includes/partials/header.php';
?>

<div class="min-h-screen bg-background">
    <?php include BASE_PATH . '/includes/partials/sidebar.php'; ?>
    
    <main class="xl:ml-64 p-4 sm:p-6 xl:p-8 pt-20 sm:pt-24 xl:pt-8">
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold text-foreground">Transaksi Peminjaman</h2>
                    <p class="text-sm text-muted-foreground mt-0.5"><?php echo count($filteredTransactions); ?> transaksi</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                    <div class="relative flex-1 sm:w-64">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.3-4.3"></path>
                        </svg>
                        <input 
                            type="text" 
                            placeholder="Cari buku, anggota, atau kode..." 
                            value="<?php echo sanitize($search); ?>"
                            class="w-full h-10 rounded-md border border-input bg-background pl-9 pr-3 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                            onchange="window.location.href='?search='+encodeURIComponent(this.value)+'&status=<?php echo urlencode($statusFilter); ?>&sort=<?php echo urlencode($sortOrder); ?>'"
                        >
                    </div>
                    <details class="relative">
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
                                <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-2">Status</p>
                                <div class="flex gap-2 flex-wrap">
                                    <?php foreach ($statusFilters as $value => $label): ?>
                                    <a
                                        href="?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($value); ?>&sort=<?php echo urlencode($sortOrder); ?>"
                                        class="px-3 py-1.5 rounded-full text-xs font-semibold transition-all <?php echo $statusFilter === $value ? 'bg-primary text-primary-foreground shadow-md' : 'bg-muted text-muted-foreground hover:bg-secondary'; ?>"
                                    >
                                        <?php echo $label; ?>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="border-t border-border pt-3">
                                <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground mb-2">Urutkan</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <?php foreach ($sortOptions as $value => $label): ?>
                                    <a
                                        href="?search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>&sort=<?php echo urlencode($value); ?>"
                                        class="px-3 py-2 rounded-xl text-xs font-semibold text-center transition-all <?php echo $sortOrder === $value ? 'bg-primary text-primary-foreground shadow-md' : 'bg-muted text-muted-foreground hover:bg-secondary'; ?>"
                                    >
                                        <?php echo $label; ?>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </details>
                    <button type="button" onclick="openExportModal()" aria-label="Export Peminjaman" class="h-10 w-10 sm:w-auto sm:px-4 rounded-md border border-input bg-background text-sm font-medium hover:bg-muted transition-colors flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3v12"></path>
                            <path d="m7 10 5 5 5-5"></path>
                            <path d="M5 21h14"></path>
                        </svg>
                        <span class="hidden sm:inline">Export</span>
                    </button>
                    <?php if ($isAdmin && !$isReturnedView): ?>
                    <button type="button" onclick="resetAdminLoanModal();openModal('addModal')" id="addLoanButton" aria-label="Pinjam Baru" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14"></path>
                            <path d="M12 5v14"></path>
                        </svg>
                        Pinjam Baru
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Guide for siswa -->
            <?php if (!$isAdmin && !$isReturnedView): ?>
            <button type="button" onclick="openModal('guideModal')" aria-label="Cara Meminjam Buku" class="inline-flex items-center gap-2 text-sm text-primary hover:text-primary/80 font-medium transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M12 16v-4"></path>
                    <path d="M12 8h.01"></path>
                </svg>
                Cara Meminjam Buku
            </button>
            <?php endif; ?>
            <div class="grid gap-3 md:hidden">
                <?php foreach ($filteredTransactions as $t): ?>
                <?php
                $sc = getTransactionStatusPresentation($t, $statusConfig);
                $mobileInfoStatus = null;
                if ($t['status'] === 'menunggu') {
                    if ($isAdmin) {
                        $mobileInfoStatus = 'Stok sudah dicadangkan. Menunggu konfirmasi admin perpustakaan.';
                    } else {
                        $mobileInfoStatus = 'Stok sudah dicadangkan. Tunjukkan ID transaksi ini ke petugas perpustakaan untuk proses konfirmasi.';
                    }
                } elseif ($t['status'] === 'dibatalkan') {
                    $mobileInfoStatus = 'Booking dibatalkan.';
                }
                $mobileReturnLabel = $t['status'] === 'dikembalikan' ? 'Dikembalikan' : 'Kembali';
                ?>
                <div class="bg-card rounded-2xl border border-border shadow-sm p-4 space-y-4">
                    <div class="flex items-start gap-3">
                        <?php if ($t['bukuCover']): ?>
                        <img src="<?php echo COVERS_PATH . $t['bukuCover']; ?>" alt="<?php echo $t['bukuJudul']; ?>" class="w-14 h-20 rounded-xl object-cover shadow-sm flex-shrink-0">
                        <?php else: ?>
                        <div class="w-14 h-20 rounded-xl bg-muted flex items-center justify-center flex-shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/40">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                            </svg>
                        </div>
                        <?php endif; ?>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-card-foreground leading-tight"><?php echo $t['bukuJudul']; ?></p>
                                    <p class="text-xs text-muted-foreground mt-1 font-mono"><?php echo $t['kodeTransaksi']; ?></p>
                                </div>
                                <span class="shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold <?php echo $sc['color']; ?>"><?php echo $sc['label']; ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-sm">
                        <div class="flex items-start gap-3">
                            <span class="w-24 shrink-0 text-muted-foreground">Peminjam</span>
                            <span class="flex-1 font-medium text-foreground"><?php echo $t['anggotaNama']; ?></span>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-24 shrink-0 text-muted-foreground">Pinjam</span>
                            <span class="flex-1 font-medium text-foreground"><?php echo $t['tanggalPinjam']; ?></span>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-24 shrink-0 text-muted-foreground"><?php echo $mobileReturnLabel; ?></span>
                            <span class="flex-1 font-medium text-foreground"><?php echo $t['status'] === 'dikembalikan' ? ($t['tanggalDikembalikan'] ?? '-') : $t['tanggalKembali']; ?></span>
                        </div>
                        <?php if (!empty($t['fineInfo'])): ?>
                        <div class="flex items-start gap-3 pt-2 border-t border-border/70">
                            <span class="w-24 shrink-0 text-muted-foreground">Info denda</span>
                            <span class="flex-1 font-medium text-destructive"><?php echo $t['fineInfo']; ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($mobileInfoStatus): ?>
                        <div class="flex items-start gap-3 <?php echo empty($t['fineInfo']) ? 'pt-2 border-t border-border/70' : ''; ?>">
                            <span class="w-24 shrink-0 text-muted-foreground">Info status</span>
                            <span class="flex-1 text-muted-foreground"><?php echo $mobileInfoStatus; ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($t['status'] === 'menunggu' && $isAdmin): ?>
                    <div class="space-y-2">
                        <div class="grid grid-cols-2 gap-2">
                            <form method="POST">
                                <input type="hidden" name="action" value="konfirmasi">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                <button type="submit" class="w-full h-10 rounded-xl text-sm font-medium transition-colors flex items-center justify-center gap-1.5 bg-primary text-primary-foreground hover:bg-primary/90">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M7 8h10"></path><path d="M7 12h6"></path></svg>
                                    Konfirmasi
                                </button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="action" value="batalkan">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                <button type="submit" class="w-full h-10 rounded-xl border border-destructive/30 bg-destructive/10 text-sm font-medium text-destructive hover:bg-destructive/15 transition-colors">Batalkan</button>
                            </form>
                        </div>
                        <button type="button" onclick="openDetailModal(<?php echo $t['id']; ?>)" class="w-full h-10 border border-input bg-background rounded-xl text-sm font-medium hover:bg-muted transition-colors">Detail</button>
                    </div>
                    <?php elseif ($t['status'] === 'menunggu' && !$isAdmin): ?>
                    <div class="space-y-2">
                        <form method="POST">
                            <input type="hidden" name="action" value="batalkan">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                            <button type="submit" class="w-full h-10 rounded-xl border border-destructive/30 bg-destructive/10 text-sm font-medium text-destructive hover:bg-destructive/15 transition-colors">Batalkan</button>
                        </form>
                        <button type="button" onclick="openDetailModal(<?php echo $t['id']; ?>)" class="w-full h-10 border border-input bg-background rounded-xl text-sm font-medium hover:bg-muted transition-colors">Detail</button>
                    </div>
                    <?php elseif ($isAdmin && in_array($t['status'], ['dipinjam', 'terlambat'])): ?>
                    <div class="space-y-2">
                        <button type="button" onclick="openReturnModal(<?php echo $t['id']; ?>)" class="w-full h-10 rounded-xl border border-input bg-background text-sm font-medium hover:bg-muted transition-colors">Kembalikan</button>
                        <button type="button" onclick="openDetailModal(<?php echo $t['id']; ?>)" class="w-full h-10 border border-input bg-background rounded-xl text-sm font-medium hover:bg-muted transition-colors">Detail</button>
                    </div>
                    <?php else: ?>
                    <button type="button" onclick="openDetailModal(<?php echo $t['id']; ?>)" class="w-full h-10 border border-input bg-background rounded-xl text-sm font-medium hover:bg-muted transition-colors">Detail</button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php if (count($filteredTransactions) === 0): ?>
                <div class="text-center py-10 text-muted-foreground bg-card rounded-2xl border border-border shadow-sm">Tidak ada transaksi.</div>
                <?php endif; ?>
            </div>

            <!-- Table -->
            <div class="hidden md:block bg-card rounded-2xl border border-border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-border bg-muted/50">
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground">ID Transaksi</th>
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground">Buku</th>
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground hidden md:table-cell">Peminjam</th>
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground hidden lg:table-cell">Tgl Pinjam</th>
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground">Pinjam / Kembali</th>
                                <th class="text-center px-4 py-3 font-semibold text-muted-foreground">Status</th>
                                <th class="text-center px-4 py-3 font-semibold text-muted-foreground">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php foreach ($filteredTransactions as $t): ?>
                            <?php $sc = getTransactionStatusPresentation($t, $statusConfig); ?>
                            <tr class="hover:bg-muted/30 transition-colors cursor-pointer" onclick="openDetailModal(<?php echo $t['id']; ?>)">
                                <td class="px-4 py-3">
                                    <span class="font-mono text-xs font-semibold bg-muted px-2 py-1 rounded-lg text-foreground"><?php echo $t['kodeTransaksi']; ?></span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <?php if ($t['bukuCover']): ?>
                                        <img src="<?php echo COVERS_PATH . $t['bukuCover']; ?>" alt="<?php echo $t['bukuJudul']; ?>" class="w-8 h-11 rounded-lg object-cover shadow-sm flex-shrink-0">
                                        <?php else: ?>
                                        <div class="w-8 h-11 rounded-lg bg-muted flex items-center justify-center flex-shrink-0">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/40">
                                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                            </svg>
                                        </div>
                                        <?php endif; ?>
                                        <span class="font-medium text-card-foreground"><?php echo $t['bukuJudul']; ?></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground hidden md:table-cell"><?php echo $t['anggotaNama']; ?></td>
                                <td class="px-4 py-3 text-muted-foreground hidden lg:table-cell"><?php echo $t['tanggalPinjam']; ?></td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    <?php echo $t['tanggalPinjam']; ?>
                                    <div class="text-[11px] text-muted-foreground mt-1"><?php echo $t['status'] === 'dikembalikan' ? 'Dikembalikan: ' . ($t['tanggalDikembalikan'] ?? '-') : 'Kembali: ' . $t['tanggalKembali']; ?></div>
                                    <?php if (!empty($t['fineInfo'])): ?>
                                    <div class="text-[11px] font-semibold text-destructive mt-1"><?php echo $t['fineInfo']; ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?php echo $sc['color']; ?>">
                                        <?php echo $sc['label']; ?>
                                    </span>
                                    <?php if (!empty($t['queueNote'])): ?>
                                    <div class="text-[11px] text-muted-foreground mt-1"><?php echo $t['queueNote']; ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex flex-col items-stretch justify-center gap-1.5" onclick="event.stopPropagation()">
                                        <?php if ($isAdmin && $t['status'] === 'menunggu'): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="action" value="konfirmasi">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                            <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                            <button type="submit" class="h-8 px-3 border rounded-md text-xs font-medium transition-colors flex items-center gap-1 bg-primary text-primary-foreground hover:bg-primary/90 border-primary">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M7 8h10"></path><path d="M7 12h6"></path></svg>
                                                Konfirmasi
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        <?php if ($t['status'] === 'menunggu'): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="action" value="batalkan">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                            <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                            <button type="submit" class="h-8 px-3 border border-destructive/30 bg-destructive/10 rounded-md text-xs font-medium text-destructive hover:bg-destructive/15 transition-colors flex items-center gap-1">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
                                                Batalkan
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($isAdmin && in_array($t['status'], ['dipinjam', 'terlambat'])): ?>
                                        <button type="button" onclick="openReturnModal(<?php echo $t['id']; ?>)" class="h-8 px-3 border border-input bg-background rounded-md text-xs font-medium hover:bg-muted transition-colors flex items-center gap-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7 4-4 4 4 4"></path><path d="M3 8h14a4 4 0 0 1 0 8h-1"></path></svg>
                                            Kembalikan
                                        </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($t['status'] === 'menunggu' && !$isAdmin): ?>
                                        <button type="button" onclick="copyKode('<?php echo $t['kodeTransaksi']; ?>')" class="h-8 px-3 border border-input bg-background rounded-md text-xs font-medium hover:bg-muted transition-colors flex items-center gap-1">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path></svg>
                                            Salin ID
                                        </button>
                                        <?php endif; ?>
                                        
                                        <?php if (in_array($t['status'], ['dikembalikan', 'dibatalkan'], true)): ?>
                                        <span class="text-xs text-muted-foreground">—</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (count($filteredTransactions) === 0): ?>
                            <tr>
                                <td colspan="7" class="text-center py-12 text-muted-foreground">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto mb-2 opacity-30">
                                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                    </svg>
                                    Tidak ada transaksi.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<div id="exportModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('exportModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-lg pointer-events-auto animate-fade-in">
            <form method="GET" action="export.php" class="p-6 space-y-5">
                <input type="hidden" name="dataset" value="loans">
                <input type="hidden" name="search" value="<?php echo sanitize($search); ?>">
                <input type="hidden" name="status" value="<?php echo sanitize($statusFilter); ?>">
                <input type="hidden" name="sort" value="<?php echo sanitize($sortOrder); ?>">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-foreground">Export Data Peminjaman</h3>
                        <p class="text-sm text-muted-foreground mt-1">Pilih periode, jumlah data, dan format file export.</p>
                    </div>
                    <button type="button" onclick="closeModal('exportModal')" class="p-1.5 rounded-lg hover:bg-muted">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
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
                    <p class="text-muted-foreground">Sumber: <span class="text-foreground font-medium">Data Peminjaman</span></p>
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

<!-- Detail Modal -->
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

<!-- Return Confirmation Modal -->
<div id="returnModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('returnModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-md pointer-events-auto animate-fade-in">
            <div class="p-6" id="returnContent">
                <!-- Content loaded via JS -->
            </div>
        </div>
    </div>
</div>

<!-- Guide Modal -->
<div id="guideModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('guideModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-xl pointer-events-auto animate-fade-in">
            <div class="flex items-center justify-between p-6 border-b border-border">
                <h3 class="text-lg font-bold text-foreground flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M12 16v-4"></path>
                        <path d="M12 8h.01"></path>
                    </svg>
                    Cara Meminjam Buku
                </h3>
                <button type="button" onclick="closeModal('guideModal')" class="p-1.5 rounded-lg hover:bg-muted">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-6">
                <div class="bg-muted/50 border border-border rounded-xl p-4 text-center">
                    <div class="w-8 h-8 rounded-full bg-primary text-primary-foreground flex items-center justify-center text-sm font-bold mx-auto mb-2">1</div>
                    <div class="text-primary mb-1 flex justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg>
                    </div>
                    <h4 class="text-sm font-semibold text-foreground">Pilih Buku</h4>
                    <p class="text-xs text-muted-foreground mt-1">Buka Katalog Buku dan klik 'Pinjam Buku' pada buku yang masih tersedia</p>
                </div>
                <div class="bg-muted/50 border border-border rounded-xl p-4 text-center">
                    <div class="w-8 h-8 rounded-full bg-primary text-primary-foreground flex items-center justify-center text-sm font-bold mx-auto mb-2">2</div>
                    <div class="text-primary mb-1 flex justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="9" y2="9"></line><line x1="4" x2="20" y1="15" y2="15"></line><line x1="10" x2="8" y1="3" y2="21"></line><line x1="16" x2="14" y1="3" y2="21"></line></svg>
                    </div>
                    <h4 class="text-sm font-semibold text-foreground">Dapat ID Transaksi</h4>
                    <p class="text-xs text-muted-foreground mt-1">Setelah booking, kamu mendapat kode transaksi unik untuk dilihat petugas</p>
                </div>
                <div class="bg-muted/50 border border-border rounded-xl p-4 text-center">
                    <div class="w-8 h-8 rounded-full bg-primary text-primary-foreground flex items-center justify-center text-sm font-bold mx-auto mb-2">3</div>
                    <div class="text-primary mb-1 flex justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7 4-4 4 4 4"></path><path d="M3 8h14a4 4 0 0 1 0 8h-1"></path></svg>
                    </div>
                    <h4 class="text-sm font-semibold text-foreground">Ke Perpustakaan</h4>
                    <p class="text-xs text-muted-foreground mt-1">Datang ke perpustakaan dan tunjukkan ID Transaksi ke petugas</p>
                </div>
                <div class="bg-muted/50 border border-border rounded-xl p-4 text-center">
                    <div class="w-8 h-8 rounded-full bg-primary text-primary-foreground flex items-center justify-center text-sm font-bold mx-auto mb-2">4</div>
                    <div class="text-primary mb-1 flex justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path></svg>
                    </div>
                    <h4 class="text-sm font-semibold text-foreground">Ambil Buku</h4>
                    <p class="text-xs text-muted-foreground mt-1">Petugas memverifikasi & menyerahkan buku fisik</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Add Modal -->
<div id="addModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('addModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-3xl pointer-events-auto animate-fade-in max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b border-border">
                <h3 class="text-lg font-bold text-card-foreground">Peminjaman Baru</h3>
                <button type="button" onclick="closeModal('addModal')" class="p-1.5 rounded-lg hover:bg-muted">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <form method="POST" id="adminBorrowForm" class="px-6 pb-6 pt-3 space-y-4">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="anggota_id" id="adminMemberId">
                <input type="hidden" name="buku_id" id="adminBookId">

                <div class="space-y-1">
                    <label for="adminMemberSearchInput" class="text-sm font-medium text-foreground">Anggota</label>
                    <div class="relative">
                        <input type="text" id="adminMemberSearchInput" autocomplete="off" placeholder="Klik lalu cari anggota, NIS, atau kelas" class="w-full h-11 rounded-xl border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        <div id="adminMemberResults" class="hidden absolute left-0 right-0 top-[calc(100%+0.5rem)] z-20 rounded-2xl border border-border bg-card shadow-xl max-h-64 overflow-y-auto"></div>
                    </div>
                    <div id="adminMemberSummary" class="rounded-2xl border border-border bg-muted/30 p-3.5"></div>
                </div>

                <div class="space-y-1">
                    <label for="adminBookSearchInput" class="text-sm font-medium text-foreground">Buku</label>
                    <div class="relative">
                        <input type="text" id="adminBookSearchInput" autocomplete="off" placeholder="Klik lalu cari judul, pengarang, atau kategori" class="w-full h-11 rounded-xl border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        <div id="adminBookResults" class="hidden absolute left-0 right-0 top-[calc(100%+0.5rem)] z-20 rounded-2xl border border-border bg-card shadow-xl max-h-72 overflow-y-auto"></div>
                    </div>
                    <div id="adminBookSummary" class="rounded-2xl border border-border bg-muted/30 p-3.5"></div>
                </div>

                <div class="rounded-2xl border border-border bg-muted/30 p-4 space-y-3">
                    <h4 class="text-sm font-semibold text-foreground">Info Transaksi</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                        <div>
                            <p class="text-xs uppercase tracking-wider text-muted-foreground">Tanggal Pinjam</p>
                            <p id="adminLoanTanggalPinjam" class="mt-1 font-semibold text-foreground"><?php echo date('Y-m-d'); ?></p>
                        </div>
                        <div>
                            <label for="adminLoanTanggalKembali" class="text-xs uppercase tracking-wider text-muted-foreground">Tanggal Kembali</label>
                            <input type="date" name="tanggal_kembali" id="adminLoanTanggalKembali" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" min="<?php echo date('Y-m-d'); ?>" class="mt-1 w-full h-11 rounded-xl border border-input bg-background px-3 text-sm font-semibold text-foreground focus:outline-none focus:ring-2 focus:ring-ring">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal('addModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Batal</button>
                    <button type="submit" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md">Pinjam</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const transactionsData = <?php echo json_encode(array_values($transactions)); ?>;
const anggotaData = <?php echo json_encode($isAdmin ? array_values($members) : []); ?>;
const bukuData = <?php echo json_encode(array_values($books)); ?>;
const statusConfig = <?php echo json_encode($statusConfig); ?>;
const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;
const csrfToken = <?php echo json_encode($csrfToken); ?>;
const adminLoanToday = <?php echo json_encode(date('Y-m-d')); ?>;
const adminLoanDefaultReturn = <?php echo json_encode(date('Y-m-d', strtotime('+7 days'))); ?>;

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

function escapeAdminBorrowHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
}

function renderAdminMemberSummary(member = null) {
    const container = document.getElementById('adminMemberSummary');
    if (!container) return;

    if (!member) {
        container.innerHTML = `
            <div class="text-sm text-muted-foreground">
                Pilih anggota untuk melihat detail anggota.
            </div>
        `;
        return;
    }

    const photo = member.foto
        ? `<img src="${escapeAdminBorrowHtml(member.foto)}" alt="${escapeAdminBorrowHtml(member.nama)}" class="w-16 h-16 rounded-full object-cover shadow-sm flex-shrink-0">`
        : `<div class="w-16 h-16 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0"><span class="text-xl font-bold text-primary">${escapeAdminBorrowHtml((member.nama || '?').charAt(0).toUpperCase())}</span></div>`;

    container.innerHTML = `
        <div class="flex gap-4 items-start">
            ${photo}
            <div class="space-y-1 text-sm min-w-0">
                <p class="font-semibold text-foreground">${escapeAdminBorrowHtml(member.nama)}</p>
                <p class="text-muted-foreground">NIS: ${escapeAdminBorrowHtml(member.nis)} · ${escapeAdminBorrowHtml(member.kelas || '-')}</p>
                <p class="text-muted-foreground">Email: ${escapeAdminBorrowHtml(member.email || '-')}</p>
                <p class="text-muted-foreground">Telepon: ${escapeAdminBorrowHtml(member.telepon || '-')}</p>
                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold ${member.status === 'aktif' ? 'bg-success/10 text-success' : 'bg-muted text-muted-foreground'}">${escapeAdminBorrowHtml(member.status)}</span>
            </div>
        </div>
    `;
}

function renderAdminBookSummary(book = null) {
    const container = document.getElementById('adminBookSummary');
    if (!container) return;

    if (!book) {
        container.innerHTML = `
            <div class="text-sm text-muted-foreground">
                Pilih buku untuk melihat detail buku.
            </div>
        `;
        return;
    }

    const cover = book.cover
        ? `<img src="<?php echo COVERS_PATH; ?>${escapeAdminBorrowHtml(book.cover)}" alt="${escapeAdminBorrowHtml(book.judul)}" class="w-20 h-28 rounded-xl object-cover shadow-sm flex-shrink-0">`
        : `<div class="w-20 h-28 rounded-xl bg-muted flex items-center justify-center flex-shrink-0"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/40"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg></div>`;

    container.innerHTML = `
        <div class="flex gap-4 items-start">
            ${cover}
            <div class="space-y-1 text-sm min-w-0 flex-1">
                <p class="font-semibold text-foreground">${escapeAdminBorrowHtml(book.judul)}</p>
                <p class="text-muted-foreground">${escapeAdminBorrowHtml(book.pengarang)} · ${escapeAdminBorrowHtml(book.penerbit)} · ${escapeAdminBorrowHtml(String(book.tahun || '-'))}</p>
                <p class="text-muted-foreground">ISBN: ${escapeAdminBorrowHtml(book.isbn || '-')}</p>
                <p class="text-muted-foreground">Kategori: ${escapeAdminBorrowHtml(book.kategori || '-')}</p>
                <p class="text-muted-foreground">Stok: ${escapeAdminBorrowHtml(String(book.stok ?? 0))} · Tersedia: ${escapeAdminBorrowHtml(String(book.tersedia ?? 0))}</p>
                <div class="pt-2 border-t border-border/70">
                    <p class="text-xs uppercase tracking-wider text-muted-foreground mb-1">Sinopsis</p>
                    <p class="text-sm text-muted-foreground leading-relaxed">${escapeAdminBorrowHtml(book.sinopsis || 'Belum ada sinopsis.')}</p>
                </div>
            </div>
        </div>
    `;
}

function getAdminMemberOptions(query = '') {
    const normalized = query.trim().toLowerCase();
    const base = anggotaData.filter((member) => member.status === 'aktif');
    if (normalized === '') return base;
    return base.filter((member) => [member.nama, member.nis, member.kelas].some((value) => String(value || '').toLowerCase().includes(normalized)));
}

function getAdminBookOptions(query = '') {
    const normalized = query.trim().toLowerCase();
    const base = bukuData.filter((book) => Number(book.tersedia || 0) > 0);
    if (normalized === '') return base;
    return base.filter((book) => [book.judul, book.pengarang, book.kategori].some((value) => String(value || '').toLowerCase().includes(normalized)));
}

function renderAdminMemberResults(query = '') {
    const container = document.getElementById('adminMemberResults');
    if (!container) return;
    const items = getAdminMemberOptions(query);
    if (items.length === 0) {
        container.innerHTML = '<div class="px-3 py-3 text-sm text-muted-foreground">Tidak ada anggota yang cocok.</div>';
        return;
    }
    container.innerHTML = items.map((member) => `
        <button type="button" data-member-id="${member.id}" class="w-full text-left px-3 py-3 hover:bg-muted transition-colors border-b border-border last:border-b-0">
            <p class="text-sm font-semibold text-foreground">${escapeAdminBorrowHtml(member.nama)}</p>
            <p class="text-xs text-muted-foreground">${escapeAdminBorrowHtml(member.nis)} · ${escapeAdminBorrowHtml(member.kelas || '-')}</p>
        </button>
    `).join('');
    container.querySelectorAll('[data-member-id]').forEach((button) => {
        button.addEventListener('click', () => selectAdminMember(Number(button.dataset.memberId)));
    });
}

function renderAdminBookResults(query = '') {
    const container = document.getElementById('adminBookResults');
    if (!container) return;
    const items = getAdminBookOptions(query);
    if (items.length === 0) {
        container.innerHTML = '<div class="px-3 py-3 text-sm text-muted-foreground">Tidak ada buku tersedia yang cocok.</div>';
        return;
    }
    container.innerHTML = items.map((book) => `
        <button type="button" data-book-id="${book.id}" class="w-full text-left px-3 py-3 hover:bg-muted transition-colors border-b border-border last:border-b-0">
            <p class="text-sm font-semibold text-foreground">${escapeAdminBorrowHtml(book.judul)}</p>
            <p class="text-xs text-muted-foreground">${escapeAdminBorrowHtml(book.pengarang)} · tersedia ${escapeAdminBorrowHtml(String(book.tersedia ?? 0))}</p>
        </button>
    `).join('');
    container.querySelectorAll('[data-book-id]').forEach((button) => {
        button.addEventListener('click', () => selectAdminBook(Number(button.dataset.bookId)));
    });
}

function selectAdminMember(id) {
    const member = anggotaData.find((item) => Number(item.id) === Number(id));
    const input = document.getElementById('adminMemberSearchInput');
    const hidden = document.getElementById('adminMemberId');
    const results = document.getElementById('adminMemberResults');
    if (!member || !input || !hidden || !results) return;
    hidden.value = String(member.id);
    input.value = `${member.nama} (${member.nis})`;
    results.classList.add('hidden');
    renderAdminMemberSummary(member);
}

function selectAdminBook(id) {
    const book = bukuData.find((item) => Number(item.id) === Number(id));
    const input = document.getElementById('adminBookSearchInput');
    const hidden = document.getElementById('adminBookId');
    const results = document.getElementById('adminBookResults');
    if (!book || !input || !hidden || !results) return;
    hidden.value = String(book.id);
    input.value = `${book.judul} (${book.pengarang})`;
    results.classList.add('hidden');
    renderAdminBookSummary(book);
}

function resetAdminLoanModal() {
    const form = document.getElementById('adminBorrowForm');
    const memberInput = document.getElementById('adminMemberSearchInput');
    const memberHidden = document.getElementById('adminMemberId');
    const bookInput = document.getElementById('adminBookSearchInput');
    const bookHidden = document.getElementById('adminBookId');
    const memberResults = document.getElementById('adminMemberResults');
    const bookResults = document.getElementById('adminBookResults');
    const returnInput = document.getElementById('adminLoanTanggalKembali');
    const pinjamInfo = document.getElementById('adminLoanTanggalPinjam');

    if (form) form.reset();
    if (memberInput) memberInput.value = '';
    if (memberHidden) memberHidden.value = '';
    if (bookInput) bookInput.value = '';
    if (bookHidden) bookHidden.value = '';
    if (memberResults) memberResults.classList.add('hidden');
    if (bookResults) bookResults.classList.add('hidden');
    if (returnInput) returnInput.value = adminLoanDefaultReturn;
    if (pinjamInfo) pinjamInfo.textContent = adminLoanToday;

    renderAdminMemberSummary();
    renderAdminBookSummary();
}

function bindAdminBorrowPicker(inputId, resultsId, renderFn) {
    const input = document.getElementById(inputId);
    const results = document.getElementById(resultsId);
    if (!input || !results) return;

    input.addEventListener('focus', () => {
        results.classList.remove('hidden');
        renderFn(input.value);
    });

    input.addEventListener('click', () => {
        results.classList.remove('hidden');
        renderFn(input.value);
    });

    input.addEventListener('input', () => {
        results.classList.remove('hidden');
        renderFn(input.value);
    });

    input.addEventListener('blur', () => {
        window.setTimeout(() => results.classList.add('hidden'), 150);
    });
}

function openDetailModal(id) {
    const t = transactionsData.find(tx => tx.id === id);
    if (!t) return;
    
    const anggota = isAdmin ? anggotaData.find(a => a.id === t.anggotaId) : null;
    const buku = bukuData.find(b => b.id === t.bukuId);
    const sc = statusConfig[t.status];
    
    const content = document.getElementById('detailContent');
    content.innerHTML = `
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-foreground">Detail Transaksi</h3>
            <button type="button" onclick="closeModal('detailModal')" class="p-1.5 rounded-lg hover:bg-muted">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        </div>
        <div class="space-y-5">
            <div class="bg-muted/50 rounded-xl p-4 flex items-center justify-between">
                <div>
                    <p class="text-xs text-muted-foreground uppercase tracking-wider font-semibold">ID Transaksi</p>
                    <p class="text-lg font-mono font-bold text-foreground mt-0.5">${t.kodeTransaksi}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="copyKode('${t.kodeTransaksi}')" class="h-8 px-3 bg-muted hover:bg-secondary rounded-md text-xs font-medium transition-colors flex items-center gap-1">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"></rect><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"></path></svg>
                    </button>
                    <span class="px-3 py-1 rounded-full text-xs font-bold ${sc.color}">${sc.label}</span>
                </div>
            </div>
            
            ${t.status === 'menunggu' && !isAdmin ? `
            <div class="bg-warning/10 border border-warning/30 rounded-xl p-4">
                <div class="flex items-start gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-warning flex-shrink-0 mt-0.5">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M12 16v-4"></path>
                        <path d="M12 8h.01"></path>
                    </svg>
                    <div>
                        <p class="font-semibold text-foreground text-sm">Tunjukkan ID ini ke petugas</p>
                        <p class="text-xs text-muted-foreground mt-1">Datang ke perpustakaan dan tunjukkan kode <strong class="font-mono">${t.kodeTransaksi}</strong> ke petugas untuk mengambil buku fisik.</p>
                    </div>
                </div>
            </div>
            ` : ''}
            
            ${t.queueNote ? `
            <div class="bg-muted/40 border border-border rounded-xl p-4">
                <p class="text-sm font-semibold text-foreground">Status Booking</p>
                <p class="text-xs text-muted-foreground mt-1">${t.queueNote}</p>
            </div>
            ` : ''}
            
            <div class="bg-muted/30 rounded-xl p-4">
                <h4 class="text-xs font-semibold text-muted-foreground uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg>
                    Detail Buku
                </h4>
                <div class="flex gap-3">
                    ${t.bukuCover ? `<img src="<?php echo COVERS_PATH; ?>${t.bukuCover}" alt="${t.bukuJudul}" class="w-14 h-20 rounded-xl object-cover shadow-sm flex-shrink-0">` : `<div class="w-14 h-20 rounded-xl bg-muted flex items-center justify-center flex-shrink-0"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/40"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg></div>`}
                    <div>
                        <p class="font-bold text-foreground">${t.bukuJudul}</p>
                        ${buku ? `<p class="text-sm text-muted-foreground">${buku.pengarang}</p><p class="text-xs text-muted-foreground">${buku.penerbit} · ${buku.tahun}</p>` : ''}
                    </div>
                </div>
            </div>
            
            <div class="bg-muted/30 rounded-xl p-4">
                <h4 class="text-xs font-semibold text-muted-foreground uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    Detail Peminjam
                </h4>
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center">
                        <span class="text-sm font-bold text-primary">${t.anggotaNama.charAt(0).toUpperCase()}</span>
                    </div>
                    <div>
                        <p class="font-bold text-foreground">${t.anggotaNama}</p>
                        ${anggota ? `<p class="text-xs text-muted-foreground">NIS: ${anggota.nis} · ${anggota.kelas}</p>` : ''}
                    </div>
                </div>
            </div>
            
            <div class="bg-muted/30 rounded-xl p-4">
                <h4 class="text-xs font-semibold text-muted-foreground uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect><line x1="16" x2="16" y1="2" y2="6"></line><line x1="8" x2="8" y1="2" y2="6"></line><line x1="3" x2="21" y1="10" y2="10"></line></svg>
                    Timeline
                </h4>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-primary"></div>
                        <span class="text-muted-foreground">Pinjam:</span>
                        <strong class="text-foreground">${t.tanggalPinjam}</strong>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-warning"></div>
                        <span class="text-muted-foreground">Batas Kembali:</span>
                        <strong class="text-foreground">${t.tanggalKembali}</strong>
                    </div>
                    ${t.tanggalDikembalikan ? `<div class="flex items-center gap-3"><div class="w-2 h-2 rounded-full bg-success"></div><span class="text-muted-foreground">Dikembalikan:</span><strong class="text-foreground">${t.tanggalDikembalikan}</strong></div>` : ''}
                </div>
            </div>

            ${t.fineInfo ? `
            <div class="bg-destructive/10 border border-destructive/20 rounded-xl p-4">
                <p class="text-sm font-semibold text-foreground">Info Denda</p>
                <p class="text-sm font-semibold text-destructive mt-1">${t.fineInfo}</p>
            </div>
            ` : ''}
            
            ${t.status === 'menunggu' ? `
            <div class="flex justify-end gap-2 pt-2 border-t border-border">
                <button type="button" onclick="closeModal('detailModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Tutup</button>
                ${isAdmin ? `<form method=\"POST\" class=\"inline\">
                    <input type=\"hidden\" name=\"action\" value=\"konfirmasi\">
                    <input type=\"hidden\" name=\"csrf_token\" value=\"${csrfToken}\">
                    <input type=\"hidden\" name=\"id\" value=\"${t.id}\">
                    <button type=\"submit\" class=\"h-10 px-4 rounded-md text-sm font-medium transition-colors shadow-md flex items-center gap-1.5 bg-primary text-primary-foreground hover:bg-primary/90\">
                        <svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"4\" width=\"18\" height=\"16\" rx=\"2\"></rect><path d=\"M7 8h10\"></path><path d=\"M7 12h6\"></path></svg>
                        Konfirmasi
                    </button>
                </form>` : ''}
                <form method="POST" class="inline">
                    <input type="hidden" name="action" value="batalkan">
                    <input type="hidden" name="csrf_token" value="${csrfToken}">
                    <input type="hidden" name="id" value="${t.id}">
                    <button type="submit" class="h-10 px-4 border border-destructive/30 bg-destructive/10 text-destructive rounded-md text-sm font-medium hover:bg-destructive/15 transition-colors shadow-md flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
                        Batalkan
                    </button>
                </form>
            </div>
            ` : ''}
            
            ${(isAdmin && (t.status === 'dipinjam' || t.status === 'terlambat')) ? `
            <div class="flex justify-end gap-2 pt-2 border-t border-border">
                <button type="button" onclick="closeModal('detailModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Tutup</button>
                <button type="button" onclick="closeModal('detailModal');openReturnModal(${t.id})" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7 4-4 4 4 4"></path><path d="M3 8h14a4 4 0 0 1 0 8h-1"></path></svg>
                    Kembalikan Buku
                </button>
            </div>
            ` : ''}
            
            ${['dikembalikan', 'dibatalkan'].includes(t.status) ? `
            <div class="flex justify-end pt-2 border-t border-border">
                <button type="button" onclick="closeModal('detailModal')" class="h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors">Tutup</button>
            </div>
            ` : ''}
        </div>
    `;
    
    openModal('detailModal');
}

function openReturnModal(id) {
    const t = transactionsData.find(tx => tx.id === id);
    if (!t) return;
    
    const content = document.getElementById('returnContent');
    content.innerHTML = `
        <div class="bg-warning/10 border border-warning/30 rounded-xl p-4 animate-fade-in">
            <div class="flex items-start gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-warning flex-shrink-0 mt-0.5">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                    <line x1="12" x2="12" y1="9" y2="13"></line>
                    <line x1="12" x2="12.01" y1="17" y2="17"></line>
                </svg>
                <div class="flex-1">
                    <p class="font-semibold text-foreground text-sm">Konfirmasi Pengembalian</p>
                    <p class="text-xs text-muted-foreground mt-1">Apakah Anda yakin ingin mengembalikan buku <strong>"${t.bukuJudul}"</strong>?</p>
                    ${t.fineInfo ? `<p class="text-xs font-semibold text-destructive mt-2">${t.fineInfo}</p>` : ''}
                    <div class="flex gap-2 mt-3">
                        <button type="button" onclick="closeModal('returnModal')" class="h-8 px-3 border border-input bg-background rounded-md text-xs font-medium hover:bg-muted transition-colors">Batal</button>
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="kembalikan">
                            <input type="hidden" name="csrf_token" value="${csrfToken}">
                            <input type="hidden" name="id" value="${t.id}">
                            <button type="submit" class="h-8 px-3 bg-success text-success-foreground rounded-md text-xs font-medium hover:bg-success/90 transition-colors shadow-md flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                Ya, Kembalikan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    openModal('returnModal');
}

function copyKode(kode) {
    navigator.clipboard.writeText(kode);
    showToast('Kode transaksi disalin!', 'success');
}

document.addEventListener('DOMContentLoaded', function() {
    bindAdminBorrowPicker('adminMemberSearchInput', 'adminMemberResults', renderAdminMemberResults);
    bindAdminBorrowPicker('adminBookSearchInput', 'adminBookResults', renderAdminBookResults);

    const adminBorrowForm = document.getElementById('adminBorrowForm');
    if (adminBorrowForm) {
        adminBorrowForm.addEventListener('submit', function(event) {
            const memberId = document.getElementById('adminMemberId')?.value || '';
            const bookId = document.getElementById('adminBookId')?.value || '';
            if (memberId === '' || bookId === '') {
                event.preventDefault();
                showToast('Pilih anggota dan buku terlebih dahulu.', 'warning');
            }
        });
    }

    resetAdminLoanModal();
});

<?php if ($detailTransaction): ?>
document.addEventListener('DOMContentLoaded', function() {
    openDetailModal(<?php echo (int) $detailTransaction['id']; ?>);
});
<?php endif; ?>
</script>

<?php include BASE_PATH . '/includes/partials/footer.php'; ?>
