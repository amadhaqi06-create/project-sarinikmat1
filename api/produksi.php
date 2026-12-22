<?php
require __DIR__ . '/../core/bootstrap.php';
$u = auth();

if (method() === 'GET') {
    $sql = 'SELECT x.*, p.nama AS produk FROM produksi x JOIN produk p ON p.id=x.produk_id';
    if (!isset($_GET['id'])) ok(rows("$sql ORDER BY x.tanggal DESC, x.id DESC LIMIT 500"));
    $r = row("$sql WHERE x.id=?", [id_param()]) ?? fail('Data tidak ditemukan', 404);
    $r['detail'] = rows('SELECT d.*, b.nama, b.satuan FROM detail_produksi d JOIN bahan_baku b ON b.id=d.bahan_id WHERE produksi_id=?', [$r['id']]);
    ok($r);
}
if (method() === 'POST') {
    $in = input();
    $d = validate($in, ['produk_id' => ['int', 1], 'tanggal' => ['date'], 'jumlah_hasil' => ['int', 1], 'catatan' => ['?str', 255]]);
    if (empty($in['bahan']) || !is_array($in['bahan'])) fail('Bahan yang dipakai wajib diisi');
    $pakai = [];
    foreach ($in['bahan'] as $b) {
        $b = validate((array)$b, ['bahan_id' => ['int', 1], 'jumlah' => ['num', 0.001]]);
        $pakai[(int)$b['bahan_id']] = ($pakai[(int)$b['bahan_id']] ?? 0) + round((float)$b['jumlah'], 3);
    }
    ksort($pakai); // urutan kunci tetap, mengurangi risiko deadlock
    $id = tx(function () use ($u, $d, $pakai) {
        once($u['id']);
        $p = lock_row('produk', (int)$d['produk_id']);
        if (!$p['aktif']) fail('Produk tidak aktif');
        q('INSERT INTO produksi (produk_id,user_id,tanggal,jumlah_hasil,catatan) VALUES (?,?,?,?,?)',
            [$p['id'], $u['id'], $d['tanggal'], $d['jumlah_hasil'], $d['catatan']]);
        $id = (int)db()->lastInsertId();
        $biaya = 0;
        foreach ($pakai as $bid => $jml) {
            $b = lock_row('bahan_baku', $bid);
            if (!$b['aktif']) fail("Bahan {$b['nama']} tidak aktif");
            if ($b['stok'] < $jml) fail("Stok {$b['nama']} tidak cukup (tersedia {$b['stok']} {$b['satuan']})");
            q('UPDATE bahan_baku SET stok=stok-? WHERE id=?', [$jml, $bid]);
            q('INSERT INTO detail_produksi (produksi_id,bahan_id,jumlah,harga) VALUES (?,?,?,?)', [$id, $bid, $jml, $b['harga']]);
            mutasi('bahan', $bid, -$jml, "Produksi #$id", $u['id']);
            $biaya += $jml * $b['harga'];
        }
        $hasil = (int)$d['jumlah_hasil'];
        $hpp = ($p['stok'] * $p['hpp'] + $biaya) / ($p['stok'] + $hasil);
        q('UPDATE produk SET stok=stok+?, hpp=? WHERE id=?', [$hasil, round($hpp, 2), $p['id']]);
        q('UPDATE produksi SET total_biaya=? WHERE id=?', [round($biaya, 2), $id]);
        mutasi('produk', (int)$p['id'], $hasil, "Produksi #$id", $u['id']);
        return $id;
    });
    ok(['id' => $id], 'Produksi dicatat', 201);
}
if (method() === 'DELETE') {
    $id = id_param();
    tx(function () use ($u, $id) {
        $x = lock_row('produksi', $id);
        if ($x['status'] === 'batal') fail('Sudah dibatalkan', 409);
        $p = lock_row('produk', (int)$x['produk_id']);
        $sisa = $p['stok'] - $x['jumlah_hasil'];
        if ($sisa < 0) fail('Sebagian hasil sudah terjual, produksi tidak dapat dibatalkan');
        $hpp = $sisa > 0 ? max(0, ($p['stok'] * $p['hpp'] - $x['total_biaya']) / $sisa) : $p['hpp'];
        q('UPDATE produk SET stok=?, hpp=? WHERE id=?', [$sisa, round($hpp, 2), $p['id']]);
        mutasi('produk', (int)$p['id'], -$x['jumlah_hasil'], "Batal produksi #$id", $u['id']);
        foreach (rows('SELECT * FROM detail_produksi WHERE produksi_id=? ORDER BY bahan_id', [$id]) as $r) {
            q('UPDATE bahan_baku SET stok=stok+? WHERE id=?', [$r['jumlah'], $r['bahan_id']]);
            mutasi('bahan', (int)$r['bahan_id'], (float)$r['jumlah'], "Batal produksi #$id", $u['id']);
        }
        q("UPDATE produksi SET status='batal' WHERE id=?", [$id]);
    });
    ok(null, 'Produksi dibatalkan');
}
fail('Metode tidak diizinkan', 405);
