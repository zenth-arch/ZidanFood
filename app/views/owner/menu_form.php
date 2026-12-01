<?php
$modeUbah = isset($old['id']);
$aksi = BASE_URL . '/ownermenu/' . ($modeUbah ? 'ubah/' . (int) $old['id'] : 'tambah');
?>
<main>
    <div class="owner-page-head">
        <div>
            <a class="small text-decoration-none" href="<?= BASE_URL; ?>/ownermenu">&larr; Kelola menu</a>
            <h1 class="page-title mb-1 mt-1"><?= $modeUbah ? 'Ubah Menu' : 'Tambah Menu'; ?></h1>
            <p class="text-muted mb-0">Isi data menu dan stok porsi yang tersedia.</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-xl-9">
            <?php if (!empty($error)) : ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($error as $pesan) : ?>
                            <li><?= e($pesan); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="admin-card p-4" action="<?= $aksi; ?>" method="POST" enctype="multipart/form-data">
                <?= Auth::csrfField(); ?>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="nama" class="form-label">Nama menu</label>
                        <input type="text" class="form-control" id="nama" name="nama" maxlength="150"
                               value="<?= e($old['nama']); ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="kategori_id" class="form-label">Kategori</label>
                        <select class="form-select" id="kategori_id" name="kategori_id" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($kategori as $kat) : ?>
                                <option value="<?= (int) $kat['id']; ?>"
                                    <?= (int) $old['kategori_id'] === (int) $kat['id'] ? 'selected' : ''; ?>>
                                    <?= e($kat['nama']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="harga" class="form-label">Harga (Rp)</label>
                        <input type="number" class="form-control" id="harga" name="harga" min="1"
                               value="<?= e($old['harga']); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="stok" class="form-label">Stok porsi</label>
                        <input type="number" class="form-control" id="stok" name="stok" min="0"
                               value="<?= e($old['stok']); ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"
                                  maxlength="1000"><?= e($old['deskripsi']); ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="foto" class="form-label">Foto menu</label>
                        <input type="file" class="form-control" id="foto" name="foto"
                               accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
                    </div>

                    <div class="col-md-6">
                        <?php if (!empty($old['foto'])) : ?>
                            <label class="form-label d-block">Foto saat ini</label>
                            <img class="preview-foto" src="<?= e(menu_foto_url($old['foto'])); ?>" alt="Foto menu">
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="aktif" name="aktif"
                                   value="1" <?= (int) $old['aktif'] === 1 ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="aktif">Tampilkan menu di katalog</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4 pt-3 border-top">
                    <button class="btn btn-brand" type="submit">Simpan Menu</button>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL; ?>/ownermenu">Batal</a>
                </div>
            </form>
        </div>
    </div>
</main>
