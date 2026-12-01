<?php
$infoStok = stok_info($menu['stok']);
$bisaPesan = Auth::isPelanggan() && (int) $menu['stok'] > 0;
$queryTambahan = [];
$baseUrl = BASE_URL . '/menu/detail/' . (int) $menu['id'];
$labelItem = 'ulasan';
?>
<main class="container page-shell">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= BASE_URL; ?>">Katalog</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL; ?>?kategori=<?= (int) $menu['kategori_id']; ?>"><?= e($menu['kategori']); ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($menu['nama']); ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-5">
            <img class="detail-img" src="<?= e(menu_foto_url($menu['foto'])); ?>" alt="<?= e($menu['nama']); ?>">
        </div>

        <div class="col-lg-7">
            <div class="admin-card p-4">
                <span class="badge text-bg-light border mb-2"><?= e($menu['kategori']); ?></span>
                <h1 class="h2 fw-bold mb-2"><?= e($menu['nama']); ?></h1>

                <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                    <span class="rating-line">
                        <?php if ((int) $menu['rating_jumlah'] > 0) : ?>
                            <?= bintang($menu['rating_rata']); ?>
                            <small><?= e($menu['rating_rata']); ?> dari <?= (int) $menu['rating_jumlah']; ?> ulasan</small>
                        <?php else : ?>
                            <small>Belum ada ulasan</small>
                        <?php endif; ?>
                    </span>
                    <span class="badge text-bg-<?= $infoStok['kelas']; ?>"><?= e($infoStok['label']); ?></span>
                </div>

                <div class="detail-price mb-3"><?= rupiah($menu['harga']); ?></div>

                <p class="text-muted"><?= nl2br(e($menu['deskripsi'] ?? 'Belum ada deskripsi.')); ?></p>

                <?php if ($bisaPesan) : ?>
                    <form action="<?= BASE_URL; ?>/keranjang/tambah" method="POST" class="border-top pt-3 mt-3">
                        <?= Auth::csrfField(); ?>
                        <input type="hidden" name="menu_id" value="<?= (int) $menu['id']; ?>">

                        <div class="row g-3">
                            <div class="col-sm-4">
                                <label class="form-label" for="qty">Jumlah porsi</label>
                                <input type="number" class="form-control qty-menu" id="qty" name="qty"
                                       value="1" min="1" max="<?= (int) $menu['stok']; ?>" required>
                            </div>
                            <div class="col-sm-8">
                                <label class="form-label" for="catatan">Catatan (opsional)</label>
                                <input type="text" class="form-control" id="catatan" name="catatan" maxlength="255"
                                       placeholder="Contoh: tanpa pedas, nasi setengah">
                            </div>
                        </div>

                        <?php if (!empty($topping)) : ?>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold">Topping / condiment</span>
                                    <small class="text-muted">Centang lalu tentukan jumlahnya</small>
                                </div>

                                <div class="d-grid gap-2">
                                    <?php foreach ($topping as $t) : ?>
                                        <?php $stokTopping = (int) $t['stok']; ?>
                                        <div class="topping-row <?= $stokTopping <= 0 ? 'opacity-50' : ''; ?>">
                                            <div class="form-check">
                                                <input class="form-check-input topping-check" type="checkbox"
                                                       id="topping-<?= (int) $t['id']; ?>"
                                                       data-target="qty-<?= (int) $t['id']; ?>"
                                                       <?= $stokTopping <= 0 ? 'disabled' : ''; ?>>
                                                <label class="form-check-label" for="topping-<?= (int) $t['id']; ?>">
                                                    <strong><?= e($t['nama']); ?></strong>
                                                    <span class="text-muted">+ <?= rupiah($t['harga']); ?></span>
                                                    <small class="d-block text-muted">
                                                        <?= $stokTopping > 0 ? 'Stok ' . $stokTopping : 'Stok habis'; ?>
                                                    </small>
                                                </label>
                                            </div>
                                            <input type="number" class="form-control form-control-sm qty-topping"
                                                   name="topping[<?= (int) $t['id']; ?>]"
                                                   id="qty-<?= (int) $t['id']; ?>"
                                                   value="1" min="1" max="<?= max(1, $stokTopping); ?>" disabled>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-brand w-100 mt-3">Tambah ke Keranjang</button>
                    </form>

                    <script>
                        document.querySelectorAll('.topping-check').forEach(function (cb) {
                            var qty = document.getElementById(cb.dataset.target);
                            if (!qty) return;
                            cb.addEventListener('change', function () {
                                qty.disabled = !cb.checked;
                                if (cb.checked && Number(qty.value) < 1) qty.value = 1;
                            });
                        });
                    </script>
                <?php elseif (!Auth::check()) : ?>
                    <div class="alert alert-warning mt-3 mb-0">
                        <a href="<?= BASE_URL; ?>/akun/login" class="alert-link">Masuk</a> atau
                        <a href="<?= BASE_URL; ?>/akun/register" class="alert-link">daftar</a> untuk memesan menu ini.
                    </div>
                <?php elseif (Auth::isOwner()) : ?>
                    <div class="alert alert-info mt-3 mb-0">Kamu sedang login sebagai owner. Logout untuk memesan sebagai pelanggan.</div>
                <?php else : ?>
                    <div class="alert alert-secondary mt-3 mb-0">Menu ini sedang habis. Silakan pilih menu lain.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <section class="mt-4">
        <div class="section-heading">
            <h2>Ulasan Pelanggan</h2>
            <span class="text-muted small"><?= $total; ?> ulasan</span>
        </div>

        <div class="admin-card p-4">
            <?php if (empty($ulasan)) : ?>
                <p class="text-muted mb-0">Belum ada ulasan untuk menu ini. Ulasan bisa diberikan setelah pesanan diterima.</p>
            <?php else : ?>
                <?php foreach ($ulasan as $u) : ?>
                    <div class="review-item">
                        <div class="d-flex justify-content-between gap-2 flex-wrap">
                            <span class="review-name"><?= e($u['nama_pelanggan']); ?></span>
                            <span class="review-date"><?= e(tanggal_waktu_id($u['created_at'])); ?></span>
                        </div>
                        <div class="stars"><?= bintang($u['bintang']); ?></div>
                        <?php if (!empty($u['komentar'])) : ?>
                            <p class="mb-0 mt-1"><?= nl2br(e($u['komentar'])); ?></p>
                        <?php else : ?>
                            <p class="text-muted mb-0 mt-1">Tanpa komentar.</p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php require __DIR__ . '/../templates/pagination.php'; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
