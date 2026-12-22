<?php
require __DIR__ . '/../core/bootstrap.php';
$u = auth();

/* Membatalkan efek pembelian terhadap stok & harga rata-rata */
function balik_stok(array $r, int $uid): void {
    if ($r['jenis'] !== 'bahan_baku') return;
    $b = lock_row('bahan_baku', (int)$r['bahan_id']);
    $sisa = round($b['stok'] - $r['jumlah_bahan'], 3);
    if ($sisa < 0) fail('Bahan sudah terpakai, pembelian tidak dapat diubah/dihapus', 409);
    $harga = $sisa > 0 ? max(0, ($b['stok'] * $b['harga'] - $r['nominal']) / $sisa) : $b['harga'];
    q('UPDATE bahan_baku SET stok=?, harga=? WHERE id=?', [$sisa, round($harga, 2), $b['id']]);
    mutasi('bahan', (int)$b['id'], -$r['jumlah_bahan'], "Koreksi pembelian #{$r['id']}", $uid);
}
function data_pengeluaran(): array {
    $in = input();
    $d = validate($in, ['tanggal' => ['date'], 'jenis' => ['in', ['bahan_baku', 'operasional']],
        'keterangan' => ['str', 150], 'nominal' => ['num', 0.01]]);
    $beli = $d['jenis'] === 'bahan_baku';
    $b = $beli ? validate($in, ['bahan_id' => ['int', 1], 'jumlah_bahan' => ['num', 0.001]]) : [];
    return $d + ['bahan_id' => $b['bahan_id'] ?? null, 'jumlah_bahan' => $b['jumlah_bahan'] ?? null];
}
function tambah_stok(array $d, int $id, int $uid): void {
    if ($d['jenis'] !== 'bahan_baku') return;
    $b = lock_row('bahan_baku', (int)$d['bahan_id']);
    if (!$b['aktif']) fail('Bahan tidak aktif');
    $harga = ($b['stok'] * $b['harga'] + $d['nominal']) / ($b['stok'] + $d['jumlah_bahan']);
    q('UPDATE bahan_baku SET stok=stok+?, harga=? WHERE id=?', [$d['jumlah_bahan'], round($harga, 2), $b['id']]);
    mutasi('bahan', (int)$b['id'], (float)$d['jumlah_bahan'], "Pembelian #$id", $uid);
}

if (method() === 'GET') {
    if (isset($_GET['id'])) ok(row('SELECT * FROM pengeluaran WHERE id=?', [id_param()]) ?? fail('Data tidak ditemukan', 404));
    ok(rows('SELECT * FROM pengeluaran ORDER BY tanggal DESC, id DESC LIMIT 500'));
}
if (method() === 'POST') {
    $d = data_pengeluaran();
    $id = tx(function () use ($u, $d) {
        once($u['id']);
        q('INSERT INTO pengeluaran (tanggal,jenis,keterangan,nominal,bahan_id,jumlah_bahan,user_id) VALUES (?,?,?,?,?,?,?)',
            [...array_values($d), $u['id']]);
        $id = (int)db()->lastInsertId();
        tambah_stok($d, $id, $u['id']);
        return $id;
    });
    ok(['id' => $id], 'Pengeluaran dicatat', 201);
}
if (method() === 'PUT') {
    $id = id_param();
    $d = data_pengeluaran();
    tx(function () use ($u, $id, $d) {
        balik_stok(lock_row('pengeluaran', $id), $u['id']);
        q('UPDATE pengeluaran SET tanggal=?,jenis=?,keterangan=?,nominal=?,bahan_id=?,jumlah_bahan=? WHERE id=?',
            [...array_values($d), $id]);
        tambah_stok($d, $id, $u['id']);
    });
    ok(null, 'Pengeluaran diperbarui');
}
if (method() === 'DELETE') {
    $id = id_param();
    tx(function () use ($u, $id) {
        balik_stok(lock_row('pengeluaran', $id), $u['id']);
        q('DELETE FROM pengeluaran WHERE id=?', [$id]);
    });
    ok(null, 'Pengeluaran dihapus');
}
fail('Metode tidak diizinkan', 405);
