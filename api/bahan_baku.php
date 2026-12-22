<?php
require __DIR__ . '/../core/bootstrap.php';
require __DIR__ . '/../core/master.php';
master('bahan_baku', 'bahan',
    ['nama' => ['str', 100], 'satuan' => ['in', ['kg','gram','liter','ml','pcs','butir','pak']],
     'harga' => ['num', 0], 'stok_minimum' => ['?num', 0]],
    'SELECT t.* FROM bahan_baku t WHERE t.aktif=1');
