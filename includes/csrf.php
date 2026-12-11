<?php
function csrf_field()
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

function csrf_valid()
{
    $token = $_POST['csrf_token'] ?? null;
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Halaman pemulihan ditentukan oleh pemanggil di dalam aplikasi. */
function wajib_post_csrf($kembali, $label)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
    } elseif (csrf_valid()) {
        return;
    } else {
        http_response_code(403);
    }
    $page_title = 'Buka kembali formulir';
    require __DIR__ . '/header.php';
    ?>
    <main class="container py-5">
        <section class="card-hannasa card-static p-4 mx-auto" style="max-width:36rem">
            <h1 class="h4">Buka kembali formulir</h1>
            <p>Formulir perlu dibuka kembali sebelum Anda melanjutkan. Perubahan belum disimpan.</p>
            <a class="btn btn-caramel" href="<?= htmlspecialchars(BASE_URL . $kembali) ?>"><?= htmlspecialchars($label) ?></a>
        </section>
    </main>
    </body></html>
    <?php
    exit;
}
