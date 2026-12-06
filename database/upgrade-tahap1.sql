-- =========================================================
-- UPGRADE TAHAP 1: Pembayaran & Tracking Pesanan
-- Jalankan SEKALI pada database hannasa_db yang sudah ada
-- (phpMyAdmin > pilih hannasa_db > tab SQL > tempel > Go).
-- Instalasi baru cukup import hannasa.sql (sudah termasuk perubahan ini).
-- =========================================================
USE hannasa_db;

-- 1. Kolom pembayaran pada tabel pesanan
ALTER TABLE pesanan
    ADD COLUMN status_pembayaran ENUM('Belum Bayar','Menunggu Verifikasi','Lunas','Ditolak','COD') NOT NULL DEFAULT 'Belum Bayar' AFTER metode_pembayaran,
    ADD COLUMN bukti_pembayaran VARCHAR(255) NULL AFTER status_pembayaran,
    ADD COLUMN catatan_pembayaran TEXT NULL AFTER bukti_pembayaran,
    ADD COLUMN tanggal_bayar DATETIME NULL AFTER catatan_pembayaran,
    ADD COLUMN tanggal_verifikasi DATETIME NULL AFTER tanggal_bayar;

-- 2. Kode pesanan wajib unik
ALTER TABLE pesanan ADD UNIQUE (kode_pesanan);

-- 3. Tabel riwayat untuk tracking pesanan
CREATE TABLE riwayat_pesanan (
    id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    status VARCHAR(50) NOT NULL,
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
);

-- 4. Sesuaikan data pesanan lama
--    COD tidak perlu bukti; pesanan non-COD yang sudah diproses dianggap sudah lunas.
UPDATE pesanan SET status_pembayaran = 'COD' WHERE metode_pembayaran = 'COD (Bayar di Tempat)';
UPDATE pesanan SET status_pembayaran = 'Lunas'
    WHERE metode_pembayaran <> 'COD (Bayar di Tempat)'
      AND status_pesanan IN ('Diproses', 'Dikirim', 'Selesai');

-- 5. Isi riwayat awal untuk pesanan lama
INSERT INTO riwayat_pesanan (id_pesanan, status, keterangan, created_at)
    SELECT id_pesanan, 'Menunggu Konfirmasi', 'Pesanan dibuat', tanggal_pesanan FROM pesanan;
INSERT INTO riwayat_pesanan (id_pesanan, status, keterangan)
    SELECT id_pesanan, status_pesanan, CONCAT('Status saat upgrade: ', status_pesanan)
    FROM pesanan WHERE status_pesanan <> 'Menunggu Konfirmasi';
