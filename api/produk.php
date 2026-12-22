<?php
require __DIR__ . '/../core/bootstrap.php';
require __DIR__ . '/../core/master.php';
master('produk', 'produk',
    ['kategori_id' => ['int', 1], 'nama' => ['str', 100], 'harga_jual' => ['num', 0], 'stok_minimum' => ['?num', 0]],
    'SELECT t.*, k.nama AS kategori FROM produk t JOIN kategori k ON k.id=t.kategori_id WHERE t.aktif=1');
