<?php
/**
 * proses/proses-pesanan.php
 * Memproses update status pesanan. Hanya admin yang boleh mengakses.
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

$id_pesanan = (int) $_POST['id_pesanan'];
$status_pesanan = $_POST['status_pesanan'];

$status_valid = ['Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
if (!in_array($status_pesanan, $status_valid)) {
    header("Location: " . BASE_URL . "/admin/detail-pesanan.php?id=" . $id_pesanan);
    exit;
}

// Ambil status lama pesanan
$cek = mysqli_prepare($koneksi, "SELECT status_pesanan, status_pembayaran FROM pesanan WHERE id_pesanan = ?");
mysqli_stmt_bind_param($cek, "i", $id_pesanan);
mysqli_stmt_execute($cek);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

if (!$pesanan) {
    header("Location: " . BASE_URL . "/admin/pesanan.php");
    exit;
}

$status_lama = $pesanan['status_pesanan'];

// Pesanan yang sudah dibatalkan bersifat final: stoknya sudah dikembalikan,
// jadi tidak boleh diaktifkan lagi (pelanggan perlu membuat pesanan baru).
if ($status_lama == 'Dibatalkan' && $status_pesanan != 'Dibatalkan') {
    $_SESSION['error_pesanan_admin'] = "Pesanan yang sudah dibatalkan tidak dapat diubah statusnya.";
    header("Location: " . BASE_URL . "/admin/detail-pesanan.php?id=" . $id_pesanan);
    exit;
}

// Aturan pembayaran: pesanan Transfer/E-Wallet baru boleh diproses setelah Lunas.
// (COD boleh langsung diproses; membatalkan pesanan selalu boleh.)
if (in_array($status_pesanan, ['Diproses', 'Dikirim', 'Selesai']) && !pembayaran_beres($pesanan['status_pembayaran'])) {
    $_SESSION['error_pesanan_admin'] = "Pesanan belum bisa diproses karena pembayaran belum Lunas (status pembayaran: " . label_pembayaran($pesanan['status_pembayaran']) . ").";
    header("Location: " . BASE_URL . "/admin/detail-pesanan.php?id=" . $id_pesanan);
    exit;
}

// Tidak ada perubahan, tidak perlu disimpan
if ($status_pesanan == $status_lama) {
    header("Location: " . BASE_URL . "/admin/detail-pesanan.php?id=" . $id_pesanan);
    exit;
}

mysqli_begin_transaction($koneksi);

try {
    $stmt = mysqli_prepare($koneksi, "UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
    mysqli_stmt_bind_param($stmt, "si", $status_pesanan, $id_pesanan);
    mysqli_stmt_execute($stmt);

    // Jika pesanan baru saja dibatalkan, kembalikan stok produknya
    // (produk yang sudah dihapus, id_produk = NULL, otomatis dilewati)
    if ($status_pesanan == 'Dibatalkan' && $status_lama != 'Dibatalkan') {
        $kembalikan = mysqli_prepare($koneksi, "UPDATE produk p
                                                JOIN detail_pesanan d ON d.id_produk = p.id_produk
                                                SET p.stok = p.stok + d.jumlah, p.status = 'tersedia'
                                                WHERE d.id_pesanan = ?");
        mysqli_stmt_bind_param($kembalikan, "i", $id_pesanan);
        mysqli_stmt_execute($kembalikan);
    }

    // Catat ke riwayat untuk tracking pesanan
    $keterangan = [
        'Menunggu Konfirmasi' => 'Status dikembalikan ke Menunggu Konfirmasi',
        'Diproses'            => 'Pesanan diproses',
        'Dikirim'             => 'Pesanan dikirim',
        'Selesai'             => 'Pesanan selesai',
        'Dibatalkan'          => 'Pesanan dibatalkan admin, stok dikembalikan',
    ][$status_pesanan];
    catat_riwayat($koneksi, $id_pesanan, $status_pesanan, $keterangan);

    mysqli_commit($koneksi);
    $_SESSION['msg_pesanan_admin'] = "Status pesanan berhasil diperbarui menjadi \"$status_pesanan\".";
} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error_pesanan_admin'] = "Gagal memperbarui status pesanan.";
}

header("Location: " . BASE_URL . "/admin/detail-pesanan.php?id=" . $id_pesanan);
exit;
