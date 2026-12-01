<?php
$queryTambahan = [];

if ($keyword !== '') {
    $queryTambahan['cari'] = $keyword;
}

if ($kategoriId > 0) {
    $queryTambahan['kategori'] = $kategoriId;
}

if ($status !== '') {
    $queryTambahan['status'] = $status;
}

$baseUrl = BASE_URL . '/ownermenu';
$labelItem = 'menu';
?>
<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Kelola Menu</h1>
            <p class="text-muted mb-0">Atur menu, harga, stok, foto, dan status jual.</p>
        </div>
        <a class="btn btn-brand" href="<?= BASE_URL; ?>/ownermenu/tambah">+ Tambah Menu</a>
    </div>

    <div class="admin-card p-3 p-md-4">
        <form class="row g-2 mb-3" action="<?= BASE_URL; ?>/ownermenu" method="GET">
            <div class="col-md-4">
                <input type="search" class="form-control" name="cari" placeholder="Cari nama menu..."
                       value="<?= e($keyword); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="kategori">
                    <option value="0">Semua kategori</option>
                    <?php foreach ($kategori as $kat) : ?>
                        <option value="<?= (int) $kat['id']; ?>" <?= $kategoriId === (int) $kat['id'] ? 'selected' : ''; ?>>
                            <?= e($kat['nama']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">Semua status</option>
                    <option value="aktif" <?= $status === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                    <option value="habis" <?= $status === 'habis' ? 'selected' : ''; ?>>Stok habis</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-brand" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL; ?>/ownermenu">Reset</a>
            </div>
        </form>

        <?php if (empty($daftar)) : ?>
            <div class="alert alert-light border mb-0">
                <?= $keyword !== '' || $kategoriId > 0 || $status !== ''
                    ? 'Tidak ada menu yang cocok dengan filter.'
                    : 'Belum ada menu. Tambahkan menu pertama.'; ?>
            </div>
        <?php else : ?>
            <div class="table-responsive border rounded">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $m) : ?>
                            <?php $info = stok_info($m['stok']); ?>
                            <tr>
                                <td>
                                    <img class="thumb-menu" src="<?= e(menu_foto_url($m['foto'])); ?>"
                                         alt="<?= e($m['nama']); ?>">
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= e($m['nama']); ?></div>
                                    <div class="small text-muted"><?= e(potong_teks($m['deskripsi'] ?? '', 45)); ?></div>
                                </td>
                                <td><?= e($m['kategori']); ?></td>
                                <td><?= rupiah($m['harga']); ?></td>
                                <td>
                                    <span class="badge text-bg-<?= $info['kelas']; ?>"><?= e($info['label']); ?></span>
                                </td>
                                <td>
                                    <?php if ((int) $m['aktif'] === 1) : ?>
                                        <span class="badge text-bg-success">Aktif</span>
                                    <?php else : ?>
                                        <span class="badge text-bg-secondary">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-secondary"
                                       href="<?= BASE_URL; ?>/ownermenu/ubah/<?= (int) $m['id']; ?>">Ubah</a>

                                    <form class="d-inline" action="<?= BASE_URL; ?>/ownermenu/aktif" method="POST">
                                        <?= Auth::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?= (int) $m['id']; ?>">
                                        <button class="btn btn-sm btn-outline-brand" type="submit">
                                            <?= (int) $m['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                        </button>
                                    </form>

                                    <form class="d-inline" action="<?= BASE_URL; ?>/ownermenu/hapus" method="POST"
                                          data-konfirmasi="Menu akan dihapus permanen. Menu yang sudah punya riwayat pesanan tidak bisa dihapus."
                                          data-konfirmasi-judul="Hapus menu?"
                                          data-konfirmasi-aksi="Ya, hapus">
                                        <?= Auth::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?= (int) $m['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php require __DIR__ . '/../templates/pagination.php'; ?>
        <?php endif; ?>
    </div>
</main>
