<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

class ApiError extends Exception {
    public function __construct(string $msg, int $code = 422, public array $errors = []) {
        parent::__construct($msg, $code);
    }
}
function fail(string $msg, int $code = 422, array $errors = []): never {
    throw new ApiError($msg, $code, $errors);
}
function ok(mixed $data = null, string $msg = 'Berhasil', int $code = 200): never {
    http_response_code($code);
    echo json_encode(['success' => true, 'message' => $msg, 'data' => $data]);
    exit;
}
set_exception_handler(function (Throwable $e) {
    $errors = [];
    if ($e instanceof ApiError) {
        [$code, $msg, $errors] = [$e->getCode(), $e->getMessage(), $e->errors];
    } elseif ($e instanceof PDOException && $e->getCode() === '23000') {
        [$code, $msg] = [409, 'Data sudah ada atau masih dipakai data lain'];
    } else {
        error_log((string)$e);
        [$code, $msg] = [500, 'Terjadi kesalahan pada server'];
    }
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg, 'errors' => (object)$errors]);
});

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
ini_set('session.use_strict_mode', '1');
session_start();

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = require __DIR__ . '/../config/database.php';
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function tx(callable $fn): mixed {
    db()->beginTransaction();
    try { $r = $fn(); db()->commit(); return $r; }
    catch (Throwable $e) { db()->rollBack(); throw $e; }
}
function method(): string { return $_SERVER['REQUEST_METHOD']; }
function input(): array {
    $d = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($d)) fail('Format JSON tidak valid', 400);
    return $d;
}

/* Aturan: [tipe, batas]. Tipe: str, int, num, date, in. Awalan ? = opsional */
function validate(array $d, array $rules): array {
    $out = $err = [];
    foreach ($rules as $k => $r) {
        $type = ltrim($r[0], '?');
        $arg = $r[1] ?? null;
        $v = $d[$k] ?? null;
        if (is_string($v)) $v = trim($v);
        if ($v === null || $v === '') {
            if ($r[0][0] === '?') $out[$k] = null; else $err[$k] = 'Wajib diisi';
            continue;
        }
        if (!is_scalar($v) || is_bool($v)) { $err[$k] = 'Tidak valid'; continue; }
        $valid = match ($type) {
            'str'  => mb_strlen((string)$v) <= $arg,
            'int'  => filter_var($v, FILTER_VALIDATE_INT) !== false && $v >= $arg && $v <= 1000000,
            'num'  => is_numeric($v) && $v >= $arg && $v <= 999999999,
            'date' => ($t = DateTime::createFromFormat('!Y-m-d', (string)$v)) && $t->format('Y-m-d') === $v,
            'in'   => in_array($v, $arg, true),
        };
        if ($valid) $out[$k] = $v; else $err[$k] = 'Nilai tidak valid';
    }
    if ($err) fail('Validasi gagal', 422, $err);
    return $out;
}
function id_param(): int { return (int)validate($_GET, ['id' => ['int', 1]])['id']; }

/* Wajib login; role & status dibaca ulang dari database; CSRF untuk non-GET */
function auth(array $roles = ['admin']): array {
    $u = row('SELECT id,nama,username,role FROM users WHERE id=? AND aktif=1', [$_SESSION['uid'] ?? 0]);
    if (!$u) fail('Silakan login', 401);
    if (!in_array($u['role'], $roles, true)) fail('Akses ditolak', 403);
    if (method() !== 'GET' && !hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))
        fail('Token keamanan tidak valid', 403);
    return $u;
}
/* Cegah transaksi ganda. Panggil di dalam tx() */
function once(int $uid): void {
    $key = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
    if (!preg_match('/^[A-Za-z0-9-]{16,64}$/', $key)) fail('Header Idempotency-Key wajib diisi', 400);
    try { q('INSERT INTO request_unik (user_id,kunci) VALUES (?,?)', [$uid, $key]); }
    catch (PDOException $e) {
        if ($e->getCode() === '23000') fail('Transaksi ini sudah pernah disimpan', 409);
        throw $e;
    }
}
function mutasi(string $item, int $id, float $jumlah, string $ket, int $uid): void {
    q('INSERT INTO mutasi_stok (item,item_id,jumlah,keterangan,user_id) VALUES (?,?,?,?,?)', [$item, $id, $jumlah, $ket, $uid]);
}
function lock_row(string $table, int $id): array {   // $table selalu konstanta dari kode
    return row("SELECT * FROM $table WHERE id=? FOR UPDATE", [$id]) ?? fail('Data tidak ditemukan', 404);
}
