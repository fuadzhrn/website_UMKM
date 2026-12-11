<?php
/**
 * includes/sidebar-admin.php
 * Sidebar untuk halaman dashboard admin.
 * Wajib di-include setelah session admin aktif (lihat config/koneksi.php).
 */
if (!defined('BASE_URL')) {
    define('BASE_URL', '/nayla');
}
$current_page = basename($_SERVER['PHP_SELF']);

// Jumlah pembayaran yang menunggu verifikasi (angka notifikasi di menu)
$jml_pesan_baru = (int) $koneksi->query('SELECT COUNT(*) FROM pesan_kontak WHERE dibaca IS NULL')->fetch_row()[0];
$jml_perlu_verifikasi = 0;
if (isset($koneksi)) {
    $q_verif = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pesanan WHERE status_pembayaran = 'Menunggu Verifikasi' AND status_pesanan <> 'Dibatalkan'");
    $jml_perlu_verifikasi = (int) (mysqli_fetch_assoc($q_verif)['total'] ?? 0);
}
?>
<aside class="sidebar-hannasa">
    <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="sidebar-brand">
        <span class="logo-badge">
            <img src="<?php echo BASE_URL; ?>/assets/img/logo/logo.jpg" alt="Logo Hannasa">
        </span>
        Hannasa<span> Admin</span>
    </a>
    <nav class="nav flex-column">
        <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/dashboard.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a class="nav-link <?php echo in_array($current_page, ['produk.php', 'tambah-produk.php', 'edit-produk.php']) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/produk.php">
            <i class="bi bi-box-seam"></i> Kelola Produk
        </a>
        <a class="nav-link <?php echo in_array($current_page, ['pesanan.php', 'detail-pesanan.php']) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/pesanan.php">
            <i class="bi bi-receipt"></i> Kelola Pesanan
            <?php if ($jml_perlu_verifikasi > 0) : ?>
                <span class="sidebar-badge" title="Pembayaran menunggu verifikasi"><?php echo $jml_perlu_verifikasi; ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link <?= $current_page == 'laporan-penjualan.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/laporan-penjualan.php">
            <i class="bi bi-bar-chart"></i> Laporan Penjualan
        </a>
        <a class="nav-link <?= $current_page === 'pesan-masuk.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/pesan-masuk.php">
            <i class="bi bi-envelope"></i> Pesan Masuk
            <?php if ($jml_pesan_baru) : ?><span class="sidebar-badge" aria-label="<?= $jml_pesan_baru ?> pesan baru"><?= $jml_pesan_baru ?></span><?php endif; ?>
        </a>
        <a class="nav-link <?php echo $current_page == 'user.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/admin/user.php">
            <i class="bi bi-people"></i> Kelola User
        </a>
        <hr class="text-secondary">
        <form action="<?= BASE_URL ?>/auth/logout.php" method="post">
            <?= csrf_field() ?>
            <button class="nav-link logout-menu" type="submit"><i class="bi bi-box-arrow-right"></i> Logout</button>
        </form>
    </nav>
</aside>
