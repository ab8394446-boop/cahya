<?php
include __DIR__ . '/../includes/cek_siswa.php';
include __DIR__ . '/../includes/dashboard-bootstrap.php';

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
include __DIR__ . '/../includes/partials/header.php';
?>

<div class="min-h-screen bg-background">
    <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

    <main class="xl:ml-64 p-4 sm:p-6 xl:p-8 pt-20 sm:pt-24 xl:pt-8">
        <div class="space-y-6">
            <div class="bg-gradient-to-br from-primary to-primary/80 rounded-2xl p-6 shadow-lg">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-primary-foreground/20 backdrop-blur-sm flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary-foreground">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-primary-foreground">
                            Hai, <?php echo $userName; ?>!
                        </h2>
                        <p class="text-primary-foreground/80 mt-0.5">
                            Jelajahi koleksi buku dan pinjam favoritmu.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <a href="<?php echo BASE_URL; ?>/siswa/peminjaman/index.php" class="block bg-card rounded-2xl border border-border p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 animate-fade-in group">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-muted-foreground font-medium">Buku Dipinjam</p>
                            <p class="text-3xl font-extrabold text-card-foreground mt-1"><?php echo count($myPeminjaman); ?></p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-primary flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary-foreground">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                <path d="M8 7h6"></path>
                                <path d="M8 11h8"></path>
                            </svg>
                        </div>
                    </div>
                </a>

                <a href="<?php echo BASE_URL; ?>/siswa/peminjaman/index.php" class="block bg-card rounded-2xl border border-border p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 animate-fade-in group">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-muted-foreground font-medium">Sudah Dikembalikan</p>
                            <p class="text-3xl font-extrabold text-card-foreground mt-1"><?php echo count($myDikembalikan); ?></p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-accent flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-accent-foreground">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                        </div>
                    </div>
                </a>

                <a href="<?php echo BASE_URL; ?>/siswa/peminjaman/index.php" class="block bg-card rounded-2xl border border-border p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 animate-fade-in group">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-muted-foreground font-medium">Terlambat</p>
                            <p class="text-3xl font-extrabold text-card-foreground mt-1"><?php echo count($myTerlambat); ?></p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-warning flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-warning-foreground">
                                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                                <line x1="12" x2="12" y1="9" y2="13"></line>
                                <line x1="12" x2="12.01" y1="17" y2="17"></line>
                            </svg>
                        </div>
                    </div>
                </a>

                <a href="<?php echo BASE_URL; ?>/siswa/peminjaman/index.php" class="block bg-card rounded-2xl border border-border p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 animate-fade-in group">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-muted-foreground font-medium">Denda Aktif</p>
                            <p class="text-3xl font-extrabold text-card-foreground mt-1"><?php echo $rupiahMyActiveFine; ?></p>
                            <p class="text-xs text-muted-foreground mt-1">Rp1.000/hari keterlambatan</p>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-success flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-success-foreground">
                                <path d="M12 1v22"></path>
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14.5a3.5 3.5 0 0 1 0 7H6"></path>
                            </svg>
                        </div>
                    </div>
                </a>
            </div>

            <div class="bg-card rounded-2xl border border-border shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-border flex items-center justify-between">
                    <h3 class="font-semibold text-card-foreground flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                            <path d="M8 7h6"></path>
                            <path d="M8 11h8"></path>
                        </svg>
                        Buku yang Sedang Dipinjam
                    </h3>
                    <span class="text-xs text-muted-foreground bg-muted px-2.5 py-1 rounded-full"><?php echo count($myPeminjaman); ?> buku</span>
                </div>
                <?php if (count($myPeminjaman) > 0): ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-5">
                        <?php foreach ($myPeminjaman as $p): ?>
                            <a href="<?php echo BASE_URL; ?>/siswa/buku/index.php?detail=<?php echo $p['bukuId']; ?>" class="flex gap-4 p-4 rounded-xl bg-muted/30 border border-border hover:shadow-md hover:-translate-y-0.5 transition-all">
                                <?php if ($p['bukuCover']): ?>
                                    <img src="<?php echo $path_cover . $p['bukuCover']; ?>" alt="<?php echo $p['bukuJudul']; ?>" class="w-16 h-22 rounded-xl object-cover shadow-sm flex-shrink-0">
                                <?php endif; ?>
                                <div class="flex-1 min-w-0">
                                    <h4 class="font-semibold text-card-foreground text-sm"><?php echo $p['bukuJudul']; ?></h4>
                                    <div class="mt-2 space-y-1">
                                        <p class="text-xs text-muted-foreground flex items-center gap-1.5">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect>
                                                <line x1="16" x2="16" y1="2" y2="6"></line>
                                                <line x1="8" x2="8" y1="2" y2="6"></line>
                                                <line x1="3" x2="21" y1="10" y2="10"></line>
                                            </svg>
                                            Pinjam: <?php echo $p['tanggalPinjam']; ?>
                                        </p>
                                        <p class="text-xs text-muted-foreground flex items-center gap-1.5">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polyline points="12 6 12 12 16 14"></polyline>
                                            </svg>
                                            Kembali: <?php echo $p['tanggalKembali']; ?>
                                        </p>
                                    </div>
                                    <span class="inline-block mt-2 text-[10px] font-bold px-2.5 py-0.5 rounded-full <?php
                                                                                                                    echo $p['status'] === 'menunggu' ? 'bg-warning/10 text-warning' : ($p['status'] === 'terlambat' ? 'bg-destructive/10 text-destructive' : 'bg-primary/10 text-primary');
                                                                                                                    ?>">
                                        <?php echo $p['status'] === 'menunggu' ? (($p['canConfirmNow'] ?? false) ? 'Menunggu Diambil' : 'Dalam Antrean') : ($p['status'] === 'terlambat' ? 'Terlambat' : 'Dipinjam'); ?>
                                    </span>
                                    <?php if (!empty($p['queueNote'])): ?>
                                        <p class="mt-2 text-[11px] text-muted-foreground"><?php echo $p['queueNote']; ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($p['fineInfo'])): ?>
                                        <p class="mt-1 text-[11px] font-semibold text-destructive"><?php echo $p['fineInfo']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="p-8 text-center text-muted-foreground">
                        <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto mb-2 opacity-30">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                        </svg>
                        <p class="text-sm">Belum ada buku yang dipinjam</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="bg-card rounded-2xl border border-border shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-border">
                    <h3 class="font-semibold text-card-foreground flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                            <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline>
                            <polyline points="16 7 22 7 22 13"></polyline>
                        </svg>
                        Rekomendasi Buku
                    </h3>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-5">
                    <?php foreach ($popularBooks as $b): ?>
                        <a href="<?php echo BASE_URL; ?>/siswa/buku/index.php?detail=<?php echo $b['id']; ?>" class="group block">

                            <div class="aspect-[2/3] rounded-xl overflow-hidden bg-muted shadow-sm">

                                <img
                                    src="<?php echo BASE_URL; ?>/assets/images/covers/<?php echo $b['cover']; ?>"
                                    alt="<?php echo $b['judul']; ?>"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">

                            </div>

                            <h4 class="text-xs font-semibold text-card-foreground mt-2 line-clamp-2">
                                <?php echo $b['judul']; ?>
                            </h4>

                            <p class="text-[10px] text-muted-foreground">
                                <?php echo $b['pengarang']; ?>
                            </p>

                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/partials/footer.php'; ?>