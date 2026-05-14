<?php
/**
 * Modul data anggota.
 * Menangani registrasi, CRUD anggota, dan sinkronisasi akun siswa.
 */

// Pastikan NIS anggota tetap unik.
function ensureUniqueMemberNis(string $nis, ?int $exceptId = null): void {
    if ($nis === '') {
        return;
    }

    $params = ['nis' => $nis];
    $sql = 'SELECT id FROM members WHERE nis = :nis';
    if ($exceptId !== null) {
        $sql .= ' AND id != :id';
        $params['id'] = $exceptId;
    }
    $sql .= ' LIMIT 1';

    if (dbFetchOne($sql, $params)) {
        throw new RuntimeException('NIS sudah terdaftar.');
    }
}

function ensureUniqueMemberUsername(string $username, ?int $exceptId = null): void {
    if ($username === '') {
        throw new RuntimeException('Username wajib diisi.');
    }

    $params = ['username' => $username];
    $sql = 'SELECT id FROM members WHERE username = :username';
    if ($exceptId !== null) {
        $sql .= ' AND id != :id';
        $params['id'] = $exceptId;
    }
    $sql .= ' LIMIT 1';

    if (dbFetchOne($sql, $params)) {
        throw new RuntimeException('Username sudah digunakan.');
    }
}


// Validasi data anggota dan akun siswa yang saling terhubung.
function validateMemberData(array $data, bool $requireEmail = true): void {
    $role = $data['role'] ?? 'siswa';

    if ($role !== 'admin' && $role !== 'siswa') {
        throw new RuntimeException('Role anggota tidak valid.');
    }

    if (($data['nama'] ?? '') === '') {
        throw new RuntimeException('Nama wajib diisi.');
    }

    if (($data['username'] ?? '') === '') {
        throw new RuntimeException('Username wajib diisi.');
    }

    if ($role === 'siswa' && ($data['nis'] ?? '') === '') {
        throw new RuntimeException('NIS wajib diisi untuk siswa.');
    }

    if (($data['status'] ?? '') !== 'aktif' && ($data['status'] ?? '') !== 'nonaktif') {
        throw new RuntimeException('Status anggota tidak valid.');
    }

    if ($requireEmail && ($data['email'] ?? '') === '') {
        throw new RuntimeException('Email wajib diisi untuk membuat akun siswa.');
    }

    if (($data['email'] ?? '') !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Email tidak valid.');
    }
}


// Pembuatan anggota baru, registrasi siswa, dan sinkronisasi akun.
function insertMemberRecord(array $data): int {
    dbExecute(
        'INSERT INTO members (nis, nama, kelas, email, telepon, status, alamat, foto) VALUES (:nis, :nama, :kelas, :email, :telepon, :status, :alamat, :foto)',
        [
            'nis' => $data['nis'],
            'nama' => $data['nama'],
            'kelas' => $data['kelas'],
            'email' => $data['email'],
            'telepon' => $data['telepon'],
            'status' => $data['status'],
            'alamat' => $data['alamat'],
            'foto' => $data['foto'] ?? null,
        ]
    );

    return dbLastInsertId();
}

function storeMemberPhotoUpload(array $file, ?string $currentPhoto = null): ?string {
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return $currentPhoto;
    }

    return storeUploadedProfilePhoto($file);
}

function createMember(array $data): array {
    if (($data['role'] ?? 'siswa') === 'siswa' && ($data['username'] ?? '') === '') {
        $data['username'] = $data['nis'] ?? '';
    }

    validateMemberData($data);
    ensureUniqueMemberNis($data['nis'] ?? '');
    ensureUniqueUserEmail($data['email']);
    ensureUniqueMemberUsername($data['username']);

    $temporaryPassword = generateTemporaryPassword();

    $role = $data['role'] ?? 'siswa';

    dbExecute(
        'INSERT INTO members (username, password_hash, role, nis, nama, kelas, email, telepon, status, alamat, foto) VALUES (:username, :password_hash, :role, :nis, :nama, :kelas, :email, :telepon, :status, :alamat, :foto)',
        [
            'username' => $data['username'],
            'password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
            'role' => $role,
            'nis' => $role === 'siswa' ? ($data['nis'] ?: null) : null,
            'nama' => $data['nama'],
            'kelas' => $role === 'siswa' ? ($data['kelas'] ?: null) : null,
            'email' => $data['email'],
            'telepon' => $data['telepon'],
            'status' => $data['status'],
            'alamat' => $data['alamat'],
            'foto' => $data['foto'] ?? null,
        ]
    );

    return [
        'member_id' => dbLastInsertId(),
        'username' => $data['username'],
        'temporary_password' => $temporaryPassword,
    ];
}

function generateNextNis(): string {
    $last = dbFetchOne('SELECT nis FROM members WHERE role = "siswa" AND nis IS NOT NULL ORDER BY id DESC LIMIT 1');
    if (!$last || !preg_match('/^(\d+)$/', (string) $last['nis'])) {
        // Mulai NIS baru dari tahun berjalan.
        return date('Y') . '0001';
    }

    return str_pad((string) (((int) $last['nis']) + 1), strlen($last['nis']), '0', STR_PAD_LEFT);
}

function validateRegistrationData(array $data): void {
    $requiredLabels = [
        'nama' => 'Nama lengkap',
        'username' => 'Username',
        'email' => 'Email',
        'password' => 'Password',
        'password_konfirmasi' => 'Konfirmasi password',
        'nis' => 'NIS',
        'kelas' => 'Kelas',
        'telepon' => 'Telepon',
        'alamat' => 'Alamat',
    ];

    foreach ($requiredLabels as $field => $label) {
        if (($data[$field] ?? '') === '') {
            throw new RuntimeException($label . ' wajib diisi.');
        }
    }

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Email tidak valid.');
    }

    if ($data['password'] !== $data['password_konfirmasi']) {
        throw new RuntimeException('Password dan konfirmasi password tidak cocok.');
    }

    if (strlen($data['password']) < 6) {
        throw new RuntimeException('Password minimal 6 karakter.');
    }
}

function registerStudent(array $data): array {
    validateRegistrationData($data);

    if (dbFetchOne('SELECT id FROM members WHERE username = :username LIMIT 1', ['username' => $data['username']])) {
        throw new RuntimeException('Username sudah digunakan.');
    }

    ensureUniqueUserEmail($data['email']);
    ensureUniqueMemberNis($data['nis']);

    dbExecute(
        'INSERT INTO members (username, password_hash, role, nis, nama, kelas, email, telepon, status, alamat, foto) VALUES (:username, :password_hash, "siswa", :nis, :nama, :kelas, :email, :telepon, "aktif", :alamat, NULL)',
        [
            'username' => $data['username'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'nis' => $data['nis'],
            'nama' => $data['nama'],
            'kelas' => $data['kelas'],
            'email' => $data['email'],
            'telepon' => $data['telepon'],
            'alamat' => $data['alamat'],
        ]
    );

    $user = dbFetchOne('SELECT * FROM members WHERE id = :id LIMIT 1', ['id' => dbLastInsertId()]);
    if (!$user) {
        throw new RuntimeException('Gagal membuat akun baru.');
    }

    return $user;
}


// Query dan perubahan data anggota untuk area admin.
function getMembers(array $filters = []): array {
    $sql = 'SELECT id, username, role, nis, nama, kelas, email, telepon, status, alamat, foto FROM members WHERE 1=1';
    $params = [];

    if (!empty($filters['search'])) {
        $sql .= ' AND (nama LIKE :search OR username LIKE :search OR nis LIKE :search OR kelas LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }

    if (!empty($filters['role'])) {
        $sql .= ' AND role = :role';
        $params['role'] = $filters['role'];
    }

    $sql .= ' ORDER BY nama ASC';
    $rows = dbFetchAll($sql, $params);
    foreach ($rows as &$row) {
        $row['foto'] = normalizeAssetPath($row['foto'] ?? null);
    }
    unset($row);
    return $rows;
}

function getMemberById(int $id): ?array {
    $row = dbFetchOne('SELECT id, username, role, nis, nama, kelas, email, telepon, status, alamat, foto FROM members WHERE id = :id LIMIT 1', ['id' => $id]);
    if ($row) {
        $row['foto'] = normalizeAssetPath($row['foto'] ?? null);
    }
    return $row;
}

function getMemberByName(string $name): ?array {
    $row = dbFetchOne('SELECT id, username, role, nis, nama, kelas, email, telepon, status, alamat, foto FROM members WHERE LOWER(nama) = LOWER(:name) LIMIT 1', ['name' => $name]);
    if ($row) {
        $row['foto'] = normalizeAssetPath($row['foto'] ?? null);
    }
    return $row;
}

function updateMember(int $id, array $data): void {
    if (($data['role'] ?? 'siswa') === 'siswa' && ($data['username'] ?? '') === '') {
        $data['username'] = $data['nis'] ?? '';
    }

    validateMemberData($data, false);
    ensureUniqueMemberNis($data['nis'] ?? '', $id);
    ensureUniqueMemberUsername($data['username'], $id);

    $existingMember = dbFetchOne('SELECT foto FROM members WHERE id = :id LIMIT 1', ['id' => $id]);
    if (!$existingMember) {
        throw new RuntimeException('Anggota tidak ditemukan.');
    }

    ensureUniqueUserEmail($data['email'], $id);

    $role = $data['role'] ?? 'siswa';

    dbExecute(
        'UPDATE members SET username = :username, role = :role, nis = :nis, nama = :nama, kelas = :kelas, email = :email, telepon = :telepon, status = :status, alamat = :alamat, foto = :foto WHERE id = :id',
        [
            'id' => $id,
            'username' => $data['username'],
            'role' => $role,
            'nis' => $role === 'siswa' ? ($data['nis'] ?: null) : null,
            'nama' => $data['nama'],
            'kelas' => $role === 'siswa' ? ($data['kelas'] ?: null) : null,
            'email' => $data['email'],
            'telepon' => $data['telepon'],
            'status' => $data['status'],
            'alamat' => $data['alamat'],
            'foto' => $data['foto'] ?? null,
        ]
    );

    $newPhoto = $data['foto'] ?? null;
    // Hapus foto lama yang sudah tidak dipakai.
    foreach (array_unique(array_filter([$existingMember['foto'] ?? null])) as $oldPhoto) {
        if ($oldPhoto !== $newPhoto) {
            deleteStoredProfilePhoto($oldPhoto);
        }
    }
}

function deleteMember(int $id): void {
    $loanExists = dbFetchOne('SELECT id FROM loans WHERE member_id = :id LIMIT 1', ['id' => $id]);
    if ($loanExists) {
        throw new RuntimeException('Anggota tidak dapat dihapus karena memiliki riwayat transaksi.');
    }

    $member = dbFetchOne('SELECT foto FROM members WHERE id = :id LIMIT 1', ['id' => $id]);
    dbExecute('DELETE FROM members WHERE id = :id', ['id' => $id]);

    foreach (array_unique(array_filter([$member['foto'] ?? null])) as $photoPath) {
        deleteStoredProfilePhoto($photoPath);
    }
}
