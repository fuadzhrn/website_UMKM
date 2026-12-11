<form method="get" class="card-hannasa card-static p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-sm"><label class="form-label" for="cari">Cari nama kue</label>
            <input class="form-control" type="search" id="cari" name="cari" value="<?= htmlspecialchars($kata) ?>"></div>
        <div class="col-sm-auto"><label for="urut" class="form-label">Urutkan produk</label>
            <select class="form-select" id="urut" name="urut">
                <?php foreach ($opsi_urut as $nilai => $label) : ?>
                    <option value="<?= $nilai ?>" <?= $nilai === $urutan ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select></div>
        <input type="hidden" name="kategori" value="<?= $id_kategori ?>">
        <div class="col-sm-auto"><button class="btn btn-caramel" type="submit">Terapkan</button></div>
    </div>
</form>
<nav class="mb-3" aria-label="Kategori kue">
    <?php $kategori_katalog = array_merge([['id_kategori' => 0, 'nama_kategori' => 'Semua']], $daftar_kategori->fetch_all(MYSQLI_ASSOC)); ?>
    <?php foreach ($kategori_katalog as $kat) :
        $aktif = (int) $kat['id_kategori'] === $id_kategori;
        $query_kat = http_build_query(['kategori' => $kat['id_kategori'], 'cari' => $kata, 'urut' => $urutan]);
    ?>
        <a class="btn btn-sm <?= $aktif ? 'btn-caramel' : 'btn-outline-caramel' ?> me-2 mb-2" <?= $aktif ? 'aria-current="page"' : '' ?> href="?<?= htmlspecialchars($query_kat) ?>"><?= htmlspecialchars($kat['nama_kategori']) ?></a>
    <?php endforeach; ?>
</nav>
