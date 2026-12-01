<main>
    <div class="owner-page-head">
        <div>
            <a class="small text-decoration-none" href="<?= BASE_URL; ?>/ownerpesanan">&larr; Pesanan masuk</a>
            <h1 class="page-title mb-1 mt-1">Pesanan <?= e($pesanan['kode']); ?></h1>
            <p class="text-muted mb-0">Dibuat <?= e(tanggal_waktu_id($pesanan['created_at'])); ?></p>
        </div>
        <div class="d-flex gap-2">
            <?= badge_pesanan($pesanan['status']); ?>
            <?= badge_bayar($pesanan['status_bayar']); ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="admin-card p-4 mb-4">
                <h2 class="h6 fw-bold mb-3">Item Pesanan</h2>

                <?php foreach ($items as $item) : ?>
                    <div class="border-bottom py-3">
                        <div class="d-flex justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold"><?= e($item['nama_menu']); ?> ×<?= (int) $item['qty']; ?></div>
                                <div class="small text-muted"><?= rupiah($item['harga_menu']); ?> / porsi</div>
                            </div>
                            <strong><?= rupiah($item['subtotal']); ?></strong>
                        </div>

                        <?php if (!empty($item['catatan'])) : ?>
                            <div class="small text-muted mt-1">Catatan: <?= e($item['catatan']); ?></div>
                        <?php endif; ?>

                        <?php if (!empty($item['topping'])) : ?>
                            <ul class="small text-muted mb-0 mt-1 ps-3">
                                <?php foreach ($item['topping'] as $t) : ?>
                                    <li><?= e($t['nama_topping']); ?> ×<?= (int) $t['qty']; ?> — <?= rupiah($t['subtotal']); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="summary-line mt-3">
                    <span>Subtotal</span>
                    <span><?= rupiah($pesanan['subtotal']); ?></span>
                </div>
                <div class="summary-line">
                    <span>Ongkir</span>
                    <span><?= rupiah($pesanan['ongkir']); ?></span>
                </div>
                <div class="summary-line total">
                    <span>Total</span>
                    <span><?= rupiah($pesanan['total']); ?></span>
                </div>
            </div>

            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3">Data Pelanggan &amp; Pengiriman</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-3 text-muted">Nama</dt>
                    <dd class="col-sm-9"><?= e($pesanan['nama_pelanggan']); ?></dd>

                    <dt class="col-sm-3 text-muted">Username</dt>
                    <dd class="col-sm-9"><?= e($pesanan['username_pelanggan']); ?></dd>

                    <dt class="col-sm-3 text-muted">Nomor HP</dt>
                    <dd class="col-sm-9"><?= e($pesanan['no_hp_pelanggan']); ?></dd>

                    <dt class="col-sm-3 text-muted">Alamat</dt>
                    <dd class="col-sm-9"><?= nl2br(e($pesanan['alamat'])); ?></dd>

                    <?php if (!empty($pesanan['catatan'])) : ?>
                        <dt class="col-sm-3 text-muted">Catatan</dt>
                        <dd class="col-sm-9"><?= nl2br(e($pesanan['catatan'])); ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="summary-box mb-3">
                <h2 class="h6 fw-bold mb-3">Pembayaran</h2>
                <div class="summary-line">
                    <span>Metode</span>
                    <span class="text-end">
                        <?= e(metode_bayar_label($pesanan['metode_bayar'])); ?>
                        <?php if ($pesanan['metode_bayar'] === 'ewallet' && !empty($pesanan['penyedia_bayar'])) : ?>
                            <span class="d-block small text-muted"><?= e(penyedia_bayar_label($pesanan['penyedia_bayar'])); ?></span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="summary-line">
                    <span>Status</span>
                    <span><?= badge_bayar($pesanan['status_bayar']); ?></span>
                </div>

                <?php if ($pesanan['status_bayar'] === 'ditolak' && !empty($pesanan['alasan_tolak'])) : ?>
                    <div class="alert alert-danger small mt-2">
                        Alasan penolakan: <?= e($pesanan['alasan_tolak']); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pesanan['bukti_bayar'])) : ?>
                    <a href="<?= e(bukti_bayar_url($pesanan['bukti_bayar'])); ?>" target="_blank" rel="noopener">
                        <img class="bukti-preview mt-2" src="<?= e(bukti_bayar_url($pesanan['bukti_bayar'])); ?>"
                             alt="Bukti pembayaran">
                    </a>
                <?php else : ?>
                    <p class="text-muted small mb-0 mt-2">Belum ada bukti pembayaran.</p>
                <?php endif; ?>

                <?php if ($bisaVerifikasi) : ?>
                    <div class="border-top mt-3 pt-3">
                        <form action="<?= BASE_URL; ?>/ownerpesanan/verifikasi" method="POST" class="mb-3">
                            <?= Auth::csrfField(); ?>
                            <input type="hidden" name="id" value="<?= (int) $pesanan['id']; ?>">
                            <button class="btn btn-brand w-100" type="submit">Verifikasi Lunas</button>
                        </form>

                        <form action="<?= BASE_URL; ?>/ownerpesanan/tolakBayar" method="POST">
                            <?= Auth::csrfField(); ?>
                            <input type="hidden" name="id" value="<?= (int) $pesanan['id']; ?>">
                            <label for="alasan_bayar" class="form-label small">Tolak bukti pembayaran</label>
                            <textarea class="form-control form-control-sm mb-2" id="alasan_bayar" name="alasan"
                                      rows="2" maxlength="500" placeholder="Contoh: nominal tidak sesuai" required></textarea>
                            <button class="btn btn-outline-danger w-100" type="submit">Tolak Pembayaran</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <div class="summary-box">
                <h2 class="h6 fw-bold mb-3">Aksi Pesanan</h2>

                <?php if ($pesanan['status'] === 'menunggu_konfirmasi' && $pesanan['metode_bayar'] !== 'cod' && $pesanan['status_bayar'] !== 'lunas') : ?>
                    <div class="alert alert-warning small">
                        Pesanan non-COD hanya bisa diterima setelah pembayaran diverifikasi lunas.
                    </div>
                <?php endif; ?>

                <?php if ($bisaTerima) : ?>
                    <form action="<?= BASE_URL; ?>/ownerpesanan/terima" method="POST" class="mb-2"
                          data-konfirmasi="Pesanan akan diterima dan statusnya berubah menjadi dimasak."
                          data-konfirmasi-judul="Terima pesanan?"
                          data-konfirmasi-aksi="Ya, terima"
                          data-konfirmasi-tipe="primary">
                        <?= Auth::csrfField(); ?>
                        <input type="hidden" name="id" value="<?= (int) $pesanan['id']; ?>">
                        <button class="btn btn-brand w-100" type="submit">Terima Pesanan</button>
                    </form>
                <?php endif; ?>

                <?php if ($bisaTolak) : ?>
                    <form action="<?= BASE_URL; ?>/ownerpesanan/tolak" method="POST"
                          data-konfirmasi="Pesanan akan ditolak dan stok menu dikembalikan ke toko."
                          data-konfirmasi-judul="Tolak pesanan?"
                          data-konfirmasi-aksi="Ya, tolak">
                        <?= Auth::csrfField(); ?>
                        <input type="hidden" name="id" value="<?= (int) $pesanan['id']; ?>">
                        <label for="alasan_pesanan" class="form-label small">Alasan menolak pesanan</label>
                        <textarea class="form-control form-control-sm mb-2" id="alasan_pesanan" name="alasan"
                                  rows="2" maxlength="500" placeholder="Contoh: stok habis" required></textarea>
                        <button class="btn btn-outline-danger w-100" type="submit">Tolak Pesanan</button>
                    </form>
                <?php endif; ?>

                <?php if (!$bisaTerima && !$bisaTolak) : ?>
                    <p class="text-muted small mb-0">
                        <?= $pesanan['status'] === 'diterima'
                            ? 'Pesanan sudah selesai.'
                            : 'Status pesanan berjalan otomatis sesuai pengaturan durasi.'; ?>
                    </p>
                <?php endif; ?>

                <?php if ($pesanan['status'] === 'ditolak' && !empty($pesanan['alasan_tolak'])) : ?>
                    <div class="alert alert-secondary small mt-3 mb-0">
                        Pesanan ditolak: <?= e($pesanan['alasan_tolak']); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
