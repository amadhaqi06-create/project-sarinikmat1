<?php
require __DIR__ . '/../core/bootstrap.php';
require __DIR__ . '/../core/keuangan.php';
auth();
if (method() !== 'GET') fail('Metode tidak diizinkan', 405);
$hari = date('Y-m-d');
$awal = date('Y-m-01');
$h = harian(date('Y-m-d', strtotime('-6 days')), $hari);
ok([
    'hari_ini' => ringkasan($hari, $hari),
    'bulan_ini' => ringkasan($awal, $hari),
    'grafik' => ['labels' => array_keys($h), 'pemasukan' => array_column($h, 'pemasukan'),
                 'pengeluaran' => array_column($h, 'pengeluaran')],
    'produk_terlaris' => terlaris($awal, $hari),
    'stok_menipis' => [
        'produk' => rows('SELECT id,nama,stok,stok_minimum FROM produk WHERE aktif=1 AND stok<=stok_minimum'),
        'bahan_baku' => rows('SELECT id,nama,satuan,stok,stok_minimum FROM bahan_baku WHERE aktif=1 AND stok<=stok_minimum'),
    ],
]);
