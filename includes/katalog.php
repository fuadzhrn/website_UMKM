<?php
$kata = is_string($_GET['cari'] ?? null) ? trim($_GET['cari']) : '';
$id_kategori = max(0, (int) filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT));
$urutan = is_string($_GET['urut'] ?? null) ? $_GET['urut'] : '';
$opsi_urut = ['' => 'Urutan awal', 'murah' => 'Harga terendah', 'mahal' => 'Harga tertinggi', 'nama' => 'Nama A–Z'];
$kolom_urut = ['' => 'p.id_produk', 'murah' => 'p.harga ASC', 'mahal' => 'p.harga DESC', 'nama' => 'p.nama_produk ASC'];
if (!isset($kolom_urut[$urutan])) {
    $urutan = '';
}
$sql = "SELECT p.*, k.nama_kategori FROM produk p
    LEFT JOIN kategori k ON k.id_kategori = p.id_kategori
    WHERE (? = 0 OR p.id_kategori = ?) AND LOCATE(?, p.nama_produk) > 0
    ORDER BY " . $kolom_urut[$urutan] . ", p.id_produk";
$stmt_katalog = $koneksi->prepare($sql);
$stmt_katalog->bind_param('iis', $id_kategori, $id_kategori, $kata);
$stmt_katalog->execute();
$result = $stmt_katalog->get_result();
$daftar_kategori = $koneksi->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");
