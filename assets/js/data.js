// Ubah data toko di sini. Kosongkan harga (null) bila belum tersedia.
const TOKO = { wa:'6285888249832', alamat:'Sumpiuh, Kabupaten Banyumas, Jawa Tengah', jam:'' };
const LOKASI = {
  nama: 'Sari Nikmat Sumpiuh – Produsen Camilan Banyumas',
  // Tautan resmi dari pemilik toko.
  tautan: 'https://www.google.com/maps/place/Sari+Nikmat+Sumpiuh+-+Produsen+Camilan+Banyumas/@-7.6151779,109.3387099,13.28z/data=!4m6!3m5!1s0x2e6545006b4bf39d:0x26a3175292497ffe!8m2!3d-7.6117332!4d109.3579933!16s%2Fg%2F11yv15hb6p?entry=ttu',
  // Peta sematan tanpa API key, memakai koordinat dari tautan di atas.
  peta: 'https://maps.google.com/maps?q=-7.6117332,109.3579933&z=16&hl=id&output=embed'
};
// DATA CONTOH: ganti dengan produk asli. Untuk foto asli, ubah nilai img,
// misalnya 'assets/img/nastar.jpg'.
const PRODUK = [
  ['nastar','Nastar','Kue Kering','Kue kering lembut berisi selai nanas.',true],
  ['kastengel','Kastengel','Kue Kering','Kue keju batang yang gurih dan renyah.',true],
  ['putri-salju','Putri Salju','Kue Kering','Kue berbentuk bulan sabit berbalut gula halus.',false],
  ['lidah-kucing','Lidah Kucing','Kue Kering','Tipis, ringan, dan renyah.',false],
  ['roti-cokelat','Roti Manis Cokelat','Roti','Roti empuk dengan cokelat.',false],
  ['roti-sobek','Roti Sobek','Roti','Roti lembut untuk dinikmati bersama.',false],
  ['roti-undangan','Roti Undangan','Roti','Paket roti untuk hajatan dan acara keluarga.',true],
  ['hampers','Paket Hampers','Lainnya','Kemasan hadiah berisi pilihan kue.',false]
].map(([id,nama,kategori,deskripsi,unggulan]) => ({id,nama,kategori,deskripsi,unggulan,harga:null,img:`assets/img/${id}.svg`}));
// Foto contoh dari Wikimedia Commons (bukan foto produk toko). [nama file, pembuat, lisensi]
// Ganti dengan foto sendiri: ubah p.img dan hapus baris produk tersebut di sini.
const FOTO = {
  'nastar':['Kue_Nastar.jpg','Taman Renyah','CC BY-SA 3.0'],
  'kastengel':['Kastengel.JPG','Sakurai Midori','CC BY 3.0'],
  'putri-salju':['Putri_salju.JPG','Sakurai Midori','CC BY 3.0'],
  'lidah-kucing':['Kue_Lidah_Kucing_1.jpg','Gunkarta','lihat halaman sumber'],
  'roti-cokelat':['Roti_Rasa_Coklat_dan_Vanila_204525.jpg','lihat halaman sumber','lihat halaman sumber']
};
const COMMONS = 'https://commons.wikimedia.org/wiki/';
PRODUK.forEach(p => {
  p.cadangan = p.img; // ilustrasi dipakai bila foto gagal dimuat
  const f = FOTO[p.id];
  if (f) { p.img = `${COMMONS}Special:FilePath/${f[0]}?width=800`; p.kredit = `<a href="${COMMONS}File:${f[0]}" target="_blank" rel="noopener">Foto: ${f[1]}, ${f[2]}</a>`; }
});
// Tambahkan foto toko dengan kategori 'Toko' bila sudah ada.
const GALERI = PRODUK.slice(0,7).map(p => ({img:p.img, judul:p.nama, kategori:'Produk'})).concat(
  {img:'assets/img/adonan.svg',judul:'Mengolah adonan',kategori:'Proses'},
  {img:'assets/img/oven.svg',judul:'Memanggang',kategori:'Proses'},
  {img:'assets/img/hampers.svg',judul:'Kemasan hampers',kategori:'Kemasan'},
  {img:'assets/img/roti-undangan.svg',judul:'Kotak roti undangan',kategori:'Kemasan'});
