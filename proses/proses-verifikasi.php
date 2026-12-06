<?php
/**
 * proses/proses-verifikasi.php
 * Admin menerima atau menolak bukti pembayaran pelanggan.
 *  - Terima : status pembayaran -> Lunas, pesanan otomatis -> Diproses
 *  - Tolak  : status pembayaran -> Ditolak (wajib alasan), pelanggan bisa unggah ulang
 */
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: " . BASE_URL . "/auth/login-admin.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: " . BASE_URL . "/admin/pesanan.php");
    exit;
}

$id_pesanan = (int) ($_POST['id_pesanan'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$alasan = trim($_POST['alasan'] ?? '');
$halaman_detail = BASE_URL . "/admin/detail-pesanan.php?id=" . $id_pesanan;

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id_pesanan = ?");
mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pesanan) {
    header("Location: " . BASE_URL . "/admin/pesanan.php");
    exit;
}

// Hanya pembayaran yang sedang menunggu verifikasi yang bisa diproses
if ($pesanan['status_pembayaran'] != 'Menunggu Verifikasi' || $pesanan['status_pesanan'] == 'Dibatalkan') {
    $_SESSION['error_pesanan_admin'] = "Pembayaran ini tidak sedang menunggu verifikasi.";
    header("Location: " . $halaman_detail);
    exit;
}

if ($aksi == 'terima') {
    mysqli_begin_transaction($koneksi);
    try {
        $update = mysqli_prepare($koneksi, "UPDATE pesanan SET status_pembayaran = 'Lunas', tanggal_verifikasi = NOW(), catatan_pembayaran = NULL WHERE id_pesanan = ?");
        mysqli_stmt_bind_param($update, "i", $id_pesanan);
        mysqli_stmt_execute($update);
        catat_riwayat($koneksi, $id_pesanan, $pesanan['status_pesanan'], 'Pembayaran diverifikasi admin (Lunas)');

        // Pesanan yang masih menunggu otomatis masuk tahap Diproses
        if ($pesanan['status_pesanan'] == 'Menunggu Konfirmasi') {
            mysqli_query($koneksi, "UPDATE pesanan SET status_pesanan = 'Diproses' WHERE id_pesanan = " . $id_pesanan);
            catat_riwayat($koneksi, $id_pesanan, 'Diproses', 'Pesanan diproses');
        }

        mysqli_commit($koneksi);
        $_SESSION['msg_pesanan_admin'] = "Pembayaran " . $pesanan['kode_pesanan'] . " diterima. Pesanan otomatis menjadi Diproses.";
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error_pesanan_admin'] = "Gagal memverifikasi pembayaran.";
    }

} elseif ($aksi == 'tolak') {
    if ($alasan == '') {
        $_SESSION['error_pesanan_admin'] = "Alasan penolakan wajib diisi agar pelanggan tahu apa yang harus diperbaiki.";
        header("Location: " . $halaman_detail);
        exit;
    }

    $update = mysqli_prepare($koneksi, "UPDATE pesanan SET status_pembayaran = 'Ditolak', catatan_pembayaran = ? WHERE id_pesanan = ?");
    mysqli_stmt_bind_param($update, "si", $alasan, $id_pesanan);
    mysqli_stmt_execute($update);
    catat_riwayat($koneksi, $id_pesanan, $pesanan['status_pesanan'], 'Bukti pembayaran ditolak: ' . mb_strimwidth($alasan, 0, 200, '...'));

    $_SESSION['msg_pesanan_admin'] = "Pembayaran " . $pesanan['kode_pesanan'] . " ditolak. Pelanggan diminta mengunggah ulang bukti.";
}

header("Location: " . $halaman_detail);
exit;
