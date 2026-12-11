<?php
require_once __DIR__ . '/../config/koneksi.php';

require_once __DIR__ . '/../includes/kontak-toko.php';

$id_produk = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$query = "SELECT p.*, k.nama_kategori FROM produk p
          LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
          WHERE p.id_produk = $id_produk";
$result = mysqli_query($koneksi, $query);
$produk = $result ? mysqli_fetch_assoc($result) : null;

$ulasan = [];
if ($produk) {
    $stmt = $koneksi->prepare("SELECT u.bintang, u.komentar, u.diperbarui,
        SUBSTRING_INDEX(TRIM(pembeli.nama), ' ', 1) AS pembeli
        FROM ulasan u JOIN users pembeli ON pembeli.id_user = u.id_user
        WHERE u.id_produk = ? ORDER BY u.diperbarui DESC, u.id_user");
    $stmt->bind_param('i', $id_produk);
    $stmt->execute();
    $ulasan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $jumlah_ulasan = count($ulasan);
    $rata_bintang = $jumlah_ulasan ? array_sum(array_column($ulasan, 'bintang')) / $jumlah_ulasan : 0;
}

$page_title = $produk ? $produk['nama_produk'] : "Produk Tidak Ditemukan";

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="page-banner">
    <div class="container">
        <h1><?php echo $produk ? htmlspecialchars($produk['nama_produk']) : 'Produk Tidak Ditemukan'; ?></h1>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <?php if ($produk) : ?>
            <div class="row g-4 align-items-start">
                <div class="col-lg-6">
                    <div class="card-hannasa p-2">
                        <img src="<?php echo BASE_URL; ?>/<?php echo htmlspecialchars($produk['gambar']); ?>" class="img-fluid rounded w-100" style="object-fit:cover; max-height:420px;" alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>" onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>/assets/img/produk/placeholder.jpg'">
                    </div>
                </div>
                <div class="col-lg-6">
                    <span class="badge badge-kategori mb-2"><?php echo htmlspecialchars($produk['nama_kategori'] ?? '-'); ?></span>
                    <h2 class="fw-bold"><?php echo htmlspecialchars($produk['nama_produk']); ?></h2>
                    <a class="ringkasan-bintang" href="#ulasan">
                        <?php if ($jumlah_ulasan) : ?><span aria-hidden="true">★</span> <?= number_format($rata_bintang, 1, ',', '.') ?> dari 5 · <?= $jumlah_ulasan ?> ulasan
                        <?php else : ?>Belum ada ulasan<?php endif; ?>
                    </a>
                    <p class="product-price fs-3"><strong>Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?></strong></p>

                    <ul class="list-unstyled mb-4">
                        <li class="mb-2"><i class="bi bi-box-seam me-2 text-secondary"></i> Stok: <strong><?php echo (int) $produk['stok']; ?></strong></li>
                        <li class="mb-2"><i class="bi bi-tag me-2 text-secondary"></i> Kategori: <strong><?php echo htmlspecialchars($produk['nama_kategori'] ?? '-'); ?></strong></li>
                        <li class="mb-2">
                            <i class="bi bi-check-circle me-2 text-secondary"></i> Status:
                            <strong><?php echo $produk['status'] == 'tersedia' ? 'Tersedia' : 'Habis'; ?></strong>
                        </li>
                    </ul>

                    <h5>Deskripsi</h5>
                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($produk['deskripsi'] ?? '')); ?></p>

                    <div class="d-grid d-sm-flex flex-wrap gap-2">
                    <?php if (isset($_SESSION['id_user']) && $_SESSION['role'] == 'user') : ?>
                        <a href="<?php echo BASE_URL; ?>/user/produk.php?kategori=<?php echo (int) $produk['id_kategori']; ?>" class="btn btn-caramel btn-lg mt-2">
                            <i class="bi bi-cart-plus me-1"></i> Beli Sekarang
                        </a>
                    <?php elseif (!isset($_SESSION['id_user'])) : ?>
                        <a href="<?php echo BASE_URL; ?>/auth/login-user.php" class="btn btn-caramel btn-lg mt-2">
                            <i class="bi bi-cart-plus me-1"></i> Login untuk Beli
                        </a>
                    <?php endif; ?>
                    <a class="btn btn-outline-caramel btn-lg mt-2" href="<?= htmlspecialchars(tautan_whatsapp('Halo Hannasa, saya ingin bertanya tentang ' . $produk['nama_produk'] . '.')) ?>"><i class="bi bi-whatsapp text-success me-1"></i>Tanya via WhatsApp</a>
                    </div>
                    <a href="<?= BASE_URL ?>/public/produk.php" class="d-inline-block mt-3">Kembali ke Produk</a>
                </div>
            </div>
            <section id="ulasan" class="card-hannasa card-static p-4 mt-4">
                <h2 class="h5">Ulasan Pembeli</h2>
                <?php if (!$ulasan) : ?><p class="text-muted mb-0">Belum ada ulasan untuk kue ini.</p><?php endif; ?>
                <?php foreach ($ulasan as $entri) : ?>
                    <article class="border-top pt-3 mt-3">
                        <div class="d-flex flex-wrap gap-2 align-items-baseline">
                            <strong><?= htmlspecialchars($entri['pembeli']) ?></strong>
                            <span class="nilai-bintang" aria-label="<?= (int) $entri['bintang'] ?> dari 5 bintang"><span aria-hidden="true"><?= str_repeat('★', (int) $entri['bintang']) . str_repeat('☆', 5 - (int) $entri['bintang']) ?></span></span>
                            <small class="text-muted"><?= tanggal_indo($entri['diperbarui'], false) ?></small>
                        </div>
                        <?php if ($entri['komentar'] !== '') : ?><p class="text-break mt-1 mb-0"><?= nl2br(htmlspecialchars($entri['komentar'])) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php else : ?>
            <div class="text-center text-muted py-5">
                <i class="bi bi-exclamation-circle fs-1 d-block mb-2"></i>
                Produk tidak ditemukan.
                <br>
                <a href="<?php echo BASE_URL; ?>/public/produk.php" class="btn btn-outline-caramel mt-3">Kembali ke Produk</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
