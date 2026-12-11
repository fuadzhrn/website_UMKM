<?php
/**
 * includes/sidebar-user.php
 * Sidebar untuk halaman dashboard pelanggan.
 * Wajib di-include setelah session user aktif (lihat config/koneksi.php).
 */
if (!defined('BASE_URL')) {
    define('BASE_URL', '/nayla');
}
$current_page = basename($_SERVER['PHP_SELF']);

// Jumlah pesanan yang masih perlu dibayar (ditampilkan sebagai angka di menu)
$jml_perlu_bayar = 0;
if (isset($koneksi, $_SESSION['id_user'])) {
    $q_bayar = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM pesanan WHERE id_user = ? AND status_pesanan <> 'Dibatalkan' AND status_pembayaran IN ('Belum Bayar', 'Ditolak')");
    mysqli_stmt_bind_param($q_bayar, "i", $_SESSION['id_user']);
    mysqli_stmt_execute($q_bayar);
    $jml_perlu_bayar = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($q_bayar))['total'] ?? 0);
}
?>
<aside class="sidebar-hannasa">
    <a href="<?php echo BASE_URL; ?>/user/dashboard.php" class="sidebar-brand">
        <span class="logo-badge">
            <img src="<?php echo BASE_URL; ?>/assets/img/logo/logo.jpg" alt="Logo Hannasa">
        </span>
        Hannasa<span>.</span>
    </a>
    <nav class="nav flex-column">
        <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/user/dashboard.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a class="nav-link <?php echo $current_page == 'produk.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/user/produk.php">
            <i class="bi bi-box-seam"></i> Produk
        </a>
        <a class="nav-link <?php echo $current_page == 'keranjang.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/user/keranjang.php">
            <i class="bi bi-cart3"></i> Keranjang Belanja
        </a>
        <a class="nav-link <?php echo $current_page == 'checkout.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/user/checkout.php">
            <i class="bi bi-credit-card"></i> Checkout
        </a>
        <a class="nav-link <?php echo in_array($current_page, ['pesanan.php', 'detail-pesanan.php']) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/user/pesanan.php">
            <i class="bi bi-receipt"></i> Pesanan Saya
            <?php if ($jml_perlu_bayar > 0) : ?>
                <span class="sidebar-badge" title="Pesanan menunggu pembayaran"><?php echo $jml_perlu_bayar; ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-link <?php echo $current_page == 'profil.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>/user/profil.php">
            <i class="bi bi-person-circle"></i> Profil Saya
        </a>
        <hr class="text-secondary">
        <form action="<?= BASE_URL ?>/auth/logout.php" method="post">
            <?= csrf_field() ?>
            <button class="nav-link logout-menu" type="submit"><i class="bi bi-box-arrow-right"></i> Logout</button>
        </form>
    </nav>
</aside>
