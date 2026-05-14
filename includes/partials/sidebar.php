<?php

/**
 * Sidebar & Topbar Component - Royal Midnight Gold Theme
 * Build: 2026-05-14
 */
$currentPage = isset($currentPage) ? $currentPage : 'dashboard';
$topbarTitle = isset($pageTitle) ? $pageTitle : (isset($app_name) ? $app_name : (defined('APP_NAME') ? APP_NAME : 'Perpustakaan Digital'));
$userRole = isset($login_role) ? $login_role : (function_exists('getUserRole') ? getUserRole() : '');
$userName = isset($login_nama) ? $login_nama : (function_exists('getUserName') ? getUserName() : 'Guest');
$userPhoto = isset($login_photo) ? $login_photo : '';

if ($userPhoto === '' && function_exists('getUser')) {
    $sidebarUser = getUser();
    if (is_array($sidebarUser) && !empty($sidebarUser['photo_path'])) {
        $userPhoto = $sidebarUser['photo_path'];
    }
}

$sidebar_theme = isset($tema) ? $tema : (function_exists('getTheme') ? getTheme() : 'light');

$menus = ($userRole === 'admin') ? [
    ['id' => 'dashboard', 'label' => 'Ringkasan Statistik', 'icon' => 'LayoutDashboard', 'href' => BASE_URL . '/admin/dashboard.php'],
    ['id' => 'buku', 'label' => 'Koleksi Pustaka', 'icon' => 'Book', 'href' => BASE_URL . '/admin/buku/index.php'],
    ['id' => 'anggota', 'label' => 'Database Anggota', 'icon' => 'Users', 'href' => BASE_URL . '/admin/anggota/index.php'],
    ['id' => 'peminjaman', 'label' => 'Log Transaksi', 'icon' => 'ArrowRightLeft', 'href' => BASE_URL . '/admin/peminjaman/index.php'],
    ['id' => 'settings', 'label' => 'Konfigurasi Sistem', 'icon' => 'Settings', 'href' => BASE_URL . '/admin/settings.php'],
] : [
    ['id' => 'dashboard', 'label' => 'Beranda Siswa', 'icon' => 'LayoutDashboard', 'href' => BASE_URL . '/siswa/dashboard.php'],
    ['id' => 'katalog', 'label' => 'Jelajahi Buku', 'icon' => 'Book', 'href' => BASE_URL . '/siswa/buku/index.php'],
    ['id' => 'peminjaman', 'label' => 'Riwayat Saya', 'icon' => 'ArrowRightLeft', 'href' => BASE_URL . '/siswa/peminjaman/index.php'],
    ['id' => 'settings', 'label' => 'Profil Akun', 'icon' => 'Settings', 'href' => BASE_URL . '/siswa/settings.php'],
];
?>

<!-- Overlay Mobile -->
<div id="sidebarOverlay" class="fixed inset-0 z-30 hidden bg-black/60 backdrop-blur-md xl:hidden" onclick="closeSidebarOnMobile()"></div>

<!-- Topbar Royal -->
<header id="topbar" class="fixed top-0 left-0 right-0 xl:left-72 z-30 border-b border-amber-500/20 bg-white/95 dark:bg-[#0a0a0a]/95 backdrop-blur-xl transition-all duration-300">
    <div class="h-20 px-6 sm:px-10 flex items-center justify-between gap-4">
        <div class="flex items-center gap-5 min-w-0">
            <button
                type="button"
                id="menuToggle"
                class="xl:hidden inline-flex items-center justify-center w-12 h-12 rounded-2xl border border-amber-500/30 bg-amber-500/5 text-amber-600 transition-all hover:bg-amber-500 hover:text-white active:scale-90"
                onclick="toggleSidebar()">
                <svg id="menuIcon" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="4" x2="20" y1="12" y2="12"></line>
                    <line x1="4" x2="20" y1="6" y2="6"></line>
                    <line x1="4" x2="20" y1="18" y2="18"></line>
                </svg>
                <svg id="closeIcon" class="hidden" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
            <div class="min-w-0">
                <p class="text-[10px] font-black uppercase tracking-[0.3em] text-amber-600/80 mb-1">Elite Edition</p>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-amber-50 truncate italic underline decoration-amber-500/30 underline-offset-8"><?php echo htmlspecialchars($topbarTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
            </div>
        </div>

        <div class="flex items-center gap-4">
            <button onclick="toggleTheme()" class="hidden sm:inline-flex w-10 h-10 items-center justify-center rounded-full bg-slate-100 dark:bg-amber-500/10 text-amber-600 hover:rotate-45 transition-transform duration-500">
                <svg id="topbarSunIcon" class="<?php echo $sidebar_theme === 'dark' ? '' : 'hidden'; ?>" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2m0 16v2m-8.07-17.07 1.41 1.41m12.72 12.72 1.41 1.41M2 12h2m16 0h2m-15.34 5.66-1.41 1.41m14.14-14.14-1.41 1.41"></path>
                </svg>
                <svg id="topbarMoonIcon" class="<?php echo $sidebar_theme === 'dark' ? 'hidden' : ''; ?>" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                </svg>
            </button>
            <div class="h-10 w-[1px] bg-slate-200 dark:bg-slate-800 mx-2 hidden sm:block"></div>
            <a href="#" class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-bold text-slate-900 dark:text-white"><?php echo explode(' ', $userName)[0]; ?></p>
                    <p class="text-[9px] font-bold text-amber-600 uppercase italic"><?php echo $userRole; ?></p>
                </div>
                <div class="w-12 h-12 rounded-2xl rotate-3 hover:rotate-0 transition-transform bg-amber-500 p-0.5 shadow-lg shadow-amber-500/20">
                    <div class="w-full h-full rounded-[14px] bg-white overflow-hidden">
                        <?php if (!empty($userPhoto)): ?>
                            <img src="<?php echo htmlspecialchars($userPhoto, ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-slate-900 text-amber-500 font-black text-lg"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
        </div>
    </div>
</header>

<!-- Sidebar Royal -->
<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-72 flex flex-col bg-[#050505] text-slate-400 shadow-[20px_0_60px_-15px_rgba(0,0,0,0.5)] -translate-x-full xl:translate-x-0 transition-all duration-500 ease-[cubic-bezier(0.4,0,0.2,1)] border-r border-amber-500/10">
    <!-- Brand -->
    <div class="px-10 py-12">
        <div class="relative group cursor-default">
            <div class="absolute -inset-2 bg-gradient-to-r from-amber-600 to-yellow-300 rounded-2xl blur opacity-20 group-hover:opacity-40 transition duration-1000"></div>
            <div class="relative flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-500 to-amber-700 flex items-center justify-center shadow-2xl">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5">
                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-white tracking-tighter italic">REGAL<span class="text-amber-500 text-sm not-italic ml-1">LIB</span></h1>
                    <div class="h-1 w-full bg-amber-500/20 rounded-full mt-1 overflow-hidden">
                        <div class="h-full bg-amber-500 w-1/3"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-6 space-y-3">
        <?php foreach ($menus as $menu): ?>
            <?php $isActive = $currentPage === $menu['id']; ?>
            <a href="<?php echo $menu['href']; ?>" class="group flex items-center gap-4 px-6 py-4 rounded-2xl transition-all duration-300 <?php echo $isActive ? 'bg-amber-500 text-[#050505] font-black shadow-[0_10px_20px_-5px_rgba(245,158,11,0.4)] translate-x-2' : 'hover:bg-amber-500/5 hover:text-amber-500'; ?>">
                <div class="<?php echo $isActive ? 'scale-110' : 'group-hover:scale-110 group-hover:rotate-12'; ?> transition-transform">
                    <?php if ($menu['icon'] === 'LayoutDashboard'): ?>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <rect width="7" height="9" x="3" y="3" rx="1"></rect>
                            <rect width="7" height="5" x="14" y="3" rx="1"></rect>
                            <rect width="7" height="9" x="14" y="12" rx="1"></rect>
                            <rect width="7" height="5" x="3" y="16" rx="1"></rect>
                        </svg>
                    <?php elseif ($menu['icon'] === 'Book'): ?>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                        </svg>
                    <?php elseif ($menu['icon'] === 'Users'): ?>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        </svg>
                    <?php elseif ($menu['icon'] === 'ArrowRightLeft'): ?>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <path d="m16 3 4 4-4 4"></path>
                            <path d="M20 7H4"></path>
                            <path d="m8 21-4-4 4-4"></path>
                        </svg>
                    <?php elseif ($menu['icon'] === 'Settings'): ?>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                        </svg>
                    <?php endif; ?>
                </div>
                <span class="text-sm tracking-wide"><?php echo $menu['label']; ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Logout -->
    <div class="p-8">
        <form method="POST" action="<?php echo BASE_URL; ?>/index.php">
            <input type="hidden" name="action" value="logout">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <button type="submit" class="w-full flex items-center justify-center gap-3 px-6 py-4 rounded-2xl border-2 border-amber-500/20 text-amber-500 font-bold hover:bg-rose-600 hover:border-rose-600 hover:text-white transition-all duration-300 shadow-lg shadow-rose-600/0 hover:shadow-rose-600/20">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"></path>
                </svg>
                Keluar Sesi
            </button>
        </form>
    </div>
</aside>

<style>
    @media (min-width: 1280px) {
        body {
            padding-top: 5rem;
        }
    }

    .custom-scrollbar::-webkit-scrollbar {
        width: 0px;
    }

    #sidebar {
        font-family: 'Inter', sans-serif;
    }
</style>

<script>
    function setSidebarState(isOpen) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const menuIcon = document.getElementById('menuIcon');
        const closeIcon = document.getElementById('closeIcon');

        if (!sidebar || !overlay) return;

        if (window.innerWidth >= 1280) {
            overlay.classList.add('hidden');
            sidebar.classList.remove('-translate-x-full');
            return;
        }

        sidebar.classList.toggle('-translate-x-full', !isOpen);
        overlay.classList.toggle('hidden', !isOpen);
        if (menuIcon) menuIcon.classList.toggle('hidden', isOpen);
        if (closeIcon) closeIcon.classList.toggle('hidden', !isOpen);
    }

    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const isOpen = sidebar && !sidebar.classList.contains('-translate-x-full');
        setSidebarState(!isOpen);
    }

    function closeSidebarOnMobile() {
        if (window.innerWidth < 1280) setSidebarState(false);
    }

    function toggleTheme() {
        const html = document.documentElement;
        const isDark = html.classList.toggle('dark');
        document.cookie = `theme=${isDark ? 'dark' : 'light'}; path=/; max-age=31536000`;
        location.reload(); // Reload untuk memastikan warna shadow & border konsisten
    }
</script>