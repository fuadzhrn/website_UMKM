<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: " . BASE_URL . "/auth/login-admin.php");
    exit;
}

$page_title = "Kelola Pesanan";

$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$filter_verifikasi = isset($_GET['pembayaran']) && $_GET['pembayaran'] == 'verifikasi';
$daftar_status = ['Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

$query = "SELECT p.*, u.nama AS nama_pelanggan FROM pesanan p
          JOIN users u ON p.id_user = u.id_user";
if ($filter_verifikasi) {
    // Pembayaran yang menunggu dicek admin
    $query .= " WHERE p.status_pembayaran = 'Menunggu Verifikasi' AND p.status_pesanan <> 'Dibatalkan'";
    $status_filter = '';
} elseif ($status_filter != '' && in_array($status_filter, $daftar_status)) {
    $status_aman = mysqli_real_escape_string($koneksi, $status_filter);
    $query .= " WHERE p.status_pesanan = '$status_aman'";
} else {
    $status_filter = '';
}
$query .= " ORDER BY p.tanggal_pesanan DESC, p.id_pesanan DESC";

$result = mysqli_query($koneksi, $query);

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <div class="main-content">
        <div class="topbar-hannasa">
            <div>
                <h5 class="mb-0">Kelola Pesanan</h5>
                <small class="text-muted">Pantau pesanan dan verifikasi bukti pembayaran pelanggan</small>
            </div>
            <button class="btn btn-outline-caramel d-md-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
        </div>

        <?php if (isset($_SESSION['msg_pesanan_admin'])) : ?>
            <div class="alert alert-success alert-auto-close"><?php echo htmlspecialchars($_SESSION['msg_pesanan_admin']); ?></div>
            <?php unset($_SESSION['msg_pesanan_admin']); ?>
        <?php endif; ?>

        <div class="card-hannasa card-static p-4">
            <div class="mb-3">
                <a href="<?php echo BASE_URL; ?>/admin/pesanan.php" class="btn btn-sm <?php echo ($status_filter == '' && !$filter_verifikasi) ? 'btn-caramel' : 'btn-outline-caramel'; ?> me-2 mb-2">Semua</a>
                <!-- $jml_perlu_verifikasi dihitung di includes/sidebar-admin.php -->
                <a href="<?php echo BASE_URL; ?>/admin/pesanan.php?pembayaran=verifikasi" class="btn btn-sm <?php echo $filter_verifikasi ? 'btn-caramel' : 'btn-outline-caramel'; ?> me-2 mb-2">
                    Perlu Verifikasi
                    <?php if ($jml_perlu_verifikasi > 0) : ?>
                        <span class="badge rounded-pill badge-gold-count ms-1"><?php echo $jml_perlu_verifikasi; ?></span>
                    <?php endif; ?>
                </a>
                <?php foreach ($daftar_status as $status) : ?>
                    <a href="<?php echo BASE_URL; ?>/admin/pesanan.php?status=<?php echo urlencode($status); ?>" class="btn btn-sm <?php echo $status_filter == $status ? 'btn-caramel' : 'btn-outline-caramel'; ?> me-2 mb-2">
                        <?php echo htmlspecialchars($status); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="table-responsive">
                <table class="table table-hannasa align-middle">
                    <thead>
                        <tr>
                            <th>Kode / Tanggal</th>
                            <th>Pelanggan / Metode</th>
                            <th>Total</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && mysqli_num_rows($result) > 0) : ?>
                            <?php while ($p = mysqli_fetch_assoc($result)) : ?>
                                <?php $perlu_cek = $p['status_pembayaran'] == 'Menunggu Verifikasi' && $p['status_pesanan'] != 'Dibatalkan'; ?>
                                <tr class="<?php echo $perlu_cek ? 'row-perlu-cek' : ''; ?>">
                                    <td class="text-nowrap">
                                        <div class="fw-semibold"><?php echo htmlspecialchars($p['kode_pesanan']); ?></div>
                                        <small class="text-muted"><?php echo tanggal_indo($p['tanggal_pesanan'], false); ?></small>
                                    </td>
                                    <td>
                                        <div><?php echo htmlspecialchars($p['nama_pelanggan']); ?></div>
                                        <small class="text-muted text-nowrap"><?php echo $p['metode_pembayaran'] == METODE_COD ? 'COD' : htmlspecialchars($p['metode_pembayaran']); ?></small>
                                    </td>
                                    <td class="text-nowrap"><?php echo rupiah($p['total_harga']); ?></td>
                                    <!-- Di tabel cukup "COD" karena metode sudah tertulis di bawah nama pelanggan -->
                                    <td><span class="badge badge-bayar <?php echo kelas_badge_pembayaran($p['status_pembayaran']); ?>"><?php echo $p['status_pembayaran'] == 'COD' ? 'COD' : htmlspecialchars(label_pembayaran($p['status_pembayaran'])); ?></span></td>
                                    <td><span class="badge text-white <?php echo kelas_badge_status($p['status_pesanan']); ?>"><?php echo htmlspecialchars($p['status_pesanan']); ?></span></td>
                                    <td>
                                        <?php if ($perlu_cek) : ?>
                                            <a href="<?php echo BASE_URL; ?>/admin/detail-pesanan.php?id=<?php echo $p['id_pesanan']; ?>" class="btn btn-sm btn-caramel text-nowrap">
                                                <i class="bi bi-shield-check"></i> Verifikasi
                                            </a>
                                        <?php else : ?>
                                            <a href="<?php echo BASE_URL; ?>/admin/detail-pesanan.php?id=<?php echo $p['id_pesanan']; ?>" class="btn btn-sm btn-outline-caramel text-nowrap">
                                                <i class="bi bi-eye"></i> Detail
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr><td colspan="6" class="text-center text-muted">
                                <?php echo $filter_verifikasi ? 'Tidak ada pembayaran yang perlu diverifikasi.' : 'Belum ada pesanan.'; ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
