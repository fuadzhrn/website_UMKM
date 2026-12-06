<?php
/**
 * proses/proses-pembayaran.php
 * Pelanggan mengunggah (atau mengganti) bukti pembayaran untuk pesanannya.
 * Setelah berhasil, status pembayaran menjadi "Menunggu Verifikasi".
 */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pembayaran.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'user') {
    header("Location: " . BASE_URL . "/auth/login-user.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: " . BASE_URL . "/user/pesanan.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$id_pesanan = (int) ($_POST['id_pesanan'] ?? 0);
$halaman_detail = BASE_URL . "/user/detail-pesanan.php?id=" . $id_pesanan;

// Fungsi kecil untuk kembali ke halaman detail dengan pesan error
function gagal($pesan, $tujuan)
{
    $_SESSION['error_pembayaran'] = $pesan;
    header("Location: " . $tujuan);
    exit;
}

// 1. Pastikan pesanan ada dan milik user yang login
$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id_pesanan = ? AND id_user = ?");
mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_user);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pesanan) {
    header("Location: " . BASE_URL . "/user/pesanan.php");
    exit;
}

// 2. Pastikan pesanan masih boleh dikirimi bukti
if (!boleh_upload_bukti($pesanan)) {
    gagal("Bukti pembayaran tidak dapat diunggah untuk pesanan ini.", $halaman_detail);
}

// 3. Validasi file yang diunggah
$file = $_FILES['bukti'] ?? null;
if (!$file || $file['error'] == UPLOAD_ERR_NO_FILE) {
    gagal("Silakan pilih foto bukti pembayaran terlebih dahulu.", $halaman_detail);
}
if ($file['error'] == UPLOAD_ERR_INI_SIZE || $file['error'] == UPLOAD_ERR_FORM_SIZE || $file['size'] > $maks_ukuran_bukti) {
    gagal("Ukuran file terlalu besar. Maksimal 2 MB.", $halaman_detail);
}
if ($file['error'] !== UPLOAD_ERR_OK) {
    gagal("Upload gagal. Silakan coba lagi.", $halaman_detail);
}

// Cek ISI file benar-benar gambar (bukan hanya dari nama/ekstensinya)
$info = @getimagesize($file['tmp_name']);
$tipe_diizinkan = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
if (!$info || !isset($tipe_diizinkan[$info['mime']])) {
    gagal("File harus berupa gambar JPG, PNG, atau WEBP.", $halaman_detail);
}

// 4. Simpan file dengan nama acak agar tidak bisa ditebak orang lain
$folder = __DIR__ . '/../assets/img/bukti/';
if (!is_dir($folder)) {
    mkdir($folder, 0755, true);
}
$nama_file = 'bukti_' . $pesanan['kode_pesanan'] . '_' . bin2hex(random_bytes(8)) . '.' . $tipe_diizinkan[$info['mime']];
if (!move_uploaded_file($file['tmp_name'], $folder . $nama_file)) {
    gagal("Gagal menyimpan file. Silakan coba lagi.", $halaman_detail);
}
$path_bukti = 'assets/img/bukti/' . $nama_file;

// Hapus file bukti lama (jika mengganti bukti)
if ($pesanan['bukti_pembayaran'] && strpos($pesanan['bukti_pembayaran'], 'assets/img/bukti/') === 0) {
    $file_lama = __DIR__ . '/../' . $pesanan['bukti_pembayaran'];
    if (is_file($file_lama)) {
        unlink($file_lama);
    }
}

// 5. Update pesanan
$update = mysqli_prepare($koneksi, "UPDATE pesanan SET bukti_pembayaran = ?, status_pembayaran = 'Menunggu Verifikasi', tanggal_bayar = NOW(), catatan_pembayaran = NULL WHERE id_pesanan = ?");
mysqli_stmt_bind_param($update, "si", $path_bukti, $id_pesanan);
mysqli_stmt_execute($update);

$keterangan = $pesanan['status_pembayaran'] == 'Belum Bayar'
    ? 'Bukti pembayaran diunggah pelanggan'
    : 'Bukti pembayaran baru diunggah pelanggan';
catat_riwayat($koneksi, $id_pesanan, $pesanan['status_pesanan'], $keterangan);

$_SESSION['msg_pesanan'] = "Bukti pembayaran berhasil dikirim. Admin akan segera memverifikasi.";
header("Location: " . $halaman_detail);
exit;
