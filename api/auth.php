<?php
require __DIR__ . '/../core/bootstrap.php';
$action = $_GET['action'] ?? '';
$token = fn() => $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

if ($action === 'register' && method() === 'POST') {
    $d = validate(input(), ['nama' => ['str', 100], 'username' => ['str', 50], 'password' => ['str', 72]]);
    if (strlen($d['password']) < 8 || strlen($d['password']) > 72) fail('Password harus 8-72 karakter');
    // Pendaftar pertama = admin aktif; berikutnya kasir yang menunggu persetujuan
    $first = !row('SELECT id FROM users LIMIT 1');
    q('INSERT INTO users (nama,username,password,role,aktif) VALUES (?,?,?,?,?)',
        [$d['nama'], $d['username'], password_hash($d['password'], PASSWORD_DEFAULT), $first ? 'admin' : 'kasir', (int)$first]);
    ok(null, $first ? 'Akun admin dibuat' : 'Registrasi berhasil, menunggu persetujuan admin', 201);
}
if ($action === 'login' && method() === 'POST') {
    $d = validate(input(), ['username' => ['str', 50], 'password' => ['str', 72]]);
    $u = row('SELECT *, terkunci_sampai > NOW() AS terkunci FROM users WHERE username=?', [$d['username']]);
    if ($u && $u['terkunci']) fail('Terlalu banyak percobaan. Coba lagi 15 menit lagi', 429);
    if (!$u || !password_verify($d['password'], $u['password'])) {
        if ($u) q('UPDATE users SET terkunci_sampai=IF(gagal_login>=4, NOW()+INTERVAL 15 MINUTE, NULL),
                   gagal_login=IF(gagal_login>=4, 0, gagal_login+1) WHERE id=?', [$u['id']]);
        fail('Username atau password salah', 401);
    }
    if (!$u['aktif']) fail('Akun belum diaktifkan admin', 403);
    q('UPDATE users SET gagal_login=0, terkunci_sampai=NULL WHERE id=?', [$u['id']]);
    session_regenerate_id(true);
    $_SESSION = ['uid' => $u['id']];
    ok(['user' => ['id' => $u['id'], 'nama' => $u['nama'], 'role' => $u['role']], 'csrf_token' => $token()], 'Login berhasil');
}
if ($action === 'me') ok(['user' => auth(['admin', 'kasir']), 'csrf_token' => $token()]);
if ($action === 'logout' && method() === 'POST') {
    auth(['admin', 'kasir']);
    $_SESSION = [];
    session_destroy();
    ok(null, 'Logout berhasil');
}
if ($action === 'users') {
    $me = auth();
    if (method() === 'GET') ok(rows('SELECT id,nama,username,role,aktif FROM users ORDER BY nama'));
    if (method() === 'PUT') {
        $id = id_param();
        if ($id === (int)$me['id']) fail('Tidak dapat mengubah akun sendiri');
        $d = validate(input(), ['role' => ['in', ['admin', 'kasir']], 'aktif' => ['in', [0, 1]]]);
        q('UPDATE users SET role=?, aktif=? WHERE id=?', [$d['role'], $d['aktif'], $id]);
        ok(null, 'Pengguna diperbarui');
    }
}
fail('Endpoint tidak ditemukan', 404);
