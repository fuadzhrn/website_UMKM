<?php
require_once __DIR__ . '/../config/koneksi.php';
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'user') {
    header('Location: ' . BASE_URL . '/auth/login-user.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
$id_pesanan = filter_input(INPUT_POST, 'id_pesanan', FILTER_VALIDATE_INT);
$id_produk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
$bintang = filter_input(INPUT_POST, 'bintang', FILTER_VALIDATE_INT);
$komentar = is_string($_POST['komentar'] ?? null) ? trim($_POST['komentar']) : '';
$id_user = (int) $_SESSION['id_user'];
if (!is_string($_POST['token'] ?? null) || !isset($_SESSION['token_ulasan']) || !hash_equals($_SESSION['token_ulasan'], $_POST['token'])) {
    http_response_code(403);
    exit('Silakan buka kembali detail pesanan sebelum mengirim ulasan.');
}
if (!$bintang || $bintang < 1 || $bintang > 5 || !preg_match('/^.{0,1000}$/usD', $komentar)) {
    $_SESSION['error_ulasan'] = 'Pilih 1 sampai 5 bintang dan tulis komentar hingga 1.000 karakter.';
} else {
    $koneksi->begin_transaction();
    try {
        $cek = $koneksi->prepare("SELECT d.id_detail FROM pesanan p
            JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan
            WHERE p.id_pesanan = ? AND p.id_user = ? AND p.status_pesanan = 'Selesai' AND d.id_produk = ?
            LIMIT 1 FOR UPDATE");
        $cek->bind_param('iii', $id_pesanan, $id_user, $id_produk);
        $cek->execute();
        if (!$cek->get_result()->fetch_row()) {
            $koneksi->rollback();
            http_response_code(403);
            exit('Ulasan hanya tersedia untuk kue pada pesanan Anda yang sudah selesai.');
        }
        $stmt = $koneksi->prepare('INSERT INTO ulasan (id_user, id_produk, bintang, komentar) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE bintang = ?, komentar = ?');
        $stmt->bind_param('iiisis', $id_user, $id_produk, $bintang, $komentar, $bintang, $komentar);
        $stmt->execute();
        $koneksi->commit();
        $_SESSION['msg_pesanan'] = 'Ulasan Anda sudah tersimpan.';
    } catch (Throwable $error) {
        $koneksi->rollback();
        $_SESSION['error_ulasan'] = 'Ulasan belum tersimpan. Silakan coba lagi.';
    }
}
header('Location: ' . BASE_URL . '/user/detail-pesanan.php?id=' . (int) $id_pesanan . '#ringkasan', true, 303);
