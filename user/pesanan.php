<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'user') {
    header("Location: " . BASE_URL . "/auth/login-user.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$page_title = "Pesanan Saya";

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pesanan WHERE id_user = ? ORDER BY tanggal_pesanan DESC, id_pesanan DESC");
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$daftar_pesanan = [];
while ($p = mysqli_fetch_assoc($result)) {
    $daftar_pesanan[] = $p;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include __DIR__ . '/../includes/sidebar-user.php'; ?>

    <div class="main-content">
        <div class="topbar-hannasa">
            <div>
                <h5 class="mb-0">Pesanan Saya</h5>
                <small class="text-muted">Riwayat, pembayaran, dan status pesanan Anda</small>
            </div>
            <button class="btn btn-outline-caramel d-md-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
        </div>

        <?php if (isset($_SESSION['msg_pesanan'])) : ?>
            <div class="alert alert-success alert-auto-close"><?php echo htmlspecialchars($_SESSION['msg_pesanan']); ?></div>
            <?php unset($_SESSION['msg_pesanan']); ?>
        <?php endif; ?>

        <div class="card-hannasa card-static p-4">
            <?php if (count($daftar_pesanan) > 0) : ?>
                <div class="table-responsive">
                    <table class="table table-hannasa align-middle">
                        <thead>
                            <tr>
                                <th>Kode Pesanan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Pembayaran</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar_pesanan as $p) : ?>
                                <?php $perlu_bayar = $p['status_pesanan'] != 'Dibatalkan' && in_array($p['status_pembayaran'], ['Belum Bayar', 'Ditolak']); ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap"><?php echo htmlspecialchars($p['kode_pesanan']); ?></td>
                                    <td class="text-nowrap"><?php echo tanggal_indo($p['tanggal_pesanan'], false); ?></td>
                                    <td class="text-nowrap"><?php echo rupiah($p['total_harga']); ?></td>
                                    <td><span class="badge badge-bayar <?php echo kelas_badge_pembayaran($p['status_pembayaran']); ?>"><?php echo htmlspecialchars(label_pembayaran($p['status_pembayaran'])); ?></span></td>
                                    <td><span class="badge text-white <?php echo kelas_badge_status($p['status_pesanan']); ?>"><?php echo htmlspecialchars($p['status_pesanan']); ?></span></td>
                                    <td class="text-end">
                                        <?php if ($perlu_bayar) : ?>
                                            <a href="<?php echo BASE_URL; ?>/user/detail-pesanan.php?id=<?php echo $p['id_pesanan']; ?>" class="btn btn-sm btn-caramel text-nowrap">
                                                <i class="bi bi-wallet2"></i> Bayar Sekarang
                                            </a>
                                        <?php else : ?>
                                            <a href="<?php echo BASE_URL; ?>/user/detail-pesanan.php?id=<?php echo $p['id_pesanan']; ?>" class="btn btn-sm btn-outline-caramel text-nowrap">
                                                <i class="bi bi-geo-alt"></i> Lacak
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-receipt fs-1 d-block mb-2"></i>
                    Anda belum memiliki pesanan.
                    <br>
                    <a href="<?php echo BASE_URL; ?>/user/produk.php" class="btn btn-outline-caramel mt-3">Belanja Sekarang</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
