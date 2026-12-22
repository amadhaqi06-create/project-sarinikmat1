CREATE DATABASE IF NOT EXISTS sari_nikmat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sari_nikmat;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
  role ENUM('admin','kasir') NOT NULL DEFAULT 'kasir', aktif TINYINT(1) NOT NULL DEFAULT 0,
  gagal_login INT NOT NULL DEFAULT 0, terkunci_sampai DATETIME NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE produk (
  id INT AUTO_INCREMENT PRIMARY KEY, kategori_id INT NOT NULL, nama VARCHAR(100) NOT NULL UNIQUE,
  harga_jual DECIMAL(15,2) NOT NULL, hpp DECIMAL(15,2) NOT NULL DEFAULT 0,
  stok DECIMAL(12,3) NOT NULL DEFAULT 0, stok_minimum DECIMAL(12,3) NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id),
  CHECK (stok >= 0), CHECK (harga_jual >= 0)
) ENGINE=InnoDB;

CREATE TABLE bahan_baku (
  id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL UNIQUE,
  satuan VARCHAR(10) NOT NULL, harga DECIMAL(15,2) NOT NULL,
  stok DECIMAL(12,3) NOT NULL DEFAULT 0, stok_minimum DECIMAL(12,3) NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1, CHECK (stok >= 0), CHECK (harga >= 0)
) ENGINE=InnoDB;

CREATE TABLE produksi (
  id INT AUTO_INCREMENT PRIMARY KEY, produk_id INT NOT NULL, user_id INT NOT NULL,
  tanggal DATE NOT NULL, jumlah_hasil INT NOT NULL, total_biaya DECIMAL(15,2) NOT NULL DEFAULT 0,
  catatan VARCHAR(255) NULL, status ENUM('selesai','batal') NOT NULL DEFAULT 'selesai',
  FOREIGN KEY (produk_id) REFERENCES produk(id), FOREIGN KEY (user_id) REFERENCES users(id),
  CHECK (jumlah_hasil > 0), INDEX (tanggal)
) ENGINE=InnoDB;

CREATE TABLE detail_produksi (
  id INT AUTO_INCREMENT PRIMARY KEY, produksi_id INT NOT NULL, bahan_id INT NOT NULL,
  jumlah DECIMAL(12,3) NOT NULL, harga DECIMAL(15,2) NOT NULL,
  UNIQUE (produksi_id, bahan_id),
  FOREIGN KEY (produksi_id) REFERENCES produksi(id), FOREIGN KEY (bahan_id) REFERENCES bahan_baku(id)
) ENGINE=InnoDB;

CREATE TABLE penjualan (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, tanggal DATE NOT NULL,
  pelanggan VARCHAR(100) NULL, total DECIMAL(15,2) NOT NULL DEFAULT 0,
  dibayar DECIMAL(15,2) NOT NULL DEFAULT 0, kembalian DECIMAL(15,2) NOT NULL DEFAULT 0,
  status ENUM('selesai','batal') NOT NULL DEFAULT 'selesai',
  FOREIGN KEY (user_id) REFERENCES users(id), INDEX (tanggal)
) ENGINE=InnoDB;

CREATE TABLE detail_penjualan (
  id INT AUTO_INCREMENT PRIMARY KEY, penjualan_id INT NOT NULL, produk_id INT NOT NULL,
  jumlah INT NOT NULL, harga DECIMAL(15,2) NOT NULL, hpp DECIMAL(15,2) NOT NULL,
  subtotal DECIMAL(15,2) NOT NULL, UNIQUE (penjualan_id, produk_id),
  FOREIGN KEY (penjualan_id) REFERENCES penjualan(id), FOREIGN KEY (produk_id) REFERENCES produk(id),
  CHECK (jumlah > 0)
) ENGINE=InnoDB;

CREATE TABLE pemasukan (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, tanggal DATE NOT NULL,
  jenis ENUM('penjualan','lain','modal') NOT NULL, sumber VARCHAR(150) NOT NULL,
  nominal DECIMAL(15,2) NOT NULL, penjualan_id INT NULL UNIQUE,
  FOREIGN KEY (user_id) REFERENCES users(id), FOREIGN KEY (penjualan_id) REFERENCES penjualan(id),
  CHECK (nominal >= 0), INDEX (tanggal)
) ENGINE=InnoDB;

CREATE TABLE pengeluaran (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, tanggal DATE NOT NULL,
  jenis ENUM('bahan_baku','operasional') NOT NULL, keterangan VARCHAR(150) NOT NULL,
  nominal DECIMAL(15,2) NOT NULL, bahan_id INT NULL, jumlah_bahan DECIMAL(12,3) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id), FOREIGN KEY (bahan_id) REFERENCES bahan_baku(id),
  CHECK (nominal >= 0), INDEX (tanggal)
) ENGINE=InnoDB;

CREATE TABLE mutasi_stok (
  id INT AUTO_INCREMENT PRIMARY KEY, item ENUM('produk','bahan') NOT NULL, item_id INT NOT NULL,
  jumlah DECIMAL(12,3) NOT NULL, keterangan VARCHAR(150) NOT NULL, user_id INT NOT NULL,
  waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE request_unik (
  user_id INT NOT NULL, kunci VARCHAR(64) NOT NULL, waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, kunci), FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

INSERT INTO kategori (nama) VALUES ('Kue Kering'), ('Roti'), ('Roti Undangan');
