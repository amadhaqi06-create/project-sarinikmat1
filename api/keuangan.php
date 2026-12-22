<?php
require __DIR__ . '/../core/bootstrap.php';
require __DIR__ . '/../core/keuangan.php';
auth();
if (method() !== 'GET') fail('Metode tidak diizinkan', 405);
$d = validate($_GET, ['dari' => ['?date'], 'sampai' => ['?date']]);
ok(ringkasan($d['dari'] ?? '2000-01-01', $d['sampai'] ?? date('Y-m-d')));
