<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Kelola Kategori</h1>
            <p class="text-muted mb-0">Kategori dipakai untuk mengelompokkan menu di katalog.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3"><?= $edit ? 'Ubah Kategori' : 'Tambah Kategori'; ?></h2>

                <form action="<?= BASE_URL; ?>/ownerkategori/simpan" method="POST">
                    <?= Auth::csrfField(); ?>

                    <?php if ($edit) : ?>
                        <input type="hidden" name="id" value="<?= (int) $edit['id']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama kategori</label>
                        <input type="text" class="form-control" id="nama" name="nama" maxlength="50"
                               value="<?= e($edit['nama'] ?? ''); ?>" required autofocus>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-brand" type="submit">Simpan</button>
                        <?php if ($edit) : ?>
                            <a class="btn btn-outline-secondary" href="<?= BASE_URL; ?>/ownerkategori">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3">Daftar Kategori</h2>

                <?php if (empty($daftar)) : ?>
                    <p class="text-muted mb-0">Belum ada kategori.</p>
                <?php else : ?>
                    <div class="table-responsive border rounded">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Jumlah Menu</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftar as $kat) : ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($kat['nama']); ?></td>
                                        <td><?= (int) $kat['jumlah_menu']; ?></td>
                                        <td class="text-end text-nowrap">
                                            <a class="btn btn-sm btn-outline-secondary"
                                               href="<?= BASE_URL; ?>/ownerkategori?ubah=<?= (int) $kat['id']; ?>">Ubah</a>

                                            <form class="d-inline" action="<?= BASE_URL; ?>/ownerkategori/hapus" method="POST"
                                                  data-konfirmasi="Kategori akan dihapus permanen."
                                                  data-konfirmasi-judul="Hapus kategori?"
                                                  data-konfirmasi-aksi="Ya, hapus">
                                                <?= Auth::csrfField(); ?>
                                                <input type="hidden" name="id" value="<?= (int) $kat['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit"
                                                        <?= (int) $kat['jumlah_menu'] > 0 ? 'disabled title="Masih dipakai menu"' : ''; ?>>
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
