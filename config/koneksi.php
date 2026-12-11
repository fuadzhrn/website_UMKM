<?php
/**
 * File koneksi database
 * Menggunakan mysqli - cocok untuk pemula
 */

// Alamat dasar website (folder project di htdocs/www).
// Karena diakses lewat http://localhost/nayla/, semua link internal
// memakai BASE_URL agar tidak rusak.
if (!defined('BASE_URL')) {
    define('BASE_URL', '/nayla');
}

// Zona waktu toko (WIB). Disamakan antara PHP dan MySQL agar tanggal
// pada kode pesanan dan kolom tanggal_pesanan selalu konsisten.
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi database
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hannasa_db";

// Membuat koneksi ke database
$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Cek apakah koneksi berhasil
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set karakter encoding menjadi UTF-8
mysqli_set_charset($koneksi, "utf8mb4");

// Samakan zona waktu sesi MySQL dengan PHP (WIB = UTC+7)
mysqli_query($koneksi, "SET time_zone = '+07:00'");

// Mulai session jika belum dimulai (dipakai untuk login user/admin)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi bantu (format rupiah, badge status, riwayat pesanan, dll)
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../includes/csrf.php';
?>
