<?php
require_once __DIR__ . '/../config/koneksi.php';
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/auth/login-admin.php');
    exit;
}
$page_title = 'Pesan Masuk';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pesan = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post_csrf('/admin/pesan-masuk.php', 'Buka kembali pesan masuk');
    $id = (int) filter_input(INPUT_POST, 'id_pesan', FILTER_VALIDATE_INT);
    $stmt = $koneksi->prepare('UPDATE pesan_kontak SET dibaca = NOW() WHERE id_pesan = ? AND dibaca IS NULL');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: ' . BASE_URL . '/admin/pesan-masuk.php?id=' . $id, true, 303);
    exit;
}
if (isset($_GET['id'])) {
    $stmt = $koneksi->prepare('SELECT nama, email, pesan, diterima FROM pesan_kontak WHERE id_pesan = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $pesan = $stmt->get_result()->fetch_assoc();
    if (!$pesan) {
        http_response_code(404);
    }
} else {
    $daftar = $koneksi->query('SELECT id_pesan, nama, LEFT(pesan, 100) AS cuplikan, diterima, dibaca
        FROM pesan_kontak ORDER BY diterima DESC, id_pesan DESC');
}
include __DIR__ . '/../includes/header.php';
?>
<div class="dashboard-wrapper">
    <?php include __DIR__ . '/../includes/sidebar-admin.php'; ?>
    <main class="main-content">
        <div class="topbar-hannasa">
            <h1 class="h5 mb-0">Pesan Masuk</h1>
            <button class="btn btn-outline-caramel d-md-none" id="sidebarToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button>
        </div>
        <section class="card-hannasa card-static p-4">
            <?php if (isset($_GET['id'])) : ?>
                <a class="btn btn-sm btn-outline-caramel mb-3" href="pesan-masuk.php">Kembali ke pesan masuk</a>
                <?php if ($pesan) : ?>
                    <h2 class="h5 text-break"><?= htmlspecialchars($pesan['nama']) ?></h2>
                    <p class="text-muted text-break"><?= htmlspecialchars($pesan['email']) ?> · <?= tanggal_indo($pesan['diterima']) ?> WIB</p>
                    <p class="text-break"><?= nl2br(htmlspecialchars($pesan['pesan'])) ?></p>
                    <a class="btn btn-caramel" href="mailto:<?= htmlspecialchars(str_replace('%40', '@', rawurlencode($pesan['email']))) ?>">Balas via Email</a>
                <?php else : ?><p>Pesan tidak ditemukan.</p><?php endif; ?>
            <?php elseif (!$daftar->num_rows) : ?>
                <p class="text-muted mb-0">Belum ada pesan dari halaman Kontak.</p>
            <?php else : ?>
                <div class="table-responsive"><table class="table table-hannasa align-middle daftar-pesan">
                    <thead><tr><th>Pengirim</th><th>Cuplikan pesan</th><th>Diterima</th><th>Status</th></tr></thead>
                    <tbody><?php while ($baris = $daftar->fetch_assoc()) : ?>
                        <tr class="<?= $baris['dibaca'] === null ? 'fw-semibold' : '' ?>">
                            <td>
                                <form method="post" action="pesan-masuk.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_pesan" value="<?= (int) $baris['id_pesan'] ?>">
                                    <button type="submit" class="pengirim-pesan"><?= htmlspecialchars($baris['nama']) ?></button>
                                </form>
                            </td>
                            <td class="text-break"><?= htmlspecialchars($baris['cuplikan']) ?></td>
                            <td><?= tanggal_indo($baris['diterima']) ?></td>
                            <td><?= $baris['dibaca'] === null ? '<span class="badge badge-gold">Baru</span>' : 'Dibaca' ?></td>
                        </tr>
                    <?php endwhile; ?></tbody>
                </table></div>
            <?php endif; ?>
        </section>
    </main>
</div>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body></html>
