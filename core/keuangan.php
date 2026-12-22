<?php
/* Satu sumber rumus untuk keuangan, laporan, dan dashboard */
function ringkasan(string $dari, string $sampai): array {
    $p = [$dari, $sampai];
    $sum = fn(string $sql, array $a = []) => round((float)q($sql, $a)->fetchColumn(), 2);
    $masuk  = $sum('SELECT COALESCE(SUM(nominal),0) FROM pemasukan WHERE tanggal BETWEEN ? AND ?', $p);
    $modal  = $sum("SELECT COALESCE(SUM(nominal),0) FROM pemasukan WHERE jenis='modal' AND tanggal BETWEEN ? AND ?", $p);
    $keluar = $sum('SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE tanggal BETWEEN ? AND ?', $p);
    $ops    = $sum("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE jenis='operasional' AND tanggal BETWEEN ? AND ?", $p);
    $hpp    = $sum("SELECT COALESCE(SUM(d.jumlah*d.hpp),0) FROM detail_penjualan d JOIN penjualan j ON j.id=d.penjualan_id
                    WHERE j.status='selesai' AND j.tanggal BETWEEN ? AND ?", $p);
    $saldo  = $sum('SELECT (SELECT COALESCE(SUM(nominal),0) FROM pemasukan WHERE tanggal<=?)
                    - (SELECT COALESCE(SUM(nominal),0) FROM pengeluaran WHERE tanggal<=?)', [$sampai, $sampai]);
    return ['saldo' => $saldo, 'total_pemasukan' => $masuk, 'total_pengeluaran' => $keluar,
        'arus_kas' => round($masuk - $keluar, 2), 'hpp' => $hpp, 'biaya_operasional' => $ops,
        'keuntungan' => round($masuk - $modal - $hpp - $ops, 2)];
}
function harian(string $dari, string $sampai): array {
    $data = [];
    for ($t = new DateTime($dari); $t->format('Y-m-d') <= $sampai; $t->modify('+1 day'))
        $data[$t->format('Y-m-d')] = ['pemasukan' => 0.0, 'pengeluaran' => 0.0];
    foreach (['pemasukan', 'pengeluaran'] as $tb)
        foreach (rows("SELECT tanggal, SUM(nominal) n FROM $tb WHERE tanggal BETWEEN ? AND ? GROUP BY tanggal", [$dari, $sampai]) as $r)
            $data[$r['tanggal']][$tb] = (float)$r['n'];
    return $data;
}
function terlaris(string $dari, string $sampai): array {
    return rows("SELECT p.nama, SUM(d.jumlah) jumlah, SUM(d.subtotal) total FROM detail_penjualan d
        JOIN penjualan j ON j.id=d.penjualan_id JOIN produk p ON p.id=d.produk_id
        WHERE j.status='selesai' AND j.tanggal BETWEEN ? AND ? GROUP BY p.id, p.nama ORDER BY jumlah DESC LIMIT 5", [$dari, $sampai]);
}
