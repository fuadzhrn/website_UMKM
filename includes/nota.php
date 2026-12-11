<?php
// Dipanggil sesudah halaman detail memeriksa peran dan kepemilikan pesanan.
if (!isset($pesanan, $items) || !defined('BASE_URL')) {
    http_response_code(404);
    exit;
}
$page_title = 'Nota ' . $pesanan['kode_pesanan'];
include __DIR__ . '/header.php';
?>
<main class="nota-hannasa container py-4">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-3 d-print-none">
        <a href="?id=<?= (int) $pesanan['id_pesanan'] ?>" class="btn btn-outline-caramel btn-sm">Kembali ke pesanan</a>
        <button type="button" class="btn btn-caramel btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak / Simpan PDF</button>
    </div>
    <article class="card-hannasa card-static p-3 p-sm-4">
        <header class="border-bottom pb-3 mb-3">
            <div class="d-flex align-items-center gap-2 mb-3">
                <img src="<?= BASE_URL ?>/assets/img/logo/logo.jpg" width="44" height="44" alt="">
                <strong>Bika Ambon &amp; Cake Hannasa</strong>
            </div>
            <h1 class="h4">Nota Pesanan <?= htmlspecialchars($pesanan['kode_pesanan']) ?></h1>
            <p class="mb-0"><?= tanggal_indo($pesanan['tanggal_pesanan']) ?> WIB</p>
        </header>
        <dl class="row">
            <dt class="col-sm-4">Penerima</dt><dd class="col-sm-8"><?= htmlspecialchars($pesanan['nama_penerima'] ?? '') ?></dd>
            <dt class="col-sm-4">Metode pembayaran</dt><dd class="col-sm-8"><?= htmlspecialchars($pesanan['metode_pembayaran'] ?? '') ?></dd>
            <dt class="col-sm-4">Status pembayaran</dt><dd class="col-sm-8"><?= htmlspecialchars(label_pembayaran($pesanan['status_pembayaran'])) ?></dd>
            <dt class="col-sm-4">Status pesanan</dt><dd class="col-sm-8"><?= htmlspecialchars($pesanan['status_pesanan']) ?></dd>
        </dl>
        <table class="table table-hannasa align-middle">
            <thead><tr><th scope="col">Kue</th><th scope="col">Harga</th><th scope="col">Unit</th><th scope="col" class="text-end">Subtotal</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item) : ?>
                    <tr><td><?= htmlspecialchars($item['nama_produk'] ?? '') ?></td><td><?= rupiah($item['harga']) ?></td>
                        <td><?= (int) $item['jumlah'] ?></td><td class="text-end"><?= rupiah($item['subtotal']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="3">Total pesanan</th><td class="text-end fw-bold"><?= rupiah($pesanan['total_harga']) ?></td></tr></tfoot>
        </table>
    </article>
</main>
</body>
</html>
