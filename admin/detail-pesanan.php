<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: " . BASE_URL . "/auth/login-admin.php");
    exit;
}

$id_pesanan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = mysqli_prepare($koneksi, "SELECT p.*, u.nama AS nama_pelanggan, u.email FROM pesanan p
                                  JOIN users u ON p.id_user = u.id_user
                                  WHERE p.id_pesanan = ?");
mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pesanan) {
    header("Location: " . BASE_URL . "/admin/pesanan.php");
    exit;
}

$page_title = "Detail Pesanan";
$daftar_status = ['Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];
$status_bayar = $pesanan['status_pembayaran'];
$bayar_beres = pembayaran_beres($status_bayar);
$dibatalkan = $pesanan['status_pesanan'] == 'Dibatalkan';

$stmt = mysqli_prepare($koneksi, "SELECT * FROM detail_pesanan WHERE id_pesanan = ?");
mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
mysqli_stmt_execute($stmt);
$items = mysqli_stmt_get_result($stmt)->fetch_all(MYSQLI_ASSOC);
if (($_GET['nota'] ?? '') === '1') {
    include __DIR__ . '/../includes/nota.php';
    exit;
}


$riwayat = ambil_riwayat($koneksi, $id_pesanan);

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <div class="main-content">
        <div class="topbar-hannasa flex-wrap gap-2">
            <div>
                <h5 class="mb-0">Detail Pesanan</h5>
                <small class="text-muted">Kode Pesanan: <?php echo htmlspecialchars($pesanan['kode_pesanan']); ?></small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge badge-bayar <?php echo kelas_badge_pembayaran($status_bayar); ?>"><?php echo htmlspecialchars(label_pembayaran($status_bayar)); ?></span>
                <span class="badge text-white <?php echo kelas_badge_status($pesanan['status_pesanan']); ?>"><?php echo htmlspecialchars($pesanan['status_pesanan']); ?></span>
                <a class="btn btn-outline-caramel btn-sm" href="?id=<?= (int) $id_pesanan ?>&amp;nota=1"><i class="bi bi-printer me-1"></i>Cetak Nota</a>
                <button class="btn btn-outline-caramel d-md-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
            </div>
        </div>

        <?php if (isset($_SESSION['msg_pesanan_admin'])) : ?>
            <div class="alert alert-success alert-auto-close"><?php echo htmlspecialchars($_SESSION['msg_pesanan_admin']); ?></div>
            <?php unset($_SESSION['msg_pesanan_admin']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_pesanan_admin'])) : ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error_pesanan_admin']); ?></div>
            <?php unset($_SESSION['error_pesanan_admin']); ?>
        <?php endif; ?>

        <?php if ($status_bayar == 'Menunggu Verifikasi' && !$dibatalkan) : ?>
            <!-- Panel verifikasi pembayaran -->
            <div class="card-hannasa card-static p-4 mb-4 panel-verifikasi">
                <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                    <h5 class="mb-0"><i class="bi bi-shield-check me-1"></i> Verifikasi Pembayaran</h5>
                    <small class="text-muted">Diunggah <?php echo tanggal_indo($pesanan['tanggal_bayar']); ?> WIB</small>
                </div>
                <div class="row g-4">
                    <div class="col-md-5">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#modalBukti" title="Klik untuk memperbesar">
                            <img src="<?php echo BASE_URL . '/' . htmlspecialchars($pesanan['bukti_pembayaran']); ?>" alt="Bukti pembayaran <?php echo htmlspecialchars($pesanan['kode_pesanan']); ?>" class="bukti-besar">
                        </a>
                        <small class="text-muted d-block mt-1"><i class="bi bi-zoom-in"></i> Klik foto untuk memperbesar</small>
                    </div>
                    <div class="col-md-7">
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <small class="text-muted d-block">Total pesanan</small>
                                <span class="total-bayar"><?php echo rupiah($pesanan['total_harga']); ?></span>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Metode</small>
                                <strong><?php echo htmlspecialchars($pesanan['metode_pembayaran']); ?></strong>
                            </div>
                        </div>
                        <div class="tracking-note mb-3">Cocokkan nominal dan nama pengirim pada foto dengan mutasi rekening toko sebelum menerima.</div>

                        <form method="POST" action="<?php echo BASE_URL; ?>/proses/proses-verifikasi.php" class="mb-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_pesanan" value="<?php echo $pesanan['id_pesanan']; ?>">
                            <input type="hidden" name="aksi" value="terima">
                            <button type="submit" class="btn btn-caramel w-100"><i class="bi bi-check-circle me-1"></i> Terima Pembayaran</button>
                        </form>
                        <form method="POST" action="<?php echo BASE_URL; ?>/proses/proses-verifikasi.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_pesanan" value="<?php echo $pesanan['id_pesanan']; ?>">
                            <input type="hidden" name="aksi" value="tolak">
                            <label for="alasan" class="form-label small mb-1">Alasan penolakan (wajib jika menolak)</label>
                            <textarea name="alasan" id="alasan" rows="2" class="form-control mb-2" placeholder="Contoh: nominal transfer tidak sesuai total pesanan" required></textarea>
                            <button type="submit" class="btn btn-outline-danger w-100 rounded-pill"><i class="bi bi-x-circle me-1"></i> Tolak Pembayaran</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal perbesar bukti -->
            <div class="modal fade" id="modalBukti" tabindex="-1" aria-label="Bukti pembayaran">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Bukti Pembayaran · <?php echo htmlspecialchars($pesanan['kode_pesanan']); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body text-center">
                            <img src="<?php echo BASE_URL . '/' . htmlspecialchars($pesanan['bukti_pembayaran']); ?>" alt="Bukti pembayaran" class="img-fluid rounded">
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card-hannasa card-static p-4 mb-4">
                    <h5 class="mb-3">Produk yang Dipesan</h5>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $d) : ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($d['nama_produk']); ?></td>
                                        <td><?php echo rupiah($d['harga']); ?></td>
                                        <td><?php echo $d['jumlah']; ?></td>
                                        <td><?php echo rupiah($d['subtotal']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Total Harga</strong></td>
                                    <td><strong class="product-price"><?php echo rupiah($pesanan['total_harga']); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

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
                <div class="card-hannasa card-static p-4 mb-4">
                    <h5 class="mb-3">Informasi Pesanan</h5>
                    <p class="mb-1"><strong>Pelanggan:</strong> <?php echo htmlspecialchars($pesanan['nama_pelanggan']); ?></p>
                    <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($pesanan['email']); ?></p>
                    <p class="mb-1"><strong>Penerima:</strong> <?php echo htmlspecialchars($pesanan['nama_penerima'] ?? '—'); ?> · <?php echo htmlspecialchars($pesanan['no_hp'] ?? '—'); ?></p>
                    <p class="mb-1"><strong>Alamat Pengiriman:</strong> <?php echo htmlspecialchars($pesanan['alamat_pengiriman'] ?? '—'); ?></p>
                    <p class="mb-1"><strong>Metode Pembayaran:</strong> <?php echo htmlspecialchars($pesanan['metode_pembayaran']); ?></p>
                    <p class="mb-1"><strong>Tanggal Pesanan:</strong> <?php echo tanggal_indo($pesanan['tanggal_pesanan']); ?> WIB</p>
                    <?php if ($status_bayar == 'Lunas') : ?>
                        <p class="mb-1"><strong>Diverifikasi:</strong> <?php echo tanggal_indo($pesanan['tanggal_verifikasi']); ?> WIB</p>
                    <?php endif; ?>
                    <?php if ($status_bayar == 'Ditolak') : ?>
                        <p class="mb-1 text-danger"><strong>Alasan ditolak:</strong> <?php echo htmlspecialchars($pesanan['catatan_pembayaran']); ?></p>
                    <?php endif; ?>
                    <?php if ($pesanan['bukti_pembayaran'] && $status_bayar != 'Menunggu Verifikasi') : ?>
                        <p class="mb-0"><strong>Bukti Bayar:</strong> <a href="<?php echo BASE_URL . '/' . htmlspecialchars($pesanan['bukti_pembayaran']); ?>" target="_blank" rel="noopener">Lihat foto</a></p>
                    <?php endif; ?>
                </div>

                <div class="card-hannasa card-static p-4">
                    <h5 class="mb-3">Update Status Pesanan</h5>
                    <?php if ($dibatalkan) : ?>
                        <p class="text-muted mb-0"><i class="bi bi-info-circle me-1"></i>Pesanan ini sudah dibatalkan dan stoknya telah dikembalikan. Status tidak dapat diubah lagi.</p>
                    <?php else : ?>
                        <?php if (!$bayar_beres) : ?>
                            <div class="tracking-note small mb-3"><i class="bi bi-lock me-1"></i>Status Diproses, Dikirim, dan Selesai terkunci sampai pembayaran <strong>Lunas</strong>.</div>
                        <?php endif; ?>
                        <form method="POST" action="<?php echo BASE_URL; ?>/proses/proses-pesanan.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_pesanan" value="<?php echo $pesanan['id_pesanan']; ?>">
                            <div class="mb-3">
                                <select name="status_pesanan" class="form-select">
                                    <?php foreach ($daftar_status as $status) : ?>
                                        <?php $terkunci = !$bayar_beres && in_array($status, ['Diproses', 'Dikirim', 'Selesai']); ?>
                                        <option value="<?php echo $status; ?>" <?php echo $pesanan['status_pesanan'] == $status ? 'selected' : ''; ?> <?php echo $terkunci ? 'disabled' : ''; ?>>
                                            <?php echo $status . ($terkunci ? ' (menunggu lunas)' : ''); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-caramel w-100">Simpan Status</button>
                        </form>
                    <?php endif; ?>
                </div>

                <a href="<?php echo BASE_URL; ?>/admin/pesanan.php" class="btn btn-outline-caramel w-100 mt-3">
                    <i class="bi bi-arrow-left"></i> Kembali ke Kelola Pesanan
                </a>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
