const $ = s => document.querySelector(s);
const wa = text => `https://wa.me/${TOKO.wa}?text=${encodeURIComponent(text)}`;
const harga = p => p.harga ? 'Rp ' + p.harga.toLocaleString('id-ID') : 'Harga: tanyakan via WhatsApp';
const current = location.pathname.split('/').pop() || 'index.html';
const links = [['index.html','Beranda'],['tentang.html','Tentang Kami'],['katalog.html','Katalog'],['galeri.html','Galeri'],['kontak.html','Kontak']];
const nav = links.map(([u,t]) => `<li class="nav-item"><a class="nav-link ${u===current || (current==='produk.html'&&u==='katalog.html')?'active':''}" href="${u}">${t}</a></li>`).join('');

document.body.insertAdjacentHTML('afterbegin', `<nav class="navbar navbar-expand-lg sticky-top"><div class="container">
  <a class="navbar-brand" href="index.html"><img src="assets/img/logo.png" alt=""><span>Sari Nikmat<small>Cookies &amp; Bread</small></span></a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nav"><ul class="navbar-nav ms-auto me-lg-3">${nav}</ul><a class="btn btn-red" data-wa="Halo Sari Nikmat, saya ingin memesan.">Pesan sekarang</a></div></div></nav>`);
const pin = '<svg class="pin" viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M8 0a6 6 0 0 0-6 6c0 4.4 6 10 6 10s6-5.6 6-10a6 6 0 0 0-6-6Zm0 8.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5Z"/></svg>';
const tombolPeta = kelas => `<a class="btn ${kelas}" href="${LOKASI.tautan}" target="_blank" rel="noopener">${pin} Lihat Lokasi di Google Maps</a>`;
// Bagian lokasi diisikan ke setiap elemen ber-atribut data-lokasi.
document.querySelectorAll('[data-lokasi]').forEach(el => el.innerHTML = `<div class="lokasi">
  <div class="lokasi-info"><h2>Lokasi toko</h2><p class="fw-bold mb-1">${LOKASI.nama}</p><p>${TOKO.alamat}</p>${tombolPeta('btn-red')}
  <p class="small mt-3 mb-0">Jika peta tidak tampil, buka lewat tombol di atas.</p></div>
  <iframe class="lokasi-peta" src="${LOKASI.peta}" title="Peta lokasi ${LOKASI.nama}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>`);

document.body.insertAdjacentHTML('beforeend', `<footer class="py-4 text-center"><b>Sari Nikmat Cookies &amp; Bread</b><br>Produksi kue kering. Terima pesanan roti undangan.<br>WhatsApp <a data-wa="Halo Sari Nikmat.">085888249832</a><address class="my-3">${pin} <b>${LOKASI.nama}</b><br>${TOKO.alamat}</address>${tombolPeta('btn-gold')}<div class="mt-2"><a href="admin.html">Masuk Admin</a></div><small>Foto adalah contoh, bukan produk asli toko. Daftar produk masih contoh.<br>Kredit foto (dapat terpotong sesuai bingkai): ${PRODUK.filter(p=>p.kredit).map(p=>p.nama+' ('+p.kredit+')').join(', ')}</small></footer>`);

const card = p => `<article class="product">
  <a class="photo mb-3" href="produk.html?id=${p.id}"><img class="arch" src="${p.img}" alt="${p.nama}" loading="lazy"></a>
  <span class="ribbon">${p.kategori}</span><h3 class="mt-2">${p.nama}</h3><p class="mb-1">${p.deskripsi}</p><p class="small fw-bold">${harga(p)}</p>${p.kredit?'':'<p class="small text-muted">Ilustrasi, foto menyusul</p>'}
  <div class="actions"><a class="btn btn-outline-secondary" href="produk.html?id=${p.id}">Detail</a><a class="btn btn-red" data-wa="Halo Sari Nikmat, saya ingin memesan ${p.nama}.">Pesan</a></div></article>`;
function filters(items, draw) {
  const cats = ['Semua', ...new Set(items.map(i => i.kategori))];
  $('#filters').innerHTML = cats.map((c,n) => `<button class="btn ${n?'btn-outline-secondary':'btn-red'}" data-c="${c}">${c}</button>`).join('');
  $('#filters').onclick = e => {
    const b = e.target.closest('button'); if (!b) return;
    $('#filters').querySelectorAll('button').forEach(x => x.className = 'btn ' + (x===b?'btn-red':'btn-outline-secondary'));
    draw(b.dataset.c);
  };
  draw('Semua');
}
// Tautan WhatsApp untuk semua elemen ber-atribut data-wa (termasuk yang dibuat belakangan).
function linkWA() { document.querySelectorAll('a[data-wa]').forEach(a => { a.href = wa(a.dataset.wa); a.target = '_blank'; a.rel = 'noopener'; }); }

if ($('#featured')) $('#featured').innerHTML = PRODUK.filter(p => p.unggulan).map(card).join('');
if ($('#catalog')) {
  let cat = 'Semua';
  const draw = () => {
    const q = $('#search').value.toLowerCase();
    $('#catalog').innerHTML = PRODUK.filter(p => (cat==='Semua'||p.kategori===cat) && (p.nama+' '+p.deskripsi).toLowerCase().includes(q)).map(card).join('') || '<p class="text-center">Produk tidak ditemukan. Coba kata lain.</p>';
    linkWA();
  };
  $('#search').oninput = draw;
  filters(PRODUK, c => { cat = c; draw(); });
}
if ($('#detail')) {
  const p = PRODUK.find(x => x.id === new URLSearchParams(location.search).get('id'));
  if (p) document.title = `${p.nama} | Sari Nikmat`;
  $('#detail').innerHTML = p ? `<a href="katalog.html">Kembali ke katalog</a><div class="row g-5 mt-0 align-items-center"><div class="col-md-5"><img class="arch" src="${p.img}" alt="${p.nama}"></div>
    <div class="col-md-7"><span class="ribbon">${p.kategori}</span><h1 class="mt-2">${p.nama}</h1><p>${p.deskripsi}</p><p class="fs-4 fw-bold">${harga(p)}</p><p class="small">${p.kredit || 'Ilustrasi, foto menyusul'}</p>
    <div class="box"><h2 class="h4">Cara memesan</h2><p>Kirim jumlah dan tanggal yang dibutuhkan lewat WhatsApp. Ketersediaan dan harga akan dikonfirmasi oleh toko.</p><a class="btn btn-red btn-lg" data-wa="Halo Sari Nikmat, saya ingin memesan ${p.nama}.">Pesan ${p.nama}</a></div></div></div>`
    : '<h1>Produk tidak ditemukan</h1><a href="katalog.html">Buka katalog</a>';
}
if ($('#gallery')) {
  filters(GALERI, c => $('#gallery').innerHTML = GALERI.filter(g => c==='Semua'||g.kategori===c).map(g => `<button type="button" class="tile" data-src="${g.img}" data-title="${g.judul}"><img src="${g.img}" alt="${g.judul}" loading="lazy"></button>`).join(''));
  $('#gallery').onclick = e => {
    const t = e.target.closest('.tile'); if (!t) return;
    $('#viewer img').src = t.dataset.src;
    $('#viewer img').alt = $('#viewer b').textContent = t.dataset.title;
    new bootstrap.Modal($('#viewer')).show();
  };
}
if ($('#order')) {
  const f = $('#order');
  $('#address').textContent = TOKO.alamat || 'Segera diinformasikan';
  $('#hours').textContent = TOKO.jam || 'Segera diinformasikan';
  f.produk.innerHTML = PRODUK.map(p => `<option>${p.nama}</option>`).join('');
  f.tanggal.min = new Date().toLocaleDateString('sv-SE');
  f.onsubmit = e => {
    e.preventDefault();
    const d = Object.fromEntries(new FormData(f));
    location.href = wa(`Halo Sari Nikmat, saya ${d.nama} ingin memesan.\nProduk: ${d.produk}\nJumlah: ${d.jumlah}\nTanggal: ${d.tanggal}\nCatatan: ${d.catatan||'-'}`);
  };
}
linkWA();
// Bila foto dari internet gagal dimuat, tampilkan ilustrasi lokal.
document.addEventListener('error', e => {
  const p = PRODUK.find(x => x.img === e.target.getAttribute?.('src'));
  if (p && p.img !== p.cadangan) e.target.src = p.cadangan;
}, true);
// Tombol Escape menutup menu di layar kecil.
document.addEventListener('keydown', e => {
  if (e.key === 'Escape' && $('#nav.show')) bootstrap.Collapse.getOrCreateInstance($('#nav')).hide();
});
