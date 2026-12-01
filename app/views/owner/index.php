<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Dashboard</h1>
            <p class="text-muted mb-0">Ringkasan toko hari ini, <?= e(tanggal_id(date('Y-m-d'))); ?>.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-brand btn-sm d-inline-flex align-items-center gap-1"
               href="<?= BASE_URL; ?>/ownermenu/tambah"><?= ikon('tambah', 15); ?>Tambah Menu</a>
            <a class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
               href="<?= BASE_URL; ?>/ownerpesanan"><?= ikon('pesanan', 15); ?>Pesanan Masuk</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-head">
                    <div class="stat-label">Pesanan Hari Ini</div>
                    <span class="stat-icon stat-icon-brand"><?= ikon('pesanan'); ?></span>
                </div>
                <div class="stat-value"><?= (int) $statistik['pesanan_hari_ini']; ?></div>
                <div class="stat-hint">Semua pesanan yang dibuat hari ini</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-head">
                    <div class="stat-label">Pendapatan Lunas</div>
                    <span class="stat-icon stat-icon-success"><?= ikon('dompet'); ?></span>
                </div>
                <div class="stat-value"><?= rupiah($statistik['pendapatan_hari_ini']); ?></div>
                <div class="stat-hint">Pesanan lunas hari ini</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-head">
                    <div class="stat-label">Menunggu Konfirmasi</div>
                    <span class="stat-icon stat-icon-warning"><?= ikon('jam'); ?></span>
                </div>
                <div class="stat-value"><?= (int) $statistik['menunggu_konfirmasi']; ?></div>
                <div class="stat-hint">
                    <a href="<?= BASE_URL; ?>/ownerpesanan?status=menunggu_konfirmasi">Lihat pesanan</a>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-head">
                    <div class="stat-label">Menunggu Verifikasi</div>
                    <span class="stat-icon stat-icon-info"><?= ikon('verifikasi'); ?></span>
                </div>
                <div class="stat-value"><?= (int) $statistik['menunggu_verifikasi']; ?></div>
                <div class="stat-hint">
                    <a href="<?= BASE_URL; ?>/ownerpesanan?bayar=menunggu_verifikasi">Cek bukti bayar</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-head">
                    <div class="stat-label">Menu</div>
                    <span class="stat-icon stat-icon-netral"><?= ikon('menu'); ?></span>
                </div>
                <div class="stat-value"><?= (int) $ringkasan['total']; ?></div>
                <div class="stat-hint">
                    <?= (int) $ringkasan['aktif']; ?> aktif &middot; <?= (int) $ringkasan['habis']; ?> stok habis
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-head">
                    <div class="stat-label">Topping</div>
                    <span class="stat-icon stat-icon-netral"><?= ikon('topping'); ?></span>
                </div>
                <div class="stat-value"><?= (int) $topping['total']; ?></div>
                <div class="stat-hint"><?= (int) $topping['aktif']; ?> aktif</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-head">
                    <div class="stat-label">Pengaturan</div>
                    <span class="stat-icon stat-icon-netral"><?= ikon('pengaturan'); ?></span>
                </div>
                <div class="stat-value fs-6 fw-semibold mt-2">Ongkir <?= rupiah(pengaturan_toko('ongkir', 0)); ?></div>
                <div class="stat-hint">
                    <a href="<?= BASE_URL; ?>/ownerpengaturan">Ubah pengaturan</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                        <span class="section-icon"><?= ikon('pesanan', 16); ?></span>Pesanan Terbaru
                    </h2>
                    <a class="small" href="<?= BASE_URL; ?>/ownerpesanan">Lihat semua</a>
                </div>

                <?php if (empty($terbaru)) : ?>
                    <p class="text-muted mb-0">Belum ada pesanan.</p>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Pelanggan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($terbaru as $p) : ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($p['kode']); ?></td>
                                        <td><?= e($p['nama_pelanggan']); ?></td>
                                        <td><?= rupiah($p['total']); ?></td>
                                        <td><?= badge_pesanan($p['status']); ?></td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-brand"
                                               href="<?= BASE_URL; ?>/ownerpesanan/detail/<?= (int) $p['id']; ?>">Detail</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="admin-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                        <span class="section-icon"><?= ikon('rating', 16); ?></span>Rating Terbaru
                    </h2>
                    <a class="small" href="<?= BASE_URL; ?>/ownerrating">Lihat semua</a>
                </div>

                <?php if (empty($ratingBaru)) : ?>
                    <p class="text-muted mb-0">Belum ada rating dari pelanggan.</p>
                <?php else : ?>
                    <?php foreach ($ratingBaru as $r) : ?>
                        <div class="border-bottom py-2">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="fw-semibold small"><?= e($r['nama_menu']); ?></span>
                                <span class="stars small"><?= bintang($r['bintang']); ?></span>
                            </div>
                            <div class="small text-muted">
                                <?= e($r['nama_pelanggan']); ?> &middot; <?= e(tanggal_id($r['created_at'])); ?>
                            </div>
                            <?php if (!empty($r['komentar'])) : ?>
                                <div class="small"><?= e(potong_teks($r['komentar'], 120)); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
