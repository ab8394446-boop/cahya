<?php

/**
 * Halaman pengaturan akun.
 * Menangani profil, password, dan foto.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

$userRole = $login_role;
$userName = $login_nama;
$csrfToken = $_SESSION['csrf_token'];
$redirect_settings = BASE_URL . ($userRole === 'admin' ? '/admin/settings.php' : '/siswa/settings.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if ($token !== $_SESSION['csrf_token']) {
        exit('CSRF token tidak valid.');
    }

    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $nama = trim(isset($_POST['nama']) ? $_POST['nama'] : '');
        $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $telepon = trim(isset($_POST['telepon']) ? $_POST['telepon'] : '');
        $alamat = trim(isset($_POST['alamat']) ? $_POST['alamat'] : '');

        if ($nama === '' || $email === '' || $telepon === '' || $alamat === '') {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Nama, email, telepon, dan alamat wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Email tidak valid.';
        } else {
            $email_sql = mysqli_real_escape_string($koneksi, $email);
            $cek_email = mysqli_query($koneksi, "SELECT id FROM members WHERE email = '$email_sql' AND id != " . (int) $login_id . " LIMIT 1");
            if ($cek_email && mysqli_num_rows($cek_email) > 0) {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = 'Email sudah digunakan akun lain.';
            } else {
                $nama_sql = mysqli_real_escape_string($koneksi, $nama);
                $telepon_sql = mysqli_real_escape_string($koneksi, $telepon);
                $alamat_sql = mysqli_real_escape_string($koneksi, $alamat);

                mysqli_begin_transaction($koneksi);
                $ok_member = mysqli_query($koneksi, "UPDATE members SET nama = '$nama_sql', email = '$email_sql', telepon = '$telepon_sql', alamat = '$alamat_sql' WHERE id = " . (int) $login_id);

                if ($ok_member) {
                    mysqli_commit($koneksi);
                    $_SESSION['nama'] = $nama;
                    if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
                        $_SESSION['user']['name'] = $nama;
                    }
                    $_SESSION['flash_type'] = 'success';
                    $_SESSION['flash_message'] = 'Profil berhasil diperbarui!';
                } else {
                    mysqli_rollback($koneksi);
                    $_SESSION['flash_type'] = 'error';
                    $_SESSION['flash_message'] = 'Profil gagal diperbarui.';
                }
            }
        }

        header('Location: ' . $redirect_settings);
        exit;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $password_lama = isset($_POST['password_lama']) ? $_POST['password_lama'] : '';
        $password_baru = isset($_POST['password_baru']) ? $_POST['password_baru'] : '';
        $password_konfirmasi = isset($_POST['password_konfirmasi']) ? $_POST['password_konfirmasi'] : '';

        if ($password_lama === '' || $password_baru === '' || $password_konfirmasi === '') {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Harap isi semua field password!';
        } elseif ($password_baru !== $password_konfirmasi) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Password baru dan konfirmasi tidak cocok!';
        } elseif (strlen($password_baru) < 6) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Password baru minimal 6 karakter.';
        } else {
            $cek_user = mysqli_query($koneksi, "SELECT password_hash FROM members WHERE id = " . (int) $login_id . " LIMIT 1");
            if ($cek_user && mysqli_num_rows($cek_user) > 0) {
                $data_user = mysqli_fetch_assoc($cek_user);
                if (
                    !password_verify($password_lama, $data_user['password_hash']) &&
                    md5($password_lama) !== $data_user['password_hash']
                ) {
                    $_SESSION['flash_type'] = 'error';
                    $_SESSION['flash_message'] = 'Password lama tidak sesuai!';
                } else {
                    $hash_baru = mysqli_real_escape_string($koneksi, password_hash($password_baru, PASSWORD_DEFAULT));
                    mysqli_query($koneksi, "UPDATE members SET password_hash = '$hash_baru' WHERE id = " . (int) $login_id);
                    $_SESSION['flash_type'] = 'success';
                    $_SESSION['flash_message'] = 'Password berhasil diubah!';
                }
            }
        }

        header('Location: ' . $redirect_settings);
        exit;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'upload_photo') {
        if (!isset($_FILES['photo']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Gagal mengunggah foto profil.';
        } elseif (($_FILES['photo']['size'] ?? 0) > 2 * 1024 * 1024) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Ukuran foto maksimal 2MB.';
        } else {
            $tmpPath = $_FILES['photo']['tmp_name'];
            $mime = mime_content_type($tmpPath);
            $ext = '';

            if ($mime === 'image/jpeg') {
                $ext = 'jpg';
            }
            if ($mime === 'image/png') {
                $ext = 'png';
            }

            if ($ext === '') {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = 'Format foto harus JPG atau PNG.';
            } else {
                if (!is_dir($folder_foto)) {
                    mkdir($folder_foto, 0775, true);
                }

                $foto_lama = $login_photo;
                $nama_file = 'user-' . $login_id . '-' . time() . '.' . $ext;
                $path_simpan = $folder_foto . '/' . $nama_file;
                $path_db = $path_foto . $nama_file;

                if (move_uploaded_file($tmpPath, $path_simpan)) {
                    mysqli_begin_transaction($koneksi);
                    $path_db_sql = mysqli_real_escape_string($koneksi, $path_db);
                    $ok_member = mysqli_query($koneksi, "UPDATE members SET foto = '$path_db_sql' WHERE id = " . (int) $login_id);

                    if ($ok_member) {
                        mysqli_commit($koneksi);
                        $_SESSION['photo_path'] = $path_db;
                        if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
                            $_SESSION['user']['photo_path'] = $path_db;
                        }
                        if ($foto_lama !== '') {
                            $filename = basename($foto_lama);
                            $file_lama = $folder_foto . '/' . $filename;
                            if (is_file($file_lama)) {
                                @unlink($file_lama);
                            }
                        }
                        $_SESSION['flash_type'] = 'success';
                        $_SESSION['flash_message'] = 'Foto profil berhasil diperbarui!';
                    } else {
                        mysqli_rollback($koneksi);
                        @unlink($path_simpan);
                        $_SESSION['flash_type'] = 'error';
                        $_SESSION['flash_message'] = 'Foto profil gagal diperbarui.';
                    }
                } else {
                    $_SESSION['flash_type'] = 'error';
                    $_SESSION['flash_message'] = 'Foto profil gagal disimpan.';
                }
            }
        }

        header('Location: ' . $redirect_settings);
        exit;
    }
}

$profile = [
    'nama' => $login_nama,
    'email' => '',
    'telepon' => '',
    'alamat' => '',
    'photo' => normalizeAssetPath($login_photo),
];

$ambil_profile = mysqli_query($koneksi, "SELECT nama, email, telepon, alamat, foto FROM members WHERE id = " . (int) $login_id . " LIMIT 1");
if ($ambil_profile && mysqli_num_rows($ambil_profile) > 0) {
    $data_profile = mysqli_fetch_assoc($ambil_profile);
    $profile['nama'] = $data_profile['nama'];
    $profile['email'] = $data_profile['email'];
    $profile['telepon'] = $data_profile['telepon'];
    $profile['alamat'] = $data_profile['alamat'];
    $profile['photo'] = normalizeAssetPath($data_profile['foto']);
}

$pageTitle = 'Pengaturan';
$currentPage = 'settings';
include __DIR__ . '/partials/header.php';
?>

<div class="min-h-screen bg-background">
    <?php include BASE_PATH . '/includes/partials/sidebar.php'; ?>

    <main class="xl:ml-64 p-4 sm:p-6 xl:p-8 pt-20 sm:pt-24 xl:pt-8">
        <div class="space-y-6">
            <div>
                <h2 class="text-2xl font-bold text-foreground">Pengaturan</h2>
                <p class="text-muted-foreground mt-1">Kelola profil, foto, dan keamanan akun Anda</p>
            </div>

            <div class="bg-card rounded-2xl border border-border shadow-sm p-6">
                <h3 class="text-lg font-semibold text-card-foreground mb-4 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    Foto Profil
                </h3>
                <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                    <div class="relative w-24 h-24">
                        <div class="relative w-24 h-24 rounded-full border-4 border-border bg-muted flex items-center justify-center overflow-hidden">
                            <?php if (!empty($profile['photo'])): ?>
                                <img src="<?php echo htmlspecialchars($profile['photo'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto profil <?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="text-3xl font-bold text-primary"><?php echo strtoupper(substr($userName, 0, 1)); ?></span>
                            <?php endif; ?>
                        </div>
                        <form method="POST" enctype="multipart/form-data" class="absolute -bottom-1 -right-1 z-10">
                            <input type="hidden" name="action" value="upload_photo">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            <label class="w-8 h-8 rounded-full bg-primary text-primary-foreground flex items-center justify-center cursor-pointer shadow-lg ring-2 ring-background transition-transform hover:scale-110">
                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"></path>
                                    <circle cx="12" cy="13" r="3"></circle>
                                </svg>
                                <input type="file" name="photo" accept="image/png,image/jpeg" class="hidden" onchange="this.form.submit()">
                            </label>
                        </form>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-foreground"><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-sm text-muted-foreground capitalize"><?php echo htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-xs text-muted-foreground mt-1">JPG/PNG, maksimal 2MB</p>
                    </div>
                </div>
            </div>

            <div class="bg-card rounded-2xl border border-border shadow-sm p-6">
                <h3 class="text-lg font-semibold text-card-foreground mb-4 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                        <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                    </svg>
                    Informasi Profil
                </h3>
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-foreground">Nama Lengkap</label>
                            <input type="text" name="nama" value="<?php echo htmlspecialchars($profile['nama'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-foreground">Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($profile['email'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-foreground">Telepon</label>
                            <input type="text" name="telepon" value="<?php echo htmlspecialchars($profile['telepon'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-foreground">Alamat</label>
                            <input type="text" name="alamat" value="<?php echo htmlspecialchars($profile['alamat'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        </div>
                    </div>
                    <div class="flex justify-end mt-4">
                        <button type="submit" class="w-full sm:w-auto h-10 px-4 bg-primary text-primary-foreground rounded-md text-sm font-medium hover:bg-primary/90 transition-colors shadow-md flex items-center justify-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            Simpan Profil
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-card rounded-2xl border border-border shadow-sm p-6">
                <h3 class="text-lg font-semibold text-card-foreground mb-4 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary">
                        <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                    </svg>
                    Ubah Password
                </h3>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-foreground">Password Lama</label>
                            <input type="password" name="password_lama" placeholder="Masukkan password lama" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-sm font-medium text-foreground">Password Baru</label>
                            <input type="password" name="password_baru" placeholder="Masukkan password baru" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        </div>
                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="text-sm font-medium text-foreground">Konfirmasi Password</label>
                            <input type="password" name="password_konfirmasi" placeholder="Ulangi password baru" class="w-full h-10 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring">
                        </div>
                    </div>
                    <div class="flex justify-end mt-4">
                        <button type="submit" class="w-full sm:w-auto h-10 px-4 border border-input bg-background rounded-md text-sm font-medium hover:bg-muted transition-colors flex items-center justify-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                            </svg>
                            Ubah Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>