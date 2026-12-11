<?php
require_once __DIR__ . '/../includes/kontak-toko.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$page_title = 'Kontak';
$pesan_sukses = $_SESSION['kontak_sukses'] ?? '';
unset($_SESSION['kontak_sukses']);
$_SESSION['token_kontak'] ??= bin2hex(random_bytes(32));
$nama = $email = $pesan = $galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = is_string($_POST['nama'] ?? null) ? trim($_POST['nama']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $pesan = is_string($_POST['pesan'] ?? null) ? trim($_POST['pesan']) : '';
    if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['token_kontak'], $_POST['token'])) {
        $galat = 'Formulir sudah kedaluwarsa. Periksa isinya lalu kirim kembali.';
    } elseif (!preg_match('/^.{1,100}$/usD', $nama) || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 254 || !preg_match('/^.{1,4000}$/usD', $pesan)) {
        $galat = 'Isi nama, email yang valid, dan pesan hingga 4.000 karakter.';
    } else {
        try {
            require_once __DIR__ . '/../config/koneksi.php';
            $stmt = $koneksi->prepare('INSERT INTO pesan_kontak (nama, email, pesan) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $nama, $email, $pesan);
            if (!$stmt->execute()) {
                throw new RuntimeException('Penyimpanan gagal.');
            }
            $_SESSION['kontak_sukses'] = 'Pesan Anda sudah terkirim ke Hannasa.';
            unset($_SESSION['token_kontak']);
            header('Location: ' . BASE_URL . '/public/kontak.php', true, 303);
            exit;
        } catch (Throwable $error) {
            $galat = 'Pesan belum tersimpan. Silakan coba lagi.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Kontak Kami</h1>
        <p class="mb-0">Kami siap membantu pertanyaan dan pemesanan Anda</p>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card-hannasa p-4 h-100">
                    <h5 class="mb-3">Informasi Kontak</h5>
                    <ul class="list-unstyled">
                        <li class="mb-3"><i class="bi bi-whatsapp me-2 text-success"></i> <a href="<?= tautan_whatsapp() ?>"><?= NOMOR_TOKO ?></a></li>
                        <li class="mb-3"><i class="bi bi-envelope me-2 text-secondary"></i> info@hannasa.com</li>
                        <li class="mb-3"><i class="bi bi-geo-alt me-2 text-secondary"></i> Jl. Pandawa Desa karang Rejo Psr 2, Stabat, Sumatera Utara, Indonesia</li>
                        <li class="mb-3"><i class="bi bi-clock me-2 text-secondary"></i> Senin - Minggu, 08.00 - 20.00 WIB</li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card-hannasa p-4">
                    <h5 class="mb-3">Kirim Pesan</h5>

                    <?php if ($pesan_sukses) : ?>
                        <div class="alert alert-success alert-auto-close"><?php echo htmlspecialchars($pesan_sukses); ?></div>
                    <?php endif; ?>

                    <?php if ($galat) : ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($galat) ?></p><?php endif; ?>
                    <form method="POST" action="">
                        <input type="hidden" name="token" value="<?= $_SESSION['token_kontak'] ?>">
                        <div class="mb-3">
                            <label for="nama" class="form-label">Nama</label>
                            <input type="text" class="form-control" id="nama" name="nama" maxlength="100" value="<?= htmlspecialchars($nama) ?>" placeholder="Nama Anda" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="254" value="<?= htmlspecialchars($email) ?>" placeholder="email@anda.com" required>
                        </div>
                        <div class="mb-3">
                            <label for="pesan" class="form-label">Pesan</label>
                            <textarea class="form-control" id="pesan" name="pesan" rows="4" maxlength="4000" placeholder="Tulis pesan Anda di sini..." required><?= htmlspecialchars($pesan) ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-caramel">Kirim Pesan</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Peta Lokasi -->
        <div class="row mt-5">
            <div class="col-12">
                <h5 class="mb-3"><i class="bi bi-geo-alt-fill me-2" style="color:var(--color-caramel);"></i>Lokasi Kami</h5>
                <div class="card-hannasa p-0 overflow-hidden">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3981.4574725593243!2d98.50438!3d3.7098991!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3036d512c8febed1%3A0xcb864a9b53ac070!2sHannasa%20Bika%20Ambon%20%26%20Cake!5e0!3m2!1sid!2sid!4v1782704436015!5m2!1sid!2sid"
                        width="100%"
                        height="420"
                        style="border:0; display:block;"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        title="Lokasi Hannasa Bika Ambon & Cake">
                    </iframe>
                </div>
                <p class="text-muted mt-2 small"><i class="bi bi-info-circle me-1"></i>Jl. Pandawa Desa Karang Rejo Psr 2, Stabat, Sumatera Utara, Indonesia</p>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
