-- Pengalaman pelanggan. Aman dijalankan kembali pada database Hannasa.
USE hannasa_db;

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
