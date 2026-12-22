<?php
require __DIR__ . '/../core/bootstrap.php';
require __DIR__ . '/../core/keuangan.php';
auth();
if (method() !== 'GET') fail('Metode tidak diizinkan', 405);
$d = validate($_GET, ['periode' => ['in', ['harian', 'mingguan', 'bulanan']], 'tanggal' => ['?date']]);
$t = new DateTimeImmutable($d['tanggal'] ?? 'today');
[$a, $b] = match ($d['periode']) {
    'harian'   => [$t, $t],
    'mingguan' => [$t->modify('monday this week'), $t->modify('sunday this week')],
    'bulanan'  => [$t->modify('first day of this month'), $t->modify('last day of this month')],
};
[$a, $b] = [$a->format('Y-m-d'), $b->format('Y-m-d')];
ok(['periode' => ['jenis' => $d['periode'], 'dari' => $a, 'sampai' => $b],
    'ringkasan' => ringkasan($a, $b),
    'per_hari' => harian($a, $b),
    'transaksi' => rows("SELECT tanggal,'pemasukan' tipe,jenis,sumber keterangan,nominal FROM pemasukan WHERE tanggal BETWEEN ? AND ?
        UNION ALL SELECT tanggal,'pengeluaran',jenis,keterangan,nominal FROM pengeluaran WHERE tanggal BETWEEN ? AND ?
        ORDER BY tanggal", [$a, $b, $a, $b]),
    'produk_terlaris' => terlaris($a, $b)]);
