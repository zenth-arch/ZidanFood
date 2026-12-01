<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Kelola Topping</h1>
            <p class="text-muted mb-0">Topping tersedia untuk semua menu. Atur harga dan stoknya.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3"><?= $edit ? 'Ubah Topping' : 'Tambah Topping'; ?></h2>

                <form action="<?= BASE_URL; ?>/ownertopping/simpan" method="POST">
                    <?= Auth::csrfField(); ?>

                    <?php if ($edit) : ?>
                        <input type="hidden" name="id" value="<?= (int) $edit['id']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama topping</label>
                        <input type="text" class="form-control" id="nama" name="nama" maxlength="100"
                               value="<?= e($edit['nama'] ?? ''); ?>" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="harga" class="form-label">Harga (Rp)</label>
                        <input type="number" class="form-control" id="harga" name="harga" min="0"
                               value="<?= e($edit['harga'] ?? 0); ?>" required>
                        <div class="form-text">Isi 0 bila gratis.</div>
                    </div>

                    <div class="mb-3">
                        <label for="stok" class="form-label">Stok</label>
                        <input type="number" class="form-control" id="stok" name="stok" min="0"
                               value="<?= e($edit['stok'] ?? 0); ?>" required>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"
                               <?= !$edit || (int) $edit['aktif'] === 1 ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="aktif">Tampilkan di pilihan pelanggan</label>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-brand" type="submit">Simpan</button>
                        <?php if ($edit) : ?>
                            <a class="btn btn-outline-secondary" href="<?= BASE_URL; ?>/ownertopping">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3">Daftar Topping</h2>

                <?php if (empty($daftar)) : ?>
                    <p class="text-muted mb-0">Belum ada topping.</p>
                <?php else : ?>
                    <div class="table-responsive border rounded">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftar as $t) : ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($t['nama']); ?></td>
                                        <td><?= rupiah($t['harga']); ?></td>
                                        <td><?= (int) $t['stok']; ?></td>
                                        <td>
                                            <?php if ((int) $t['aktif'] === 1) : ?>
                                                <span class="badge text-bg-success">Aktif</span>
                                            <?php else : ?>
                                                <span class="badge text-bg-secondary">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a class="btn btn-sm btn-outline-secondary"
                                               href="<?= BASE_URL; ?>/ownertopping?ubah=<?= (int) $t['id']; ?>">Ubah</a>

                                            <form class="d-inline" action="<?= BASE_URL; ?>/ownertopping/aktif" method="POST">
                                                <?= Auth::csrfField(); ?>
                                                <input type="hidden" name="id" value="<?= (int) $t['id']; ?>">
                                                <button class="btn btn-sm btn-outline-brand" type="submit">
                                                    <?= (int) $t['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                                </button>
                                            </form>

                                            <form class="d-inline" action="<?= BASE_URL; ?>/ownertopping/hapus" method="POST"
                                                  data-konfirmasi="Topping akan dihapus permanen. Riwayat pesanan lama tetap tersimpan."
                                                  data-konfirmasi-judul="Hapus topping?"
                                                  data-konfirmasi-aksi="Ya, hapus">
                                                <?= Auth::csrfField(); ?>
                                                <input type="hidden" name="id" value="<?= (int) $t['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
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
