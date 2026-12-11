<?php
require_once __DIR__ . '/../config/koneksi.php';

$page_title = "Produk";

require __DIR__ . '/../includes/katalog.php';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Daftar Produk</h1>
        <p class="mb-0">Temukan Bika Ambon &amp; Cake favorit Anda</p>
    </div>
</div>

<section class="py-5">
    <div class="container">

        <!-- Filter Kategori -->
        <?php include __DIR__ . '/../includes/filter-katalog.php'; ?>

        <div class="row g-4">
            <?php if ($result && mysqli_num_rows($result) > 0) : ?>
                <?php while ($produk = mysqli_fetch_assoc($result)) : ?>
                    <div class="col-lg-3 col-md-6">
                        <div class="card card-hannasa">
                            <img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars($produk['gambar']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>" onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>/assets/img/produk/placeholder.jpg'">
                            <div class="card-body">
                                <span class="badge badge-kategori mb-2"><?php echo htmlspecialchars($produk['nama_kategori'] ?? '-'); ?></span>
                                <?php if ($produk['status'] != 'tersedia' || $produk['stok'] < 1) : ?>
                                    <span class="badge bg-secondary mb-2">Stok Habis</span>
                                <?php endif; ?>
                                <h5 class="card-title"><?php echo htmlspecialchars($produk['nama_produk']); ?></h5>
                                <p class="card-text text-muted small">
                                    <?php echo htmlspecialchars(preg_replace('/^(.{67}).{4,}$/us', '$1...', $produk['deskripsi'] ?? '')); ?>
                                </p>
                                <p class="product-price mb-2">Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?></p>
                                <a href="<?php echo BASE_URL; ?>/public/detail-produk.php?id=<?php echo $produk['id_produk']; ?>" class="btn btn-outline-caramel w-100">Lihat Detail</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else : ?>
                <div class="col-12 text-center text-muted py-5">
                    <i class="bi bi-box-seam fs-1 d-block mb-2"></i>
                    Kue tidak ditemukan. <a href="produk.php" class="btn btn-sm btn-outline-caramel ms-2">Hapus filter</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
