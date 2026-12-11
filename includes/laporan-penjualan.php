<?php
/** Semua periode menggunakan hari kalender toko (WIB). */
function tanggal_laporan_valid($nilai)
{
    if (!is_string($nilai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $nilai)) {
        return false;
    }
    [$tahun, $bulan, $hari] = array_map('intval', explode('-', $nilai));
    return $tahun >= 1000 && checkdate($bulan, $hari, $tahun);
}

function baris_laporan($koneksi, $sql, $awal, $akhir)
{
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param('ss', $awal, $akhir);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $baris;
}

function laporan_penjualan($koneksi, $awal, $akhir)
{
    // Ambil penyelesaian terakhir apabila pesanan pernah dibuka kembali.
    // Catatan migrasi hanya menunjukkan status saat upgrade, bukan tanggal selesai.
    $sumber = "FROM pesanan p
        LEFT JOIN (
            SELECT id_pesanan, MAX(created_at) AS selesai
            FROM riwayat_pesanan
            WHERE status = 'Selesai' AND COALESCE(keterangan, '') NOT LIKE 'Status saat upgrade:%'
            GROUP BY id_pesanan
        ) r ON r.id_pesanan = p.id_pesanan";
    $periode = "DATE(r.selesai) BETWEEN ? AND ?";
    $koneksi->begin_transaction(MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
    try {
        $harian = baris_laporan($koneksi, "SELECT DATE(r.selesai) AS hari,
                COUNT(*) AS pesanan, SUM(p.total_harga) AS pendapatan
            $sumber
            WHERE p.status_pesanan = 'Selesai' AND ($periode OR r.selesai IS NULL)
            GROUP BY DATE(r.selesai) ORDER BY hari", $awal, $akhir);

        // Produk aktif dikelompokkan menurut ID meskipun pernah berganti nama.
        // Untuk produk terhapus, detail pesanan hanya menyimpan nama historis.
        $produk = baris_laporan($koneksi, "SELECT COALESCE(MAX(k.nama_produk), MAX(d.nama_produk)) AS nama,
                SUM(d.jumlah) AS unit
            $sumber
            JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan
            LEFT JOIN produk k ON k.id_produk = d.id_produk
            WHERE p.status_pesanan = 'Selesai' AND $periode
            GROUP BY d.id_produk, CASE WHEN d.id_produk IS NULL THEN d.nama_produk END
            ORDER BY unit DESC, nama, d.id_produk", $awal, $akhir);
        $koneksi->commit();
    } catch (Throwable $error) {
        $koneksi->rollback();
        throw $error;
    }

    $tanpa_tanggal = 0;
    if ($harian && $harian[0]['hari'] === null) {
        $tanpa_tanggal = (int) array_shift($harian)['pesanan'];
    }
    return [
        'harian' => $harian,
        'produk' => $produk,
        'pesanan' => array_sum(array_column($harian, 'pesanan')),
        'pendapatan' => array_sum(array_column($harian, 'pendapatan')),
        'tanpa_tanggal' => $tanpa_tanggal,
    ];
}
