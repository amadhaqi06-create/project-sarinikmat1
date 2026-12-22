<?php
require __DIR__ . '/../core/bootstrap.php';
$u = auth(method() === 'DELETE' ? ['admin'] : ['admin', 'kasir']);

if (method() === 'GET') {
    if (!isset($_GET['id'])) ok(rows('SELECT * FROM penjualan ORDER BY tanggal DESC, id DESC LIMIT 500'));
    $r = row('SELECT * FROM penjualan WHERE id=?', [id_param()]) ?? fail('Data tidak ditemukan', 404);
    $r['detail'] = rows('SELECT d.produk_id, p.nama, d.jumlah, d.harga, d.subtotal FROM detail_penjualan d JOIN produk p ON p.id=d.produk_id WHERE penjualan_id=?', [$r['id']]);
    ok($r);
}
if (method() === 'POST') {
    $in = input();
    $d = validate($in, ['tanggal' => ['date'], 'pelanggan' => ['?str', 100], 'dibayar' => ['num', 0]]);
    if (empty($in['items']) || !is_array($in['items'])) fail('Item penjualan wajib diisi');
    $items = [];
    foreach ($in['items'] as $i) {
        $i = validate((array)$i, ['produk_id' => ['int', 1], 'jumlah' => ['int', 1]]);
        $items[(int)$i['produk_id']] = ($items[(int)$i['produk_id']] ?? 0) + (int)$i['jumlah'];
    }
    ksort($items);
    $hasil = tx(function () use ($u, $d, $items) {
        once($u['id']);
        q('INSERT INTO penjualan (user_id,tanggal,pelanggan) VALUES (?,?,?)', [$u['id'], $d['tanggal'], $d['pelanggan']]);
        $id = (int)db()->lastInsertId();
        $total = 0;
        foreach ($items as $pid => $jml) {
            $p = lock_row('produk', $pid);
            if (!$p['aktif']) fail("Produk {$p['nama']} tidak aktif");
            if ($p['stok'] < $jml) fail("Stok {$p['nama']} tidak cukup (tersedia {$p['stok']})");
            $sub = round($jml * $p['harga_jual'], 2);   // harga selalu dari database
            $total += $sub;
            q('INSERT INTO detail_penjualan (penjualan_id,produk_id,jumlah,harga,hpp,subtotal) VALUES (?,?,?,?,?,?)',
                [$id, $pid, $jml, $p['harga_jual'], $p['hpp'], $sub]);
            q('UPDATE produk SET stok=stok-? WHERE id=?', [$jml, $pid]);
            mutasi('produk', $pid, -$jml, "Penjualan #$id", $u['id']);
        }
        $total = round($total, 2);
        if ($d['dibayar'] < $total) fail("Pembayaran kurang. Total: $total");
        $kembali = round($d['dibayar'] - $total, 2);
        q('UPDATE penjualan SET total=?, dibayar=?, kembalian=? WHERE id=?', [$total, $d['dibayar'], $kembali, $id]);
        q("INSERT INTO pemasukan (user_id,tanggal,jenis,sumber,nominal,penjualan_id) VALUES (?,?,'penjualan',?,?,?)",
            [$u['id'], $d['tanggal'], "Penjualan #$id", $total, $id]);
        return ['id' => $id, 'total' => $total, 'kembalian' => $kembali];
    });
    ok($hasil, 'Penjualan disimpan', 201);
}
if (method() === 'DELETE') {
    $id = id_param();
    tx(function () use ($u, $id) {
        if (lock_row('penjualan', $id)['status'] === 'batal') fail('Sudah dibatalkan', 409);
        foreach (rows('SELECT * FROM detail_penjualan WHERE penjualan_id=? ORDER BY produk_id', [$id]) as $r) {
            $p = lock_row('produk', (int)$r['produk_id']);
            $hpp = ($p['stok'] * $p['hpp'] + $r['jumlah'] * $r['hpp']) / ($p['stok'] + $r['jumlah']);
            q('UPDATE produk SET stok=stok+?, hpp=? WHERE id=?', [$r['jumlah'], round($hpp, 2), $p['id']]);
            mutasi('produk', (int)$p['id'], (float)$r['jumlah'], "Batal penjualan #$id", $u['id']);
        }
        q('DELETE FROM pemasukan WHERE penjualan_id=?', [$id]);
        q("UPDATE penjualan SET status='batal' WHERE id=?", [$id]);
    });
    ok(null, 'Penjualan dibatalkan');
}
fail('Metode tidak diizinkan', 405);
