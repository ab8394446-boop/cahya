<?php
/**
 * Helper autentikasi dan otorisasi.
 * Menangani sesi login, CSRF, dan pembaruan profil pengguna.
 */

// Helper status login dan konteks pengguna saat ini.
function isLoggedIn(): bool {
    return isset($_SESSION['user']) && !empty($_SESSION['user']);
}

function getUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function getUserId(): ?int {
    return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
}

function getUserRole(): string {
    return $_SESSION['user']['role'] ?? 'guest';
}

function getUserName(): string {
    return $_SESSION['user']['name'] ?? 'Guest';
}

function getCurrentMemberId(): ?int {
    return isset($_SESSION['user']['member_id']) && $_SESSION['user']['member_id'] !== null
        ? (int) $_SESSION['user']['member_id']
        : null;
}

function clearAuthenticatedUser(): void {
    unset($_SESSION['user']);
}

function mapUserSession(array $user): array {
    // Bentuk payload session dari data user.
    return [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'name' => $user['nama'],
        'role' => $user['role'],
        'member_id' => $user['role'] === 'siswa' ? (int) $user['id'] : null,
        'photo_path' => normalizeAssetPath($user['foto'] ?? null),
    ];
}


// Validasi akses pengguna berdasarkan status anggota yang tersimpan.
function getCurrentMemberStatus(): ?string {
    $memberId = getCurrentMemberId();
    if (!$memberId) {
        return null;
    }

    $member = dbFetchOne('SELECT status FROM members WHERE id = :id LIMIT 1', ['id' => $memberId]);
    return $member['status'] ?? null;
}

function assertUserCanAuthenticate(array $user): void {
    if (($user['role'] ?? '') !== 'siswa') {
        return;
    }

    $member = dbFetchOne('SELECT status FROM members WHERE id = :id LIMIT 1', ['id' => (int) $user['id']]);
    if (!$member || ($member['status'] ?? 'nonaktif') !== 'aktif') {
        throw new RuntimeException(getBlockedStudentMessage());
    }
}

function ensureActiveStudentAccessOrLogout(): void {
    if (!isLoggedIn() || getUserRole() !== 'siswa') {
        return;
    }

    // Logout siswa yang sudah nonaktif.
    if (getCurrentMemberStatus() !== 'aktif') {
        clearAuthenticatedUser();
        setFlash('error', getBlockedStudentMessage());
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }

    ensureActiveStudentAccessOrLogout();
}

function requireAdmin(): void {
    requireLogin();
    if (getUserRole() !== 'admin') {
        header('Location: ' . BASE_URL . '/siswa/dashboard.php');
        exit;
    }
}


// Helper perlindungan CSRF untuk semua form aplikasi.
function generateCsrfToken(): string {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function rotateCsrfToken(): string {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function requireCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken((string) $token)) {
        http_response_code(419);
        exit('CSRF token tidak valid.');
    }
}


// Proses login, logout, dan sinkronisasi sesi pengguna.
function authenticateUser(string $identifier, string $password): ?array {
    $identifier = inputValue($identifier);

    // Cari user dari username atau email di tabel members.
    $user = dbFetchOne('SELECT * FROM members WHERE username = :identifier LIMIT 1', ['identifier' => $identifier]);
    if (!$user && filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        $user = dbFetchOne('SELECT * FROM members WHERE email = :identifier LIMIT 1', ['identifier' => $identifier]);
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    return $user;
}

function loginUser(array $user): void {
    assertUserCanAuthenticate($user);
    // Regenerasi session setelah login.
    session_regenerate_id(true);
    $_SESSION['user'] = mapUserSession($user);
    rotateCsrfToken();
}

function refreshCurrentUser(): void {
    $userId = getUserId();
    if (!$userId) {
        return;
    }

    $user = dbFetchOne('SELECT * FROM members WHERE id = :id LIMIT 1', ['id' => $userId]);
    if ($user) {
        $_SESSION['user'] = mapUserSession($user);
    }
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}


// Kelola profil pengguna yang sedang login.
function getCurrentUserProfile(): array {
    $user = dbFetchOne('SELECT * FROM members WHERE id = :id LIMIT 1', ['id' => getUserId()]);
    if (!$user) {
        throw new RuntimeException('Profil pengguna tidak ditemukan.');
    }

    return [
        'nama' => $user['nama'],
        'email' => $user['email'] ?? '',
        'telepon' => $user['telepon'] ?? '',
        'alamat' => $user['alamat'] ?? '',
        'photo' => normalizeAssetPath($user['foto'] ?? null),
    ];
}

function ensureUniqueUserEmail(string $email, ?int $exceptUserId = null): void {
    $params = ['email' => $email];
    $sql = 'SELECT id FROM members WHERE email = :email';
    if ($exceptUserId !== null) {
        $sql .= ' AND id != :id';
        $params['id'] = $exceptUserId;
    }
    $sql .= ' LIMIT 1';

    if (dbFetchOne($sql, $params)) {
        throw new RuntimeException('Email sudah digunakan akun lain.');
    }
}

function updateCurrentUserProfile(array $data): void {
    $userId = getUserId();
    if ($data['nama'] === '' || $data['email'] === '' || $data['telepon'] === '' || $data['alamat'] === '') {
        throw new RuntimeException('Nama, email, telepon, dan alamat wajib diisi.');
    }

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Email tidak valid.');
    }

    ensureUniqueUserEmail($data['email'], $userId);

    db()->beginTransaction();

    try {
        dbExecute(
            'UPDATE members SET nama = :nama, email = :email, telepon = :telepon, alamat = :alamat WHERE id = :id',
            [
                'id' => $userId,
                'nama' => $data['nama'],
                'email' => $data['email'],
                'telepon' => $data['telepon'],
                'alamat' => $data['alamat'],
            ]
        );

        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }

    refreshCurrentUser();
}

function deleteStoredProfilePhoto(?string $photoPath): void {
    if (!$photoPath) {
        return;
    }

    $normalizedPhotoPath = normalizeAssetPath($photoPath);
    if (!$normalizedPhotoPath || !str_starts_with($normalizedPhotoPath, PROFILE_PHOTOS_PATH)) {
        return;
    }

    $fullPath = BASE_PATH . '/' . ltrim($normalizedPhotoPath, '/');
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function storeUploadedProfilePhoto(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah foto profil.');
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 2MB.');
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('File foto tidak valid.');
    }

    $mime = mime_content_type($tmpPath) ?: '';
    $extension = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        default => null,
    };

    if ($extension === null) {
        throw new RuntimeException('Format foto harus JPG atau PNG.');
    }

    if (!is_dir(PROFILE_PHOTOS_DIR) && !mkdir(PROFILE_PHOTOS_DIR, 0775, true) && !is_dir(PROFILE_PHOTOS_DIR)) {
        throw new RuntimeException('Folder foto profil tidak dapat dibuat.');
    }

    // Buat nama file foto baru.
    $filename = 'user-' . getUserId() . '-' . time() . '.' . $extension;
    $targetPath = PROFILE_PHOTOS_DIR . '/' . $filename;
    if (!move_uploaded_file($tmpPath, $targetPath)) {
        throw new RuntimeException('Foto profil gagal disimpan.');
    }

    return PROFILE_PHOTOS_PATH . $filename;
}

function uploadCurrentUserPhoto(array $file): void {
    $existing = getCurrentUserProfile();
    $oldPhoto = $existing['photo'] ?? null;
    $newPhoto = storeUploadedProfilePhoto($file);

    try {
        dbExecute('UPDATE members SET foto = :foto WHERE id = :id', [
            'foto' => $newPhoto,
            'id' => getUserId(),
        ]);
    } catch (Throwable $e) {
        deleteStoredProfilePhoto($newPhoto);
        throw $e;
    }

    // Hapus foto lama setelah update sukses.
    deleteStoredProfilePhoto($oldPhoto);
    refreshCurrentUser();
}

function changeCurrentUserPassword(string $oldPassword, string $newPassword, string $confirmation): void {
    if ($oldPassword === '' || $newPassword === '' || $confirmation === '') {
        throw new RuntimeException('Harap isi semua field password!');
    }

    if ($newPassword !== $confirmation) {
        throw new RuntimeException('Password baru dan konfirmasi tidak cocok!');
    }

    if (strlen($newPassword) < 6) {
        throw new RuntimeException('Password baru minimal 6 karakter.');
    }

    $user = dbFetchOne('SELECT password_hash FROM members WHERE id = :id LIMIT 1', ['id' => getUserId()]);
    if (!$user || !password_verify($oldPassword, $user['password_hash'])) {
        throw new RuntimeException('Password lama tidak sesuai!');
    }

    // Simpan hash password baru.
    dbExecute('UPDATE members SET password_hash = :password_hash WHERE id = :id', [
        'id' => getUserId(),
        'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
    ]);
}
