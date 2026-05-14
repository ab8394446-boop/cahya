<?php
/**
 * Halaman kelola anggota
 * Admin: kelola data anggota dan akun siswa
 */

require_once dirname(__DIR__, 2) . '/includes/app.php';
requireAdmin();
$csrfToken = generateCsrfToken();
syncOverdueLoans();

// Tangani submit form sebelum data halaman dimuat.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $newPhoto = null;

        try {
            // Simpan foto baru jika ada.
            $newPhoto = storeMemberPhotoUpload($_FILES['foto'] ?? []);
            $account = createMember([
                'username' => inputValue($_POST['username'] ?? ''),
                'role' => inputValue($_POST['role'] ?? 'siswa'),
                'nis' => inputValue($_POST['nis'] ?? ''),
                'nama' => inputValue($_POST['nama'] ?? ''),
                'kelas' => inputValue($_POST['kelas'] ?? ''),
                'email' => inputValue($_POST['email'] ?? ''),
                'telepon' => inputValue($_POST['telepon'] ?? ''),
                'status' => inputValue($_POST['status'] ?? 'aktif'),
                'alamat' => inputValue($_POST['alamat'] ?? ''),
                'foto' => $newPhoto,
            ]);
            setFlash('success', 'Anggota berhasil ditambahkan! Username: ' . $account['username'] . ' | Password sementara: ' . $account['temporary_password']);
        } catch (RuntimeException $e) {
            if ($newPhoto !== null) {
                deleteStoredProfilePhoto($newPhoto);
            }
            setFlash('error', $e->getMessage());
        }
        header('Location: kelola-anggota.php');
        exit;
    }
    
    if ($action === 'edit') {
        $existingMember = getMemberById((int) ($_POST['id'] ?? 0));
        $existingPhoto = $existingMember['foto'] ?? null;
        $newPhoto = $existingPhoto;

        try {
            if (!$existingMember) {
                throw new RuntimeException('Anggota tidak ditemukan.');
            }

            $newPhoto = storeMemberPhotoUpload($_FILES['foto'] ?? [], $existingPhoto);
            updateMember((int) $_POST['id'], [
                'username' => inputValue($_POST['username'] ?? ''),
                'role' => inputValue($_POST['role'] ?? 'siswa'),
                'nis' => inputValue($_POST['nis'] ?? ''),
                'nama' => inputValue($_POST['nama'] ?? ''),
                'kelas' => inputValue($_POST['kelas'] ?? ''),
                'email' => inputValue($_POST['email'] ?? ''),
                'telepon' => inputValue($_POST['telepon'] ?? ''),
                'status' => inputValue($_POST['status'] ?? 'aktif'),
                'alamat' => inputValue($_POST['alamat'] ?? ''),
                'foto' => $newPhoto,
            ]);

            if ($newPhoto !== $existingPhoto) {
                deleteStoredProfilePhoto($existingPhoto);
            }

            setFlash('success', 'Anggota berhasil diperbarui!');
        } catch (RuntimeException $e) {
            if ($newPhoto !== null && $newPhoto !== $existingPhoto) {
                deleteStoredProfilePhoto($newPhoto);
            }
            setFlash('error', $e->getMessage());
        }
        header('Location: kelola-anggota.php');
        exit;
    }
    
    if ($action === 'delete') {
        try {
            deleteMember((int) $_POST['id']);
            setFlash('success', 'Anggota berhasil dihapus!');
        } catch (RuntimeException $e) {
            setFlash('error', $e->getMessage());
        }
        header('Location: kelola-anggota.php');
        exit;
    }
}

// Siapkan filter dan urutan data sesuai input pengguna.
$search = inputValue($_GET['search'] ?? '');
$sortOrder = (($_GET['sort'] ?? 'asc') === 'desc') ? 'desc' : 'asc';
$statusFilter = inputValue($_GET['status'] ?? '');
$anggota = getMembers();
$filteredAnggota = array_values(array_filter($anggota, function (array $member) use ($search, $statusFilter): bool {
    $matchesSearch = $search === ''
        || stripos($member['nama'], $search) !== false
        || stripos($member['username'], $search) !== false
        || stripos($member['nis'], $search) !== false
        || stripos($member['kelas'], $search) !== false;

    if (!$matchesSearch) {
        return false;
    }

    if ($statusFilter === '') {
        return true;
    }

    if ($statusFilter === 'admin' || $statusFilter === 'siswa') {
        return $member['role'] === $statusFilter;
    }

    return $member['status'] === $statusFilter;
}));

usort($filteredAnggota, function (array $a, array $b) use ($sortOrder): int {
    $result = strcmp($a['nama'], $b['nama']);
    return $sortOrder === 'asc' ? $result : -$result;
});

$memberSortOptions = [
    'asc' => 'A-Z',
    'desc' => 'Z-A',
];
$memberFilterOptions = [
    '' => 'Semua',
    'admin' => 'Admin',
    'siswa' => 'Siswa',
    'aktif' => 'Aktif',
    'nonaktif' => 'Nonaktif',
];

$peminjamanSession = getLoans();

$anggota = escapeRecords($anggota);
$filteredAnggota = escapeRecords($filteredAnggota);
$peminjamanSession = escapeRecords($peminjamanSession);

$pageTitle = 'Kelola Anggota';
$currentPage = 'anggota';
// Render layout halaman.
include BASE_PATH . '/includes/partials/header.php';
?>

<div class="min-h-screen bg-background">
    <?php include BASE_PATH . '/includes/partials/sidebar.php'; ?>
    
    <main class="xl:ml-64 p-4 sm:p-6 xl:p-8 pt-20 sm:pt-24 xl:pt-8">
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold text-foreground">Kelola Anggota</h2>
                    <p class="text-sm text-muted-foreground mt-0.5"><?php echo count($filteredAnggota); ?> akun ditampilkan</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                    <div class="relative flex-1 sm:w-64">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.3-4.3"></path>
                        </svg>
                        <input 
                            type="text" 
                            placeholder="Cari nama, username, NIS, kelas..." 
                            value="<?php echo sanitize($search); ?>"
                            class="w-full h-10 rounded-md border border-input bg-background pl-9 pr-3 text-sm placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                            onchange="window.location.href='?search='+encodeURIComponent(this.value)+'&status=<?php echo urlencode($statusFilter); ?>&sort=<?php echo urlencode($sortOrder); ?>'"
                        >
                    </div>
                    <details id="memberFilterMenu" class="relative">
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
                                    <?php foreach ($memberFilterOptions as $value => $label): ?>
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
                                    <?php foreach ($memberSortOptions as $value => $label): ?>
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
                    <button type="button" onclick="openExportModal()" aria-label="Export Anggota" class="h-10 w-10 sm:w-auto sm:px-4 rounded-md border border-input bg-background text-sm font-medium hover:bg-muted transition-colors flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3v12"></path>
                            <path d="m7 10 5 5 5-5"></path>
                            <path d="M5 21h14"></path>
                        </svg>
                        <span class="hidden sm:inline">Export</span>
                    </button>
                    <button type="button" onclick="resetAddMemberModal();openModal('addModal')" id="addMemberButton" aria-label="Tambah Akun" class="h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors flex items-center gap-1.5">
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
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground">Akun</th>
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground">Role</th>
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground">Kelas</th>
                                <th class="text-left px-4 py-3 font-semibold text-muted-foreground">Email</th>
                                <th class="text-center px-4 py-3 font-semibold text-muted-foreground">Status</th>
                                <th class="text-center px-4 py-3 font-semibold text-muted-foreground">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php foreach ($filteredAnggota as $a): ?>
                            <tr class="hover:bg-muted/30 transition-colors cursor-pointer" onclick="openDetailModal(<?php echo $a['id']; ?>)">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <?php if (!empty($a['foto'])): ?>
                                        <img src="<?php echo $a['foto']; ?>" alt="<?php echo $a['nama']; ?>" class="w-9 h-9 rounded-full object-cover flex-shrink-0 shadow-sm">
                                        <?php else: ?>
                                        <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0">
                                            <span class="text-sm font-bold text-primary"><?php echo strtoupper(substr($a['nama'], 0, 1)); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <div>
                                            <p class="font-medium text-card-foreground"><?php echo $a['nama']; ?></p>
                                            <p class="text-xs text-muted-foreground font-mono"><?php echo $a['username']; ?><?php echo $a['nis'] ? ' · ' . $a['nis'] : ''; ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground capitalize"><?php echo $a['role']; ?></td>
                                <td class="px-4 py-3 text-muted-foreground"><?php echo $a['kelas']; ?></td>
                                <td class="px-4 py-3 text-muted-foreground"><?php echo $a['email']; ?></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium <?php echo $a['status'] === 'aktif' ? 'bg-success/10 text-success' : 'bg-muted text-muted-foreground'; ?>">
                                        <?php echo $a['status']; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-1" onclick="event.stopPropagation()">
                                        <button type="button" onclick="openDetailModal(<?php echo $a['id']; ?>)" class="p-1.5 rounded-lg hover:bg-muted text-muted-foreground transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </button>
                                        <button type="button" onclick="openEditModal(<?php echo $a['id']; ?>)" class="p-1.5 rounded-lg hover:bg-primary/10 text-primary transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                                                <path d="m15 5 4 4"></path>
                                            </svg>
                                        </button>
                                        <button type="button" onclick='openDeleteModal(<?php echo (int) $a['id']; ?>, <?php echo json_encode($a['nama']); ?>)' class="p-1.5 rounded-lg hover:bg-destructive/10 text-destructive transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18"></path>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (count($filteredAnggota) === 0): ?>
                            <tr>
                                <td colspan="6" class="text-center py-8 text-muted-foreground">Tidak ada akun ditemukan.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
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

<!-- Modal tambah data -->
<div id="addModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('addModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-xl pointer-events-auto animate-fade-in max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b border-border">
                <h3 class="text-lg font-semibold text-card-foreground">Tambah Akun</h3>
                <button type="button" onclick="closeModal('addModal')" class="p-1 rounded-lg hover:bg-muted">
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
                        <label class="text-sm font-medium text-foreground">Foto Profil</label>
                        <div class="flex flex-col sm:flex-row gap-4 items-start">
                            <div class="w-24 h-24 rounded-full border border-border bg-muted/50 flex items-center justify-center overflow-hidden shadow-sm">
                                <img id="addMemberPhotoPreview" src="" alt="Preview foto anggota" class="hidden w-full h-full object-cover">
                                <div id="addMemberPhotoPlaceholder" class="flex flex-col items-center justify-center text-center text-muted-foreground px-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                    <span class="mt-2 text-[11px] font-medium">Belum ada foto</span>
                                </div>
                            </div>
                            <div class="flex-1 w-full space-y-2">
                                <input type="file" name="foto" id="addMemberPhotoInput" accept="image/jpeg,image/png" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-foreground">
                                <p class="text-xs text-muted-foreground">Format JPG/PNG, maksimal 2MB.</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Role</label>
                            <select name="role" id="addRole" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                                <option value="siswa">Siswa</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Username</label>
                            <input type="text" name="username" id="addUsername" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Username login">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">NIS</label>
                            <input type="text" name="nis" id="addNis" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Contoh: 20250006">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Nama</label>
                            <input type="text" name="nama" required class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Nama lengkap siswa">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Kelas</label>
                            <input type="text" name="kelas" id="addKelas" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Contoh: XII RPL 1">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Email</label>
                            <input type="email" name="email" required class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="nama@sekolah.id">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Telepon</label>
                            <input type="text" name="telepon" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Status</label>
                            <select name="status" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="text-sm font-medium text-foreground">Alamat</label>
                            <input type="text" name="alamat" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Alamat lengkap siswa">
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
                <h3 class="text-lg font-semibold text-card-foreground">Edit Akun</h3>
                <button type="button" onclick="closeModal('editModal')" class="p-1 rounded-lg hover:bg-muted">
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
                        <label class="text-sm font-medium text-foreground">Foto Profil</label>
                        <div class="flex flex-col sm:flex-row gap-4 items-start">
                            <div class="w-24 h-24 rounded-full border border-border bg-muted/50 flex items-center justify-center overflow-hidden shadow-sm">
                                <img id="editMemberPhotoPreview" src="" alt="Preview foto anggota" class="hidden w-full h-full object-cover">
                                <div id="editMemberPhotoPlaceholder" class="flex flex-col items-center justify-center text-center text-muted-foreground px-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                    <span class="mt-2 text-[11px] font-medium">Belum ada foto</span>
                                </div>
                            </div>
                            <div class="flex-1 w-full space-y-2">
                                <input type="file" name="foto" id="editMemberPhotoInput" accept="image/jpeg,image/png" class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-foreground">
                                <p class="text-xs text-muted-foreground">Kosongkan jika foto tidak diganti. Format JPG/PNG, maksimal 2MB.</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Role</label>
                            <select name="role" id="editRole" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                                <option value="siswa">Siswa</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Username</label>
                            <input type="text" name="username" id="editUsername" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Username login">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">NIS</label>
                            <input type="text" name="nis" id="editNis" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Contoh: 20250006">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Nama</label>
                            <input type="text" name="nama" id="editNama" required class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Nama lengkap siswa">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Kelas</label>
                            <input type="text" name="kelas" id="editKelas" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Contoh: XII RPL 1">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Email</label>
                            <input type="email" name="email" id="editEmail" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="nama@sekolah.id">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Telepon</label>
                            <input type="text" name="telepon" id="editTelepon" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-medium text-foreground">Status</label>
                            <select name="status" id="editStatus" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="text-sm font-medium text-foreground">Alamat</label>
                            <input type="text" name="alamat" id="editAlamat" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" placeholder="Alamat lengkap siswa">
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

<div id="exportModal" class="fixed inset-0 z-50 hidden">
    <div class="modal-backdrop fixed inset-0 bg-foreground/30 backdrop-blur-sm" onclick="closeModal('exportModal')"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-card rounded-2xl border border-border shadow-xl w-full max-w-lg pointer-events-auto animate-fade-in">
            <form method="GET" action="export.php" class="p-6 space-y-5">
                <input type="hidden" name="dataset" value="members">
                <input type="hidden" name="search" value="<?php echo sanitize($search); ?>">
                <input type="hidden" name="status" value="<?php echo sanitize($statusFilter); ?>">
                <input type="hidden" name="sort" value="<?php echo sanitize($sortOrder); ?>">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-foreground">Export Data Anggota</h3>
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
                    <p class="text-muted-foreground">Sumber: <span class="text-foreground font-medium">Data Anggota</span></p>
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
                        <h3 class="text-lg font-semibold text-foreground">Hapus Akun</h3>
                        <p class="text-sm text-muted-foreground">Akun <span id="deleteModalName" class="font-semibold text-foreground"></span> akan dihapus permanen dari data perpustakaan.</p>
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

<script>
const anggotaData = <?php echo json_encode(array_values($anggota)); ?>;
const peminjamanData = <?php echo json_encode(array_values($peminjamanSession)); ?>;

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

function openDeleteModal(id, name) {
    const modalName = document.getElementById('deleteModalName');
    const modalId = document.getElementById('deleteModalId');
    if (!modalName || !modalId) return;

    modalName.textContent = `"${name}"`;
    modalId.value = String(id);
    openModal('deleteModal');
}

function revokePreviewObjectUrl(image) {
    const currentUrl = image.dataset.objectUrl || '';
    if (currentUrl !== '') {
        URL.revokeObjectURL(currentUrl);
        image.dataset.objectUrl = '';
    }
}

function renderMemberPhotoPreview(imageId, placeholderId, src = '') {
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

function updateMemberPhotoPreview(input, imageId, placeholderId) {
    const image = document.getElementById(imageId);
    if (!image) return;

    revokePreviewObjectUrl(image);

    const file = input.files && input.files[0] ? input.files[0] : null;
    if (file) {
        const previewUrl = URL.createObjectURL(file);
        image.dataset.objectUrl = previewUrl;
        renderMemberPhotoPreview(imageId, placeholderId, previewUrl);
        return;
    }

    renderMemberPhotoPreview(imageId, placeholderId, input.dataset.currentSrc || '');
}

function resetAddMemberModal() {
    const form = document.querySelector('#addModal form');
    const input = document.getElementById('addMemberPhotoInput');
    if (form) form.reset();
    const addRole = document.getElementById('addRole');
    const addUsername = document.getElementById('addUsername');
    if (addRole) addRole.value = 'siswa';
    if (addUsername) addUsername.value = '';
    if (input) {
        input.dataset.currentSrc = '';
    }
    const image = document.getElementById('addMemberPhotoPreview');
    if (image) revokePreviewObjectUrl(image);
    renderMemberPhotoPreview('addMemberPhotoPreview', 'addMemberPhotoPlaceholder');
}

function openDetailModal(id) {
    const anggota = anggotaData.find(a => a.id === id);
    if (!anggota) return;
    
    const history = peminjamanData.filter(p => p.anggotaId === id);
    
    const content = document.getElementById('detailContent');
    content.innerHTML = `
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-foreground">Detail Anggota</h3>
            <button type="button" onclick="closeModal('detailModal')" class="p-1.5 rounded-lg hover:bg-muted">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        </div>
        <div class="space-y-4">
            <div class="flex items-center gap-4">
                ${anggota.foto ? `<img src="${anggota.foto}" alt="${anggota.nama}" class="w-16 h-16 rounded-full object-cover shadow-sm flex-shrink-0">` : `<div class="w-16 h-16 rounded-full bg-primary/10 flex items-center justify-center"><span class="text-2xl font-bold text-primary">${anggota.nama.charAt(0).toUpperCase()}</span></div>`}
                <div>
                    <h3 class="text-lg font-bold text-foreground">${anggota.nama}</h3>
                    <p class="text-xs text-muted-foreground font-mono mt-1">${anggota.username || '-'}</p>
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium mt-2 ${anggota.role === 'admin' ? 'bg-primary/10 text-primary' : 'bg-accent/10 text-accent-foreground'}">${anggota.role}</span>
                    <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-medium ${anggota.status === 'aktif' ? 'bg-success/10 text-success' : 'bg-muted text-muted-foreground'}">${anggota.status}</span>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="9" y2="9"></line><line x1="4" x2="20" y1="15" y2="15"></line><line x1="10" x2="8" y1="3" y2="21"></line><line x1="16" x2="14" y1="3" y2="21"></line></svg>
                    <span>NIS: <strong class="text-foreground">${anggota.nis || '-'}</strong></span>
                </div>
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
                    <span>Kelas: <strong class="text-foreground">${anggota.kelas || '-'}</strong></span>
                </div>
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                    <span class="truncate">${anggota.email}</span>
                </div>
                <div class="flex items-center gap-2 text-muted-foreground">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                    <span>${anggota.telepon}</span>
                </div>
                ${anggota.alamat ? `<div class="col-span-2 flex items-start gap-2 text-muted-foreground"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 flex-shrink-0"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path><circle cx="12" cy="10" r="3"></circle></svg><span>${anggota.alamat}</span></div>` : ''}
            </div>
            <div>
                <h4 class="text-sm font-semibold text-foreground mb-2">Riwayat Peminjaman</h4>
                ${history.length > 0 ? `
                    <div class="space-y-2">
                        ${history.map(p => `
                            <div class="flex items-center gap-3 p-2.5 rounded-xl bg-muted/50">
                                <div class="w-8 h-11 rounded-lg bg-muted flex items-center justify-center flex-shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-muted-foreground/40"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-semibold text-foreground truncate">${p.bukuJudul}</p>
                                    <p class="text-[10px] text-muted-foreground">${p.tanggalPinjam}</p>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${p.status === 'dipinjam' ? 'bg-primary/10 text-primary' : p.status === 'dikembalikan' ? 'bg-success/10 text-success' : p.status === 'dibatalkan' ? 'bg-muted text-muted-foreground' : 'bg-destructive/10 text-destructive'}">${p.status}</span>
                            </div>
                        `).join('')}
                    </div>
                ` : '<p class="text-xs text-muted-foreground">Belum ada riwayat peminjaman.</p>'}
            </div>
        </div>
    `;
    
    openModal('detailModal');
}

function openEditModal(id) {
    const anggota = anggotaData.find(a => a.id === id);
    if (!anggota) return;
    
    document.getElementById('editId').value = anggota.id;
    document.getElementById('editUsername').value = anggota.username || '';
    document.getElementById('editRole').value = anggota.role || 'siswa';
    document.getElementById('editNis').value = anggota.nis;
    document.getElementById('editNama').value = anggota.nama;
    document.getElementById('editKelas').value = anggota.kelas;
    document.getElementById('editEmail').value = anggota.email;
    document.getElementById('editTelepon').value = anggota.telepon;
    document.getElementById('editStatus').value = anggota.status;
    document.getElementById('editAlamat').value = anggota.alamat || '';

    const input = document.getElementById('editMemberPhotoInput');
    const image = document.getElementById('editMemberPhotoPreview');
    if (image) revokePreviewObjectUrl(image);
    if (input) {
        input.value = '';
        input.dataset.currentSrc = anggota.foto || '';
    }
    renderMemberPhotoPreview('editMemberPhotoPreview', 'editMemberPhotoPlaceholder', anggota.foto || '');
    toggleMemberRoleFields('editRole', 'editNis', 'editKelas');
    
    openModal('editModal');
}

function toggleMemberRoleFields(roleId, nisId, kelasId) {
    const roleInput = document.getElementById(roleId);
    const nisInput = document.getElementById(nisId);
    const kelasInput = document.getElementById(kelasId);
    const usernameInput = document.getElementById(roleId === 'addRole' ? 'addUsername' : 'editUsername');
    if (!roleInput || !nisInput || !kelasInput) return;

    const isSiswa = roleInput.value === 'siswa';
    nisInput.required = isSiswa;
    kelasInput.required = false;
    nisInput.disabled = !isSiswa;
    kelasInput.disabled = !isSiswa;

    if (!isSiswa) {
        nisInput.value = '';
        kelasInput.value = '';
    } else if (usernameInput && usernameInput.value === '' && nisInput.value !== '') {
        usernameInput.value = nisInput.value;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const addInput = document.getElementById('addMemberPhotoInput');
    const editInput = document.getElementById('editMemberPhotoInput');
    const addRole = document.getElementById('addRole');
    const editRole = document.getElementById('editRole');

    if (addInput) {
        addInput.addEventListener('change', function() {
            updateMemberPhotoPreview(this, 'addMemberPhotoPreview', 'addMemberPhotoPlaceholder');
        });
    }

    if (editInput) {
        editInput.addEventListener('change', function() {
            updateMemberPhotoPreview(this, 'editMemberPhotoPreview', 'editMemberPhotoPlaceholder');
        });
    }

    if (addRole) {
        addRole.addEventListener('change', function() {
            toggleMemberRoleFields('addRole', 'addNis', 'addKelas');
        });
    }

    const addNis = document.getElementById('addNis');
    const addUsername = document.getElementById('addUsername');
    if (addNis && addUsername) {
        addNis.addEventListener('input', function() {
            const role = document.getElementById('addRole');
            if (role && role.value === 'siswa') {
                addUsername.value = this.value;
            }
        });
    }

    if (editRole) {
        editRole.addEventListener('change', function() {
            toggleMemberRoleFields('editRole', 'editNis', 'editKelas');
        });
    }

    const editNis = document.getElementById('editNis');
    const editUsername = document.getElementById('editUsername');
    if (editNis && editUsername) {
        editNis.addEventListener('input', function() {
            const role = document.getElementById('editRole');
            if (role && role.value === 'siswa') {
                editUsername.value = this.value;
            }
        });
    }

    resetAddMemberModal();
    toggleMemberRoleFields('addRole', 'addNis', 'addKelas');
});
</script>

<?php include BASE_PATH . '/includes/partials/footer.php'; ?>
