<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pembayaran.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'user') {
    header("Location: " . BASE_URL . "/auth/login-user.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$id_pesanan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Ambil pesanan, pastikan milik user yang sedang login
$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id_pesanan = ? AND id_user = ?");
mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_user);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pesanan) {
    header("Location: " . BASE_URL . "/user/pesanan.php");
    exit;
}

// Produk yang dipesan
$stmt = mysqli_prepare($koneksi, "SELECT d.*, p.gambar, u.bintang, u.komentar FROM detail_pesanan d
    LEFT JOIN produk p ON d.id_produk = p.id_produk
    LEFT JOIN ulasan u ON u.id_produk = d.id_produk AND u.id_user = ?
    WHERE d.id_pesanan = ?");
mysqli_stmt_bind_param($stmt, "ii", $id_user, $id_pesanan);
mysqli_stmt_execute($stmt);
$result_detail = mysqli_stmt_get_result($stmt);
$items = [];
while ($row = mysqli_fetch_assoc($result_detail)) {
    $items[] = $row;
}

if (($_GET['nota'] ?? '') === '1') {
    include __DIR__ . '/../includes/nota.php';
    exit;
}

// Data tracking
$langkah = langkah_tracking($pesanan, ambil_waktu_status($koneksi, $id_pesanan));
$riwayat = ambil_riwayat($koneksi, $id_pesanan);

$status_bayar = $pesanan['status_pembayaran'];
$dibatalkan = $pesanan['status_pesanan'] == 'Dibatalkan';
$rekening = $rekening_toko[$pesanan['metode_pembayaran']] ?? null;

// Pesan untuk pelanggan sesuai kondisi pesanan
if ($dibatalkan) {
    $pesan_status = "Pesanan ini telah dibatalkan.";
} elseif ($pesanan['status_pesanan'] == 'Selesai') {
    $pesan_status = "Pesanan selesai. Terima kasih sudah berbelanja di Hannasa!";
} elseif ($pesanan['status_pesanan'] == 'Dikirim') {
    $pesan_status = "Pesanan sedang dalam perjalanan ke alamat Anda.";
} elseif ($pesanan['status_pesanan'] == 'Diproses') {
    $pesan_status = "Pesanan Anda sedang disiapkan oleh dapur Hannasa.";
} elseif ($status_bayar == 'Belum Bayar') {
    $pesan_status = "Pesanan sudah tercatat. Silakan transfer sesuai total, lalu unggah bukti pembayaran di bawah.";
} elseif ($status_bayar == 'Ditolak') {
    $pesan_status = "Bukti pembayaran ditolak admin. Periksa alasannya di bawah, lalu unggah ulang bukti yang benar.";
} elseif ($status_bayar == 'Menunggu Verifikasi') {
    $pesan_status = "Bukti pembayaran sudah kami terima dan sedang dicek oleh admin.";
} else {
    $pesan_status = "Pesanan COD Anda menunggu konfirmasi admin. Pembayaran dilakukan saat pesanan diterima.";
}

$page_title = "Detail Pesanan " . $pesanan['kode_pesanan'];
include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include __DIR__ . '/../includes/sidebar-user.php'; ?>

    <div class="main-content">
        <div class="topbar-hannasa flex-wrap gap-2">
            <div>
                <a href="<?php echo BASE_URL; ?>/user/pesanan.php" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke Pesanan Saya</a>
                <h5 class="mb-0 mt-1">Detail Pesanan <?php echo htmlspecialchars($pesanan['kode_pesanan']); ?></h5>
                <small class="text-muted">Dipesan <?php echo tanggal_indo($pesanan['tanggal_pesanan']); ?> WIB · <?php echo htmlspecialchars($pesanan['metode_pembayaran']); ?></small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if ($dibatalkan) : ?>
                    <span class="badge badge-bayar text-white <?php echo kelas_badge_status('Dibatalkan'); ?>">Dibatalkan</span>
                <?php else : ?>
                    <span class="badge badge-bayar <?php echo kelas_badge_pembayaran($status_bayar); ?>"><?php echo htmlspecialchars(label_pembayaran($status_bayar)); ?></span>
                <?php endif; ?>
                <a class="btn btn-outline-caramel btn-sm" href="?id=<?= (int) $id_pesanan ?>&amp;nota=1"><i class="bi bi-printer me-1"></i>Cetak Nota</a>
                <button class="btn btn-outline-caramel d-md-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
            </div>
        </div>

        <?php if (isset($_SESSION['msg_pesanan'])) : ?>
            <div class="alert alert-success alert-auto-close"><?php echo htmlspecialchars($_SESSION['msg_pesanan']); ?></div>
            <?php unset($_SESSION['msg_pesanan']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_pembayaran'])) : ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error_pembayaran']); ?></div>
            <?php unset($_SESSION['error_pembayaran']); ?>
        <?php endif; ?>

        <!-- Tracking Pesanan -->
        <div class="card-hannasa card-static p-4 mb-4">
            <h5 class="mb-4">Lacak Pesanan</h5>
            <?php if ($dibatalkan) : ?>
                <div class="alert alert-danger mb-0"><i class="bi bi-x-circle me-1"></i> <?php echo $pesan_status; ?> Stok produk telah dikembalikan.</div>
            <?php else : ?>
                <ol class="tracking-steps">
                    <?php foreach ($langkah as $l) : ?>
                        <li class="tracking-step <?php echo $l['keadaan']; ?>">
                            <div class="tracking-circle">
                                <?php if ($l['keadaan'] == 'selesai') : ?>
                                    <i class="bi bi-check-lg"></i>
                                <?php else : ?>
                                    <?php echo $l['nomor']; ?>
                                <?php endif; ?>
                            </div>
                            <div class="tracking-label"><?php echo htmlspecialchars($l['label']); ?></div>
                            <div class="tracking-info"><?php echo htmlspecialchars($l['keterangan']); ?></div>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <div class="tracking-note"><?php echo htmlspecialchars($pesan_status); ?></div>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <div class="col-lg-7 d-flex flex-column gap-4">

                <?php if (!$dibatalkan && in_array($status_bayar, ['Belum Bayar', 'Ditolak'])) : ?>
                    <!-- Form pembayaran -->
                    <div class="card-hannasa card-static p-4">
                        <h5 class="mb-3">Selesaikan Pembayaran</h5>

                        <?php if ($status_bayar == 'Ditolak') : ?>
                            <div class="alert alert-danger">
                                <strong>Bukti pembayaran sebelumnya ditolak admin.</strong><br>
                                Alasan: <?php echo htmlspecialchars($pesanan['catatan_pembayaran'] ?: '-'); ?>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-2 pb-3 mb-3 border-bottom">
                            <span class="text-muted">Total yang harus dibayar</span>
                            <span class="total-bayar"><?php echo rupiah($pesanan['total_harga']); ?></span>
                        </div>

                        <?php if ($rekening) : ?>
                            <p class="fw-semibold mb-2">Transfer ke rekening berikut</p>
                            <div class="rekening-box mb-4">
                                <div>
                                    <small class="text-muted d-block"><?php echo htmlspecialchars($pesanan['metode_pembayaran'] . ' · ' . $rekening['nama']); ?></small>
                                    <span class="rekening-nomor" id="nomorRekening"><?php echo htmlspecialchars($rekening['nomor']); ?></span>
                                    <small class="text-muted d-block">a.n. <?php echo htmlspecialchars($rekening['atas_nama']); ?></small>
                                </div>
                                <button type="button" class="btn btn-outline-caramel btn-sm btn-salin" data-target="nomorRekening">
                                    <i class="bi bi-clipboard"></i> Salin
                                </button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="<?php echo BASE_URL; ?>/proses/proses-pembayaran.php" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_pesanan" value="<?php echo $pesanan['id_pesanan']; ?>">
                            <label for="bukti" class="form-label">Unggah Bukti Pembayaran</label>
                            <div class="upload-box mb-3">
                                <i class="bi bi-cloud-arrow-up"></i>
                                <span class="fw-semibold">Pilih foto bukti transfer</span>
                                <small class="text-muted">JPG, PNG, atau WEBP, maksimal 2 MB</small>
                                <input type="file" name="bukti" id="bukti" class="form-control mt-2" accept="image/jpeg,image/png,image/webp" data-preview="previewBukti" required>
                                <img id="previewBukti" src="" alt="Pratinjau bukti pembayaran" class="d-none mt-3 rounded preview-bukti">
                            </div>
                            <button type="submit" class="btn btn-caramel w-100">Kirim Bukti Pembayaran</button>
                        </form>
                    </div>

                <?php elseif ($status_bayar == 'Menunggu Verifikasi') : ?>
                    <!-- Bukti sudah dikirim -->
                    <div class="card-hannasa card-static p-4">
                        <div class="kartu-berdampingan align-items-start">
                            <a href="<?php echo BASE_URL . '/' . htmlspecialchars($pesanan['bukti_pembayaran']); ?>" target="_blank" rel="noopener">
                                <img src="<?php echo BASE_URL . '/' . htmlspecialchars($pesanan['bukti_pembayaran']); ?>" alt="Bukti pembayaran" class="bukti-thumb">
                            </a>
                            <div class="isi">
                                <h5>Bukti Pembayaran Terkirim</h5>
                                <p class="text-muted small mb-2">Diunggah <?php echo tanggal_indo($pesanan['tanggal_bayar']); ?> WIB</p>
                                <p class="mb-3">Admin sedang memeriksa bukti Anda. Status di atas akan berubah setelah diverifikasi.</p>
                                <?php if (!$dibatalkan) : ?>
                                    <button class="btn btn-outline-caramel btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#formGantiBukti">
                                        <i class="bi bi-arrow-repeat"></i> Ganti Bukti
                                    </button>
                                    <form method="POST" action="<?php echo BASE_URL; ?>/proses/proses-pembayaran.php" enctype="multipart/form-data" class="collapse mt-3" id="formGantiBukti">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_pesanan" value="<?php echo $pesanan['id_pesanan']; ?>">
                                        <input type="file" name="bukti" class="form-control mb-2" accept="image/jpeg,image/png,image/webp" data-preview="previewGanti" required>
                                        <img id="previewGanti" src="" alt="Pratinjau bukti baru" class="d-none mb-2 rounded preview-bukti">
                                        <button type="submit" class="btn btn-caramel btn-sm">Kirim Bukti Baru</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                <?php elseif ($status_bayar == 'Lunas') : ?>
                    <div class="card-hannasa card-static p-4 kartu-berdampingan">
                        <div class="icon-lunas"><i class="bi bi-check-lg"></i></div>
                        <div class="isi">
                            <h5 class="mb-1">Pembayaran Lunas</h5>
                            <span class="small"><?php echo rupiah($pesanan['total_harga']); ?> via <?php echo htmlspecialchars($pesanan['metode_pembayaran']); ?><?php if ($pesanan['tanggal_verifikasi']) : ?> · diverifikasi <?= tanggal_indo($pesanan['tanggal_verifikasi']) ?> WIB<?php endif; ?></span>
                        </div>
                    </div>

                <?php elseif ($status_bayar == 'COD' && !$dibatalkan) : ?>
                    <div class="card-hannasa card-static p-4 kartu-berdampingan">
                        <div class="icon-lunas icon-cod"><i class="bi bi-cash-coin"></i></div>
                        <div class="isi">
                            <h5 class="mb-1">Bayar di Tempat (COD)</h5>
                            <span class="small">Siapkan uang tunai <?php echo rupiah($pesanan['total_harga']); ?> saat pesanan diterima.</span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Riwayat -->
                <div class="card-hannasa card-static p-4">
                    <h5 class="mb-3">Riwayat Pesanan</h5>
                    <ul class="riwayat-list">
                        <?php foreach ($riwayat as $r) : ?>
                            <li>
                                <span class="riwayat-waktu"><?php echo tanggal_indo($r['created_at']); ?></span>
                                <span><?php echo htmlspecialchars($r['keterangan']); ?></span>
                            </li>
                        <?php endforeach; ?>
                        <?php if (count($riwayat) == 0) : ?>
                            <li class="text-muted">Belum ada riwayat.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="summary-box mb-4">
                    <h5 class="mb-3" id="ringkasan">Ringkasan Pesanan</h5>
                    <?php if (isset($_SESSION['error_ulasan'])) : ?>
                        <p class="alert alert-danger"><?= htmlspecialchars($_SESSION['error_ulasan']) ?></p>
                        <?php unset($_SESSION['error_ulasan']); ?>
                    <?php endif; ?>
                    <?php foreach ($items as $item) : ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img src="<?php echo BASE_URL . '/' . htmlspecialchars($item['gambar'] ?? 'assets/img/produk/placeholder.jpg'); ?>" class="cart-item-img" style="width:56px;height:56px;" alt="<?php echo htmlspecialchars($item['nama_produk']); ?>" onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>/assets/img/produk/placeholder.jpg'">
                            <div class="flex-grow-1">
                                <div class="fw-semibold"><?php echo htmlspecialchars($item['nama_produk']); ?></div>
                                <small class="text-muted"><?php echo $item['jumlah']; ?> × <?php echo rupiah($item['harga']); ?></small>
                            </div>
                            <span class="fw-semibold text-nowrap"><?php echo rupiah($item['subtotal']); ?></span>
                        </div>
                        <?php if ($pesanan['status_pesanan'] === 'Selesai' && $item['id_produk'] !== null) : ?>
                            <details class="mb-3">
                                <summary class="btn btn-sm btn-outline-caramel"><?= $item['bintang'] ? 'Ubah Ulasan' : 'Beri Ulasan' ?></summary>
                                <form class="mt-3" action="<?= BASE_URL ?>/proses/proses-ulasan.php" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_pesanan" value="<?= $id_pesanan ?>">
                                    <input type="hidden" name="id_produk" value="<?= (int) $item['id_produk'] ?>">
                                    <fieldset><legend class="fs-6">Bintang untuk <?= htmlspecialchars($item['nama_produk']) ?></legend>
                                        <div class="pilih-bintang">
                                            <?php for ($nilai = 1; $nilai <= 5; $nilai++) : ?>
                                                <label><input type="radio" name="bintang" value="<?= $nilai ?>" <?= (int) $item['bintang'] === $nilai ? 'checked' : '' ?> required>
                                                    <span aria-hidden="true">★</span><span class="visually-hidden"><?= $nilai ?> bintang</span></label>
                                            <?php endfor; ?>
                                        </div>
                                        <output class="skor-ulasan small d-block" aria-live="polite"><?= $item['bintang'] ? (int) $item['bintang'] . ' dari 5 bintang' : 'Pilih jumlah bintang' ?></output>
                                    </fieldset>
                                    <label class="form-label mt-2" for="komentar-<?= (int) $item['id_detail'] ?>">Komentar (opsional)</label>
                                    <textarea class="form-control mb-2" id="komentar-<?= (int) $item['id_detail'] ?>" name="komentar" maxlength="1000" rows="2"><?= htmlspecialchars($item['komentar'] ?? '') ?></textarea>
                                    <button class="btn btn-caramel btn-sm">Kirim Ulasan</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <strong>Total</strong>
                        <strong class="product-price"><?php echo rupiah($pesanan['total_harga']); ?></strong>
                    </div>
                </div>

                <div class="summary-box">
                    <h5 class="mb-3">Pengiriman</h5>
                    <p class="mb-1"><strong><?php echo htmlspecialchars($pesanan['nama_penerima'] ?? '—'); ?></strong> · <?php echo htmlspecialchars($pesanan['no_hp'] ?? '—'); ?></p>
                    <p class="mb-1 text-muted"><?php echo nl2br(htmlspecialchars($pesanan['alamat_pengiriman'] ?? '—')); ?></p>
                    <p class="mb-0 text-muted">Metode bayar: <?php echo htmlspecialchars($pesanan['metode_pembayaran']); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
