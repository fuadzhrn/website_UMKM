-- =========================================================
-- Database: hannasa_db
-- Website: Bika Ambon & Cake Hannasa
-- =========================================================

CREATE DATABASE IF NOT EXISTS hannasa_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE hannasa_db;

-- =========================================================
-- Tabel: users
-- =========================================================
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20),
    alamat TEXT,
    role ENUM('user','admin') DEFAULT 'user',
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================================================
-- Tabel: kategori
-- =========================================================
CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================================================
-- Tabel: produk
-- =========================================================
CREATE TABLE produk (
    id_produk INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT,
    nama_produk VARCHAR(150) NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    stok INT DEFAULT 0,
    gambar VARCHAR(255),
    deskripsi TEXT,
    status ENUM('tersedia','habis') DEFAULT 'tersedia',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE SET NULL
);

-- =========================================================
-- Tabel: keranjang
-- =========================================================
CREATE TABLE keranjang (
    id_keranjang INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_produk INT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE CASCADE
);

-- =========================================================
-- Tabel: pesanan
-- =========================================================
CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(50) NOT NULL UNIQUE,
    id_user INT NOT NULL,
    nama_penerima VARCHAR(100),
    no_hp VARCHAR(20),
    alamat_pengiriman TEXT,
    metode_pembayaran VARCHAR(50),
    status_pembayaran ENUM('Belum Bayar','Menunggu Verifikasi','Lunas','Ditolak','COD') NOT NULL DEFAULT 'Belum Bayar',
    bukti_pembayaran VARCHAR(255) NULL,
    catatan_pembayaran TEXT NULL,
    tanggal_bayar DATETIME NULL,
    tanggal_verifikasi DATETIME NULL,
    total_harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    status_pesanan ENUM('Menunggu Konfirmasi','Diproses','Dikirim','Selesai','Dibatalkan') DEFAULT 'Menunggu Konfirmasi',
    tanggal_pesanan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

-- =========================================================
-- Tabel: riwayat_pesanan (tracking perubahan status pesanan)
-- =========================================================
CREATE TABLE riwayat_pesanan (
    id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
);

-- =========================================================
-- Tabel: detail_pesanan
-- =========================================================
CREATE TABLE detail_pesanan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_produk INT,
    nama_produk VARCHAR(150),
    harga DECIMAL(12,2),
    jumlah INT,
    subtotal DECIMAL(12,2),
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE SET NULL
);

-- =========================================================
CREATE TABLE IF NOT EXISTS pesan_kontak (
    id_pesan INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    pesan TEXT NOT NULL,
    diterima TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dibaca DATETIME NULL,
    INDEX (dibaca)
);

CREATE TABLE IF NOT EXISTS ulasan (
    id_user INT NOT NULL,
    id_produk INT NOT NULL,
    bintang TINYINT UNSIGNED NOT NULL,
    komentar VARCHAR(1000) NOT NULL DEFAULT '',
    diperbarui TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user, id_produk),
    INDEX (id_produk, diperbarui),
    CHECK (bintang BETWEEN 1 AND 5),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE CASCADE
);

-- Data dummy: users
-- Password admin: admin123
-- Password user : user123
-- =========================================================
INSERT INTO users (nama, email, password, no_hp, alamat, role, status) VALUES
('Admin Hannasa', 'admin@hannasa.com', '$2y$10$0AFvzzKGskt/cJ2HkTH9UuWcrtMO/BodouR318y9IblZFMLihMaAi', '081234567890', 'Jl. Kue Manis No. 1, Medan', 'admin', 'aktif'),
('Siti Aminah', 'siti@gmail.com', '$2y$10$lJBzOeKsE1h1h3HwnCTwAeNmbFDPcbe9X03X90PGS5gIZvuIhR8aq', '081298765432', 'Jl. Mawar No. 10, Medan', 'user', 'aktif'),
('Budi Santoso', 'budi@gmail.com', '$2y$10$lJBzOeKsE1h1h3HwnCTwAeNmbFDPcbe9X03X90PGS5gIZvuIhR8aq', '081255566677', 'Jl. Melati No. 5, Medan', 'user', 'aktif');

-- =========================================================
-- Data dummy: kategori
-- =========================================================
INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Bika Ambon', 'Kue khas Medan dengan tekstur lembut dan rasa khas pandan/original'),
('Cake', 'Aneka cake lembut dengan berbagai varian rasa'),
('Paket Hampers', 'Paket kue untuk hadiah dan acara spesial');

-- =========================================================
-- Data produk (disamakan dengan produk asli toko; gambar ada di assets/img/produk/)
-- =========================================================
INSERT INTO produk (id_kategori, nama_produk, harga, stok, gambar, deskripsi, status) VALUES
(1, 'Bika Ambon Original', 45000, 9, 'assets/img/produk/1781906054_WhatsAppImage2026-06-18at13.56.51.jpeg', 'lembut,enak, harga pas di dompet', 'tersedia'),
(2, 'Birthday Cake', 50000, 15, 'assets/img/produk/1781906133_WhatsAppImage2026-06-18at14.01.42.jpeg', '', 'tersedia'),
(2, 'Dessert', 35000, 10, 'assets/img/produk/1781906173_WhatsAppImage2026-06-18at14.01.421.jpeg', '', 'tersedia'),
(2, 'Bolu Caramel', 35000, 3, 'assets/img/produk/1781906228_WhatsAppImage2026-06-18at14.01.422.jpeg', '', 'tersedia'),
(2, 'Fudgy Brownies', 60000, 1, 'assets/img/produk/1781906277_WhatsAppImage2026-06-18at14.01.43.jpeg', '', 'tersedia'),
(2, 'Brownis Petak', 50000, 4, 'assets/img/produk/1781906313_WhatsAppImage2026-06-18at14.01.431.jpeg', '', 'tersedia'),
(2, 'Bolu gulung', 30000, 4, 'assets/img/produk/1781906348_WhatsAppImage2026-06-18at14.02.54.jpeg', '', 'tersedia');
