<?php
require __DIR__ . '/../core/bootstrap.php';
$u = auth();
$rules = ['tanggal' => ['date'], 'jenis' => ['in', ['lain', 'modal']], 'sumber' => ['str', 150], 'nominal' => ['num', 0.01]];
$manual = function (int $id) {
    $r = lock_row('pemasukan', $id);
    if ($r['penjualan_id']) fail('Pemasukan penjualan hanya dapat diubah melalui menu Penjualan', 409);
};
if (method() === 'GET') {
    if (isset($_GET['id'])) ok(row('SELECT * FROM pemasukan WHERE id=?', [id_param()]) ?? fail('Data tidak ditemukan', 404));
    ok(rows('SELECT * FROM pemasukan ORDER BY tanggal DESC, id DESC LIMIT 500'));
}
if (method() === 'POST') {
    $d = validate(input(), $rules);
    $id = tx(function () use ($u, $d) {
        once($u['id']);
        q('INSERT INTO pemasukan (user_id,tanggal,jenis,sumber,nominal) VALUES (?,?,?,?,?)',
            [$u['id'], $d['tanggal'], $d['jenis'], $d['sumber'], $d['nominal']]);
        return (int)db()->lastInsertId();
    });
    ok(['id' => $id], 'Pemasukan dicatat', 201);
}
if (method() === 'PUT') {
    $id = id_param();
    $d = validate(input(), $rules);
    tx(function () use ($id, $d, $manual) {
        $manual($id);
        q('UPDATE pemasukan SET tanggal=?, jenis=?, sumber=?, nominal=? WHERE id=?',
            [$d['tanggal'], $d['jenis'], $d['sumber'], $d['nominal'], $id]);
    });
    ok(null, 'Pemasukan diperbarui');
}
if (method() === 'DELETE') {
    $id = id_param();
    tx(function () use ($id, $manual) { $manual($id); q('DELETE FROM pemasukan WHERE id=?', [$id]); });
    ok(null, 'Pemasukan dihapus');
}
fail('Metode tidak diizinkan', 405);
