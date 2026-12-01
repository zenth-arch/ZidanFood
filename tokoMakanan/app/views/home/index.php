<?php
$queryTambahan = [];

if ($keyword !== '') {
    $queryTambahan['cari'] = $keyword;
}

if ($kategoriId > 0) {
    $queryTambahan['kategori'] = $kategoriId;
}
?>
<main class="container page-shell">
    <section class="hero">
        <h1>Lapar? Pesan sekarang, kami masak.</h1>
        <p>Pilih makanan favoritmu, tambahkan topping, tentukan cara bayar, lalu pantau status masakan sampai diantar.</p>

        <form class="hero-search" action="<?= BASE_URL; ?>" method="GET" role="search">
            <input type="search" class="form-control" name="cari" placeholder="Cari nasi goreng, ayam, minuman..."
                   aria-label="Cari makanan" value="<?= e($keyword); ?>">
            <button class="btn btn-brand btn-cari" type="submit" aria-label="Cari" title="Cari">
                <?= ikon_cari(); ?>
            </button>
        </form>

        <div class="hero-badges">
            <span>✅ Status pesanan otomatis</span>
            <span>💳 COD, QRIS, e-wallet, transfer</span>
            <span>🥗 Topping bisa dipilih</span>
        </div>
    </section>

    <div class="category-chips">
        <a class="category-chip <?= $kategoriId === 0 ? 'aktif' : ''; ?>" href="<?= BASE_URL; ?>">Semua</a>
        <?php foreach ($kategori as $kat) : ?>
            <a class="category-chip <?= $kategoriId === (int) $kat['id'] ? 'aktif' : ''; ?>"
               href="<?= BASE_URL; ?>?kategori=<?= (int) $kat['id']; ?>">
                <?= e($kat['nama']); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="section-heading">
        <h2><?= $keyword !== '' ? 'Hasil Pencarian' : 'Menu Pilihan'; ?></h2>
        <span class="text-muted small"><?= $total; ?> menu</span>
    </div>

    <?php if ($keyword !== '') : ?>
        <div class="alert alert-light border d-flex flex-wrap align-items-center gap-2">
            <span>Hasil untuk <strong>"<?= e($keyword); ?>"</strong>.</span>
            <a class="btn btn-sm btn-outline-brand ms-auto" href="<?= BASE_URL; ?>">Reset pencarian</a>
        </div>
    <?php endif; ?>

    <?php if (empty($menu)) : ?>
        <div class="admin-card p-5 text-center">
            <div class="display-6 mb-2">🍽️</div>
            <h3 class="h5 mb-2">Menu tidak ditemukan</h3>
            <p class="text-muted mb-3">
                <?= $keyword !== '' ? 'Coba kata kunci lain atau lihat semua menu.' : 'Belum ada menu yang dijual.'; ?>
            </p>
            <?php if ($keyword !== '' || $kategoriId > 0) : ?>
                <a class="btn btn-brand btn-sm" href="<?= BASE_URL; ?>">Lihat Semua Menu</a>
            <?php endif; ?>
        </div>
    <?php else : ?>
        <div class="row food-grid row-cols-2 row-cols-md-3 row-cols-xl-4">
            <?php foreach ($menu as $m) : ?>
                <?php $infoStok = stok_info($m['stok']); ?>
                <div class="col">
                    <article class="food-card">
                        <a class="food-img-wrap" href="<?= BASE_URL; ?>/menu/detail/<?= (int) $m['id']; ?>">
                            <img class="food-img" src="<?= e(menu_foto_url($m['foto'])); ?>"
                                 alt="<?= e($m['nama']); ?>" loading="lazy">
                        </a>
                        <div class="food-body">
                            <span class="food-category"><?= e($m['kategori']); ?></span>
                            <h3 class="food-title">
                                <a href="<?= BASE_URL; ?>/menu/detail/<?= (int) $m['id']; ?>"><?= e($m['nama']); ?></a>
                            </h3>
                            <p class="food-desc"><?= e(potong_teks($m['deskripsi'] ?? '', 70)); ?></p>

                            <div class="rating-line">
                                <?php if ((int) $m['rating_jumlah'] > 0) : ?>
                                    <?= bintang($m['rating_rata']); ?>
                                    <small><?= e($m['rating_rata']); ?> (<?= (int) $m['rating_jumlah']; ?>)</small>
                                <?php else : ?>
                                    <small>Belum ada ulasan</small>
                                <?php endif; ?>
                            </div>

                            <div class="food-meta">
                                <span class="food-price"><?= rupiah($m['harga']); ?></span>
                                <span class="badge text-bg-<?= $infoStok['kelas']; ?>"><?= e($infoStok['label']); ?></span>
                            </div>

                            <a class="btn btn-outline-brand btn-sm w-100 mt-2"
                               href="<?= BASE_URL; ?>/menu/detail/<?= (int) $m['id']; ?>">
                                Lihat &amp; Pesan
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <?php
        $baseUrl = BASE_URL . '/';
        $labelItem = 'menu';
        require __DIR__ . '/../templates/pagination.php';
        ?>
    <?php endif; ?>
</main>
