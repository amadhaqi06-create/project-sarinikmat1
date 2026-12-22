<?php
/* CRUD bersama untuk produk & bahan baku (nama tabel/kolom hanya dari kode) */
function master(string $table, string $item, array $rules, string $select): never {
    $u = auth(method() === 'GET' ? ['admin', 'kasir'] : ['admin']);
    if (method() === 'GET') {
        if (isset($_GET['id'])) ok(row("$select AND t.id=?", [id_param()]) ?? fail('Data tidak ditemukan', 404));
        ok(rows("$select AND t.nama LIKE ? ORDER BY t.nama", ['%' . ($_GET['cari'] ?? '') . '%']));
    }
    if (method() === 'POST' && ($_GET['action'] ?? '') === 'penyesuaian') {
        $d = validate(input(), ['id' => ['int', 1], 'jumlah' => ['num', -999999], 'keterangan' => ['str', 150]]);
        tx(function () use ($table, $item, $d, $u) {
            once($u['id']);
            $r = lock_row($table, (int)$d['id']);
            if ($r['stok'] + $d['jumlah'] < 0) fail('Stok tidak boleh negatif');
            q("UPDATE $table SET stok=stok+? WHERE id=?", [$d['jumlah'], $d['id']]);
            mutasi($item, (int)$d['id'], (float)$d['jumlah'], $d['keterangan'], $u['id']);
        });
        ok(null, 'Stok disesuaikan');
    }
    if (method() === 'POST') {
        $d = validate(input(), $rules + ['stok' => ['?num', 0]]);
        $d['stok'] ??= 0;
        $d['stok_minimum'] ??= 0;
        $id = tx(function () use ($table, $item, $d, $u) {
            q("INSERT INTO $table (" . implode(',', array_keys($d)) . ') VALUES ('
                . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
            $id = (int)db()->lastInsertId();
            if ($d['stok'] > 0) mutasi($item, $id, (float)$d['stok'], 'Stok awal', $u['id']);
            return $id;
        });
        ok(['id' => $id], 'Data ditambahkan', 201);
    }
    if (method() === 'PUT') {
        $id = id_param();
        $d = validate(input(), $rules);
        $d['stok_minimum'] ??= 0;
        row("SELECT id FROM $table WHERE id=? AND aktif=1", [$id]) ?? fail('Data tidak ditemukan', 404);
        q("UPDATE $table SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?',
            [...array_values($d), $id]);
        ok(['id' => $id], 'Data diperbarui');
    }
    if (method() === 'DELETE') {
        if (!q("UPDATE $table SET aktif=0 WHERE id=? AND aktif=1", [id_param()])->rowCount()) fail('Data tidak ditemukan', 404);
        ok(null, 'Data dinonaktifkan');
    }
    fail('Metode tidak diizinkan', 405);
}
