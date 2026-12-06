<?php
/**
 * config/pembayaran.php
 * Data rekening tujuan pembayaran yang ditampilkan ke pelanggan.
 *
 * GANTI nilai di bawah ini dengan data rekening / e-wallet asli toko.
 * Kunci array harus sama dengan metode pembayaran di form checkout.
 */
$rekening_toko = [
    'Transfer Bank' => [
        'nama'      => '[NAMA BANK]',
        'nomor'     => '[NOMOR REKENING]',
        'atas_nama' => '[NAMA PEMILIK REKENING]',
    ],
    'E-Wallet' => [
        'nama'      => '[DANA / OVO / GOPAY]',
        'nomor'     => '[NOMOR E-WALLET]',
        'atas_nama' => '[NAMA PEMILIK]',
    ],
];

// Batas ukuran file bukti pembayaran (2 MB)
$maks_ukuran_bukti = 2 * 1024 * 1024;
