<?php
include __DIR__ . '/../includes/cek_admin.php';
include __DIR__ . '/../includes/dashboard-bootstrap.php';

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
include __DIR__ . '/../includes/partials/header.php';
?>

<div class="min-h-screen bg-background flex">
    <?php include __DIR__ . '/../includes/partials/sidebar.php'; ?>

    <main class="w-full xl:ml-72 p-4 sm:p-6 xl:p-8 pt-20">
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
                            Selamat Datang, <?php echo $userName; ?>!
                        </h2>
                        <p class="text-primary-foreground/80 mt-0.5">
                            Kelola perpustakaan sekolah dengan mudah dan efisien.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <?php foreach ($quickActions as $action): ?>
                    <a href="<?php echo $action['href']; ?>" class="group bg-card rounded-2xl border border-border p-4 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-card-foreground"><?php echo $action['label']; ?></p>
                                <p class="text-xs text-muted-foreground mt-1 leading-relaxed"><?php echo $action['description']; ?></p>
                            </div>
                            <div class="w-10 h-10 rounded-2xl bg-primary/10 text-primary flex items-center justify-center group-hover:bg-primary group-hover:text-primary-foreground transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14"></path>
                                    <path d="m12 5 7 7-7 7"></path>
                                </svg>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Card Total Buku -->
                <div class="bg-card rounded-2xl border border-border p-5 shadow-sm hover:shadow-md transition-all group relative overflow-hidden">
                    <div class="absolute right-0 top-0 h-16 w-16 bg-primary/5 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
                    <div class="flex items-start justify-between relative">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Koleksi Buku</p>
                            <p class="text-3xl font-black text-card-foreground mt-2">
                                <?php echo number_format($totalBuku ?? 0, 0, ',', '.'); ?>
                            </p>
                            <div class="mt-2 flex items-center gap-1 text-[10px] font-bold text-success bg-success/10 px-2 py-0.5 rounded-full w-fit">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline>
                                    <polyline points="16 7 22 7 22 13"></polyline>
                                </svg>
                                AKTIF
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-primary shadow-lg shadow-primary/30 flex items-center justify-center text-primary-foreground">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Card Dipinjam -->
                <div class="bg-card rounded-2xl border border-border p-5 shadow-sm hover:shadow-md transition-all group relative overflow-hidden">
                    <div class="absolute right-0 top-0 h-16 w-16 bg-accent/5 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
                    <div class="flex items-start justify-between relative">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Sedang Dipinjam</p>
                            <p class="text-3xl font-black text-card-foreground mt-2">
                                <?php echo number_format($bukuDipinjam ?? 0, 0, ',', '.'); ?>
                            </p>
                            <p class="text-[11px] text-muted-foreground mt-2 font-medium italic">Sirkulasi berjalan</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-accent shadow-lg shadow-accent/30 flex items-center justify-center text-accent-foreground">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m16 3 4 4-4 4"></path>
                                <path d="M20 7H4"></path>
                                <path d="m8 21-4-4 4-4"></path>
                                <path d="M4 17h16"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Card Terlambat -->
                <div class="bg-card rounded-2xl border border-border p-5 shadow-sm hover:shadow-md transition-all group relative overflow-hidden">
                    <div class="absolute right-0 top-0 h-16 w-16 bg-destructive/5 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
                    <div class="flex items-start justify-between relative">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Terlambat</p>
                            <p class="text-3xl font-black <?php echo ($terlambat ?? 0) > 0 ? 'text-destructive' : 'text-card-foreground'; ?> mt-2">
                                <?php echo number_format($terlambat ?? 0, 0, ',', '.'); ?>
                            </p>
                            <p class="text-[11px] text-muted-foreground mt-2 font-medium italic">Perlu tindakan</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-destructive shadow-lg shadow-destructive/30 flex items-center justify-center text-destructive-foreground">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                                <line x1="12" x2="12" y1="9" y2="13"></line>
                                <line x1="12" x2="12.01" y1="17" y2="17"></line>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Card Anggota -->
                <div class="bg-card rounded-2xl border border-border p-5 shadow-sm hover:shadow-md transition-all group relative overflow-hidden">
                    <div class="absolute right-0 top-0 h-16 w-16 bg-success/5 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110"></div>
                    <div class="flex items-start justify-between relative">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Anggota Aktif</p>
                            <p class="text-3xl font-black text-card-foreground mt-2">
                                <?php echo number_format($anggotaAktif ?? 0, 0, ',', '.'); ?>
                            </p>
                            <div class="mt-2 flex items-center gap-1 text-[10px] font-bold text-success">
                                <span class="inline-block w-2 h-2 rounded-full bg-success animate-pulse"></span>
                                ONLINE
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-success shadow-lg shadow-success/30 flex items-center justify-center text-success-foreground">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="lg:col-span-2 bg-card rounded-2xl border border-border shadow-sm p-5">
                    <h3 class="font-semibold text-card-foreground mb-4 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                            <line x1="12" x2="12" y1="20" y2="10"></line>
                            <line x1="18" x2="18" y1="20" y2="4"></line>
                            <line x1="6" x2="6" y1="20" y2="16"></line>
                        </svg>
                        Statistik Peminjaman & Pengembalian
                    </h3>
                    <div style="height: 260px;">
                        <canvas id="areaChart"></canvas>
                    </div>
                    <div class="flex items-center gap-6 mt-2 justify-center">
                        <div class="flex items-center gap-2 text-xs text-muted-foreground">
                            <div class="w-3 h-3 rounded-full bg-primary"></div>Peminjaman
                        </div>
                        <div class="flex items-center gap-2 text-xs text-muted-foreground">
                            <div class="w-3 h-3 rounded-full bg-accent"></div>Pengembalian
                        </div>
                    </div>
                </div>

                <div class="bg-card rounded-2xl border border-border shadow-sm p-5">
                    <h3 class="font-semibold text-card-foreground mb-4 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                            <path d="M21.21 15.89A10 10 0 1 1 8 2.83"></path>
                            <path d="M22 12A10 10 0 0 0 12 2v10z"></path>
                        </svg>
                        Kategori Buku
                    </h3>
                    <div style="height: 240px;">
                        <canvas id="pieChart"></canvas>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mt-4">
                        <?php foreach ($chartKategoriBuku as $index => $kategori): ?>
                            <?php
                            $chartColors = ['bg-primary', 'bg-accent', 'bg-warning', 'bg-destructive'];
                            $percent = $kategoriTotal > 0 ? round(($kategori['jumlah'] / $kategoriTotal) * 100) : 0;
                            ?>
                            <div class="rounded-xl border border-border bg-muted/30 px-3 py-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full <?php echo $chartColors[$index] ?? 'bg-primary'; ?>"></span>
                                    <span class="text-xs font-semibold text-foreground"><?php echo $kategori['kategori']; ?></span>
                                </div>
                                <div class="mt-1 flex items-center justify-between text-xs">
                                    <span class="text-muted-foreground"><?php echo $kategori['jumlah']; ?> buku</span>
                                    <span class="font-semibold text-foreground"><?php echo $percent; ?>%</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="bg-card rounded-2xl border border-border shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-border flex items-center justify-between">
                    <h3 class="font-semibold text-card-foreground flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Transaksi Terbaru
                    </h3>
                    <span class="text-xs text-muted-foreground bg-muted px-2.5 py-1 rounded-full"><?php echo count($recentPeminjaman); ?> transaksi</span>
                </div>
                <div class="divide-y divide-border">
                    <?php foreach ($recentPeminjaman as $p): ?>
                        <a href="<?php echo BASE_URL; ?>/admin/peminjaman/index.php?detail=<?php echo $p['id']; ?>" class="px-5 py-3.5 flex items-center gap-3 hover:bg-muted/30 transition-colors">
                            <?php if ($p['bukuCover']): ?>
                                <img src="<?php echo $path_cover . $p['bukuCover']; ?>" alt="<?php echo $p['bukuJudul']; ?>" class="w-10 h-14 rounded-lg object-cover shadow-sm flex-shrink-0">
                            <?php else: ?>
                                <div class="w-10 h-14 rounded-lg bg-muted flex items-center justify-center flex-shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/30">
                                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                                    </svg>
                                </div>
                            <?php endif; ?>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-card-foreground truncate"><?php echo $p['bukuJudul']; ?></p>
                                <p class="text-xs text-muted-foreground"><?php echo $p['anggotaNama']; ?> — <?php echo $p['tanggalPinjam']; ?></p>
                            </div>
                            <span class="text-xs font-semibold px-3 py-1 rounded-full flex-shrink-0 <?php
                                                                                                    echo $p['status'] === 'menunggu' ? 'bg-warning/10 text-warning' : ($p['status'] === 'dipinjam' ? 'bg-primary/10 text-primary' : ($p['status'] === 'dikembalikan' ? 'bg-success/10 text-success' : ($p['status'] === 'dibatalkan' ? 'bg-muted text-muted-foreground' : 'bg-destructive/10 text-destructive')));
                                                                                                    ?>">
                                <?php
                                echo $p['status'] === 'menunggu' ? 'Menunggu' : ($p['status'] === 'dipinjam' ? 'Dipinjam' : ($p['status'] === 'dikembalikan' ? 'Dikembalikan' : ($p['status'] === 'dibatalkan' ? 'Dibatalkan' : 'Terlambat')));
                                ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const areaCtx = document.getElementById('areaChart').getContext('2d');
    new Chart(areaCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($chartPeminjamanBulanan, 'bulan')); ?>,
            datasets: [{
                    label: 'Peminjaman',
                    data: <?php echo json_encode(array_column($chartPeminjamanBulanan, 'peminjaman')); ?>,
                    borderColor: 'hsl(215, 80%, 48%)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: 'hsl(215, 80%, 48%)',
                },
                {
                    label: 'Pengembalian',
                    data: <?php echo json_encode(array_column($chartPeminjamanBulanan, 'pengembalian')); ?>,
                    borderColor: 'hsl(162, 60%, 42%)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: 'hsl(162, 60%, 42%)',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    const pieCtx = document.getElementById('pieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($chartKategoriBuku, 'kategori')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($chartKategoriBuku, 'jumlah')); ?>,
                backgroundColor: [
                    'hsl(215, 80%, 48%)',
                    'hsl(162, 60%, 42%)',
                    'hsl(38, 92%, 50%)',
                    'hsl(0, 72%, 55%)'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            cutout: '65%'
        }
    });
</script>

<?php include __DIR__ . '/../includes/partials/footer.php'; ?>