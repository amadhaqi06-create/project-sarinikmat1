<?php
require __DIR__ . '/../core/bootstrap.php';
auth(method() === 'GET' ? ['admin', 'kasir'] : ['admin']);
$rules = ['nama' => ['str', 80]];
switch (method()) {
    case 'GET': ok(rows('SELECT * FROM kategori ORDER BY nama'));
    case 'POST':
        q('INSERT INTO kategori (nama) VALUES (?)', [validate(input(), $rules)['nama']]);
        ok(['id' => (int)db()->lastInsertId()], 'Kategori ditambahkan', 201);
    case 'PUT':
        $id = id_param();
        row('SELECT id FROM kategori WHERE id=?', [$id]) ?? fail('Data tidak ditemukan', 404);
        q('UPDATE kategori SET nama=? WHERE id=?', [validate(input(), $rules)['nama'], $id]);
        ok(null, 'Kategori diperbarui');
    case 'DELETE':
        if (!q('DELETE FROM kategori WHERE id=?', [id_param()])->rowCount()) fail('Data tidak ditemukan', 404);
        ok(null, 'Kategori dihapus');
    default: fail('Metode tidak diizinkan', 405);
}
