<?php
/**
 * includes/fungsi.php
 * Kumpulan fungsi bantu yang dipakai di banyak halaman.
 * File ini otomatis dimuat oleh config/koneksi.php.
 */

// Nilai metode pembayaran COD (harus sama dengan pilihan di form checkout)
if (!defined('METODE_COD')) {
    define('METODE_COD', 'COD (Bayar di Tempat)');
}

/**
 * Format angka menjadi rupiah, contoh: 45000 -> "Rp 45.000"
 */
function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Daftar metode pembayaran yang diterima toko.
 */
function daftar_metode_pembayaran()
{
    return ['Transfer Bank', 'E-Wallet', METODE_COD];
}

/**
 * Status pembayaran awal untuk pesanan baru.
 * COD tidak perlu upload bukti, sedangkan Transfer/E-Wallet harus bayar dulu.
 */
function status_pembayaran_awal($metode)
{
    return $metode === METODE_COD ? 'COD' : 'Belum Bayar';
}

/**
 * Pesanan boleh diproses (Diproses/Dikirim/Selesai) jika sudah Lunas atau COD.
 */
function pembayaran_beres($status_pembayaran)
{
    return in_array($status_pembayaran, ['Lunas', 'COD']);
}

/**
 * Pelanggan boleh upload / mengganti bukti pembayaran?
 */
function boleh_upload_bukti($pesanan)
{
    return $pesanan['status_pesanan'] != 'Dibatalkan'
        && in_array($pesanan['status_pembayaran'], ['Belum Bayar', 'Ditolak', 'Menunggu Verifikasi']);
}

/**
 * Kelas CSS badge untuk status pesanan, contoh "Menunggu Konfirmasi" -> "badge-status-menunggukonfirmasi"
 */
function kelas_badge_status($status)
{
    return 'badge-status-' . strtolower(str_replace(' ', '', $status));
}

/**
 * Kelas CSS badge untuk status pembayaran.
 */
function kelas_badge_pembayaran($status)
{
    $peta = [
        'Belum Bayar'         => 'badge-bayar-belum',
        'Menunggu Verifikasi' => 'badge-bayar-menunggu',
        'Lunas'               => 'badge-bayar-lunas',
        'Ditolak'             => 'badge-bayar-ditolak',
        'COD'                 => 'badge-bayar-cod',
    ];
    return $peta[$status] ?? 'bg-secondary';
}

/**
 * Teks yang ditampilkan untuk status pembayaran.
 */
function label_pembayaran($status)
{
    $peta = [
        'COD'     => 'Bayar di Tempat (COD)',
        'Ditolak' => 'Pembayaran Ditolak',
    ];
    return $peta[$status] ?? $status;
}

/**
 * Format tanggal Indonesia singkat, contoh: "05 Des 2026, 10:12"
 */
function tanggal_indo($tanggal, $dengan_jam = true)
{
    if (!$tanggal) {
        return '-';
    }
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $waktu = strtotime($tanggal);
    $hasil = date('d', $waktu) . ' ' . $bulan[(int) date('n', $waktu) - 1] . ' ' . date('Y', $waktu);
    if ($dengan_jam) {
        $hasil .= ', ' . date('H:i', $waktu);
    }
    return $hasil;
}

/**
 * Mencatat riwayat perubahan pesanan (dipakai untuk tracking pesanan).
 */
function catat_riwayat($koneksi, $id_pesanan, $status, $keterangan)
{
    $stmt = mysqli_prepare($koneksi, "INSERT INTO riwayat_pesanan (id_pesanan, status, keterangan) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iss", $id_pesanan, $status, $keterangan);
    mysqli_stmt_execute($stmt);
}

/**
 * Menyusun 5 langkah tracking pesanan:
 * Pesanan Dibuat -> Pembayaran -> Diproses -> Dikirim -> Selesai
 *
 * Setiap langkah berisi: label, keterangan (waktu / info), dan
 * keadaan: 'selesai', 'aktif' (sedang berlangsung), atau 'menunggu'.
 */
function langkah_tracking($pesanan, $waktu_status)
{
    $status = $pesanan['status_pesanan'];
    $bayar = $pesanan['status_pembayaran'];
    $is_cod = $bayar == 'COD';

    // Hitung berapa langkah yang sudah selesai
    if ($status == 'Selesai') {
        $jumlah_selesai = 5;
    } elseif ($status == 'Dikirim') {
        $jumlah_selesai = 3;
    } elseif ($status == 'Diproses') {
        $jumlah_selesai = 2;
    } else {
        $jumlah_selesai = pembayaran_beres($bayar) ? 2 : 1;
    }
    $langkah_aktif = $status == 'Selesai' ? -1 : $jumlah_selesai;

    // Keterangan untuk langkah yang sedang aktif
    $ket_aktif = [
        1 => [
            'Belum Bayar'         => 'Menunggu pembayaran',
            'Ditolak'             => 'Bukti ditolak, unggah ulang',
            'Menunggu Verifikasi' => 'Sedang diverifikasi admin',
        ][$bayar] ?? 'Menunggu pembayaran',
        2 => $status == 'Diproses' ? 'Pesanan sedang disiapkan' : 'Menunggu konfirmasi admin',
        3 => 'Dalam perjalanan',
        4 => 'Menunggu diterima',
    ];

    // Waktu tiap langkah yang sudah selesai
    $waktu = [
        0 => $pesanan['tanggal_pesanan'],
        1 => $is_cod ? null : $pesanan['tanggal_verifikasi'],
        2 => $waktu_status['Diproses'] ?? null,
        3 => $waktu_status['Dikirim'] ?? null,
        4 => $waktu_status['Selesai'] ?? null,
    ];

    $label = ['Pesanan Dibuat', $is_cod ? 'Bayar di Tempat' : 'Pembayaran', 'Diproses', 'Dikirim', 'Selesai'];

    $hasil = [];
    foreach ($label as $i => $nama) {
        if ($i < $jumlah_selesai) {
            $keadaan = 'selesai';
            if ($i == 1 && $is_cod) {
                $keterangan = 'Bayar saat pesanan diterima';
            } else {
                $keterangan = $waktu[$i] ? tanggal_indo($waktu[$i]) : 'Selesai';
            }
        } elseif ($i == $langkah_aktif) {
            $keadaan = 'aktif';
            $keterangan = $ket_aktif[$i] ?? '';
        } else {
            $keadaan = 'menunggu';
            $keterangan = '—';
        }
        $hasil[] = ['nomor' => $i + 1, 'label' => $nama, 'keadaan' => $keadaan, 'keterangan' => $keterangan];
    }
    return $hasil;
}

/**
 * Mengambil waktu pertama kali pesanan masuk ke status tertentu
 * dari tabel riwayat_pesanan. Hasil: ['Diproses' => '2026-...', ...]
 */
function ambil_waktu_status($koneksi, $id_pesanan)
{
    $stmt = mysqli_prepare($koneksi, "SELECT status, MIN(created_at) AS waktu FROM riwayat_pesanan WHERE id_pesanan = ? GROUP BY status");
    mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $waktu = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $waktu[$row['status']] = $row['waktu'];
    }
    return $waktu;
}

/**
 * Mengambil daftar riwayat pesanan (terbaru di atas).
 */
function ambil_riwayat($koneksi, $id_pesanan)
{
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM riwayat_pesanan WHERE id_pesanan = ? ORDER BY created_at DESC, id_riwayat DESC");
    mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $riwayat = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $riwayat[] = $row;
    }
    return $riwayat;
}
