<?php
require_once __DIR__ . '/../config/koneksi.php';
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header('Location: ' . BASE_URL . '/auth/login-admin.php');
    exit;
}
require_once __DIR__ . '/../includes/laporan-penjualan.php';

$page_title = 'Laporan Penjualan';
$hari_ini = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
$awal = $_GET['awal'] ?? $hari_ini->format('Y-m-01');
$akhir = $_GET['akhir'] ?? $hari_ini->format('Y-m-d');
$valid = tanggal_laporan_valid($awal) && tanggal_laporan_valid($akhir) && $awal <= $akhir;
if ($valid) {
    $laporan = laporan_penjualan($koneksi, $awal, $akhir);
    $maksimum = max(array_merge([1], array_column($laporan['harian'], 'pendapatan')));
} else {
    http_response_code(422);
}
include __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-wrapper laporan-penjualan">
    <?php include __DIR__ . '/../includes/sidebar-admin.php'; ?>
    <main class="main-content">
        <div class="topbar-hannasa">
            <div>
                <div class="d-none d-print-block fw-bold">Bika Ambon &amp; Cake Hannasa</div>
                <h1 class="h5 mb-1">Laporan Penjualan</h1>
                <?php if ($valid) : ?>
                    <small>Periode <?= tanggal_indo($awal, false) ?> – <?= tanggal_indo($akhir, false) ?> · Tanggal selesai (WIB)</small>
                <?php endif; ?>
            </div>
            <button class="btn btn-outline-caramel d-md-none d-print-none" id="sidebarToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button>
        </div>
        <form class="card-hannasa card-static p-3 mb-4 d-print-none" method="get">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="awal">Tanggal awal</label>
                    <input class="form-control" id="awal" type="date" name="awal" value="<?= htmlspecialchars(is_string($awal) ? $awal : '') ?>" required></div>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="akhir">Tanggal akhir</label>
                    <input class="form-control" id="akhir" type="date" name="akhir" value="<?= htmlspecialchars(is_string($akhir) ? $akhir : '') ?>" required></div>
                <div class="col-lg-auto d-flex flex-wrap gap-2">
                    <button class="btn btn-caramel" type="submit">Terapkan</button>
                    <?php if ($valid) : ?><button type="button" class="btn btn-outline-caramel" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak Laporan</button><?php endif; ?>
                </div>
            </div>
        </form>
        <?php if (!$valid) : ?>
            <p class="alert alert-danger">Isi kedua tanggal dengan benar. Tanggal akhir harus sama dengan atau setelah tanggal awal.</p>
        <?php else : ?>
            <div class="row g-3 mb-4">
                <div class="col-md-6"><div class="stat-card"><div class="stat-label">Pendapatan</div><div class="stat-value"><?= rupiah($laporan['pendapatan']) ?></div></div></div>
                <div class="col-md-6"><div class="stat-card"><div class="stat-label">Pesanan Selesai</div><div class="stat-value"><?= (int) $laporan['pesanan'] ?></div></div></div>
            </div>
            <section class="card-hannasa card-static p-4 mb-4">
                <h2 class="h5 mb-3">Pendapatan harian</h2>
                <?php if (!$laporan['harian']) : ?>
                    <p class="text-muted mb-0">Belum ada penjualan pada periode ini.</p>
                <?php else : ?>
                    <ul class="grafik-harian list-unstyled mb-0">
                        <?php foreach ($laporan['harian'] as $baris) : ?>
                            <li><time datetime="<?= $baris['hari'] ?>"><?= tanggal_indo($baris['hari'], false) ?></time>
                                <span class="lintasan-grafik" aria-hidden="true"><span style="width: <?= round(100 * $baris['pendapatan'] / $maksimum, 2) ?>%"></span></span>
                                <strong><?= rupiah($baris['pendapatan']) ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <section class="card-hannasa card-static p-4">
                <h2 class="h5 mb-3">Produk terlaris</h2>
                <?php if (!$laporan['produk']) : ?>
                    <p class="text-muted mb-0">Belum ada produk terjual pada periode ini.</p>
                <?php else : ?>
                    <table class="table table-hannasa align-middle mb-0">
                        <thead><tr><th scope="col">Peringkat</th><th scope="col">Nama kue</th><th scope="col" class="text-end">Unit terjual</th></tr></thead>
                        <tbody><?php foreach ($laporan['produk'] as $urutan => $produk) : ?>
                            <tr><td><?= $urutan + 1 ?></td><td><?= htmlspecialchars($produk['nama'] ?? 'Produk lama') ?></td><td class="text-end"><?= (int) $produk['unit'] ?></td></tr>
                        <?php endforeach; ?></tbody>
                    </table>
                <?php endif; ?>
            </section>
            <?php if ($laporan['tanpa_tanggal']) : ?>
                <p class="small text-muted mt-3">Di luar perhitungan periode: <?= $laporan['tanpa_tanggal'] ?> pesanan selesai tanpa catatan tanggal penyelesaian.</p>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
