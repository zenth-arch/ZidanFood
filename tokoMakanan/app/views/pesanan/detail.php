<?php
$urutanStatus = [
    'menunggu_konfirmasi' => 0,
    'dimasak'             => 1,
    'siap'                => 2,
    'diantar'             => 3,
    'diterima'            => 4,
];
$langkah = [
    ['kode' => 'menunggu_konfirmasi', 'label' => 'Menunggu', 'ikon' => '⏳'],
    ['kode' => 'dimasak', 'label' => 'Dimasak', 'ikon' => '🍳'],
    ['kode' => 'siap', 'label' => 'Siap', 'ikon' => '✅'],
    ['kode' => 'diantar', 'label' => 'Diantar', 'ikon' => '🛵'],
    ['kode' => 'diterima', 'label' => 'Diterima', 'ikon' => '📦'],
];
$statusSekarang = $pesanan['status'];
$indeksSekarang = $urutanStatus[$statusSekarang] ?? -1;
$dibatalkan = in_array($statusSekarang, ['dibatalkan', 'ditolak'], true);
$aktifBerjalan = in_array($statusSekarang, ['menunggu_konfirmasi', 'dimasak', 'siap', 'diantar'], true);
?>
<main class="container page-shell">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <a class="small text-decoration-none" href="<?= BASE_URL; ?>/pesanan">&larr; Semua pesanan</a>
            <h1 class="page-title mb-1 mt-1">Pesanan <?= e($pesanan['kode']); ?></h1>
            <p class="text-muted mb-0">Dibuat <?= e(tanggal_waktu_id($pesanan['created_at'])); ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?= badge_pesanan($pesanan['status']); ?>
            <?= badge_bayar($pesanan['status_bayar']); ?>
        </div>
    </div>

    <div class="status-card mb-4">
        <?php if ($dibatalkan) : ?>
            <div class="d-flex align-items-start gap-3">
                <span class="fs-3"><?= $statusSekarang === 'ditolak' ? '⛔' : '✖'; ?></span>
                <div>
                    <h2 class="h6 fw-bold mb-1">
                        <?= $statusSekarang === 'ditolak' ? 'Pesanan ditolak owner' : 'Pesanan dibatalkan'; ?>
                    </h2>
                    <?php if (!empty($pesanan['alasan_tolak']) && $statusSekarang === 'ditolak') : ?>
                        <p class="mb-0 text-muted">Alasan: <?= e($pesanan['alasan_tolak']); ?></p>
                    <?php else : ?>
                        <p class="mb-0 text-muted">Stok sudah dikembalikan ke toko.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else : ?>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Status Pesanan</h2>
                <span class="small text-muted">Diperbarui otomatis setiap 5 detik</span>
            </div>

            <ol class="timeline">
                <?php foreach ($langkah as $i => $step) : ?>
                    <?php
                    $kelas = '';
                    if ($i < $indeksSekarang) {
                        $kelas = 'selesai';
                    } elseif ($i === $indeksSekarang) {
                        $kelas = 'aktif';
                    }
                    ?>
                    <li class="<?= $kelas; ?>">
                        <span class="dot"><?= $step['ikon']; ?></span>
                        <span><?= e($step['label']); ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>

            <?php if ($statusSekarang === 'menunggu_konfirmasi') : ?>
                <p class="text-muted small mb-0 mt-3">Menunggu owner menerima pesananmu.</p>
            <?php elseif ($statusSekarang === 'diantar') : ?>
                <p class="text-muted small mb-0 mt-3">Kurir sedang mengantar. Tekan tombol “Pesanan diterima” bila makanan sudah sampai.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="admin-card p-4 mb-4">
                <h2 class="h6 fw-bold mb-3">Item Pesanan</h2>

                <?php foreach ($items as $item) : ?>
                    <div class="border-bottom py-3" id="item-<?= (int) $item['id']; ?>">
                        <div class="d-flex justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold"><?= e($item['nama_menu']); ?> ×<?= (int) $item['qty']; ?></div>
                                <div class="text-muted small"><?= rupiah($item['harga_menu']); ?> / porsi</div>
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

                        <?php if (isset($rating[(int) $item['id']])) : ?>
                            <?php $r = $rating[(int) $item['id']]; ?>
                            <div class="alert alert-light border mt-2 mb-0 py-2">
                                <div class="stars"><?= bintang($r['bintang']); ?></div>
                                <?php if (!empty($r['komentar'])) : ?>
                                    <div class="small"><?= nl2br(e($r['komentar'])); ?></div>
                                <?php else : ?>
                                    <div class="small text-muted">Tanpa komentar.</div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($bisaRating) : ?>
                            <form class="mt-2" action="<?= BASE_URL; ?>/pesanan/rating" method="POST">
                                <?= Auth::csrfField(); ?>
                                <input type="hidden" name="kode" value="<?= e($pesanan['kode']); ?>">
                                <input type="hidden" name="item_id" value="<?= (int) $item['id']; ?>">

                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <select class="form-select form-select-sm" name="bintang" required
                                            style="max-width: 130px;" aria-label="Bintang">
                                        <option value="">Bintang...</option>
                                        <option value="5">★★★★★</option>
                                        <option value="4">★★★★☆</option>
                                        <option value="3">★★★☆☆</option>
                                        <option value="2">★★☆☆☆</option>
                                        <option value="1">★☆☆☆☆</option>
                                    </select>
                                    <input type="text" class="form-control form-control-sm flex-grow-1"
                                           name="komentar" maxlength="1000" placeholder="Komentar (opsional)"
                                           style="min-width: 180px;">
                                    <button class="btn btn-sm btn-brand" type="submit">Beri Rating</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3">Pengiriman</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-3 text-muted">Alamat</dt>
                    <dd class="col-sm-9"><?= nl2br(e($pesanan['alamat'])); ?></dd>

                    <?php if (!empty($pesanan['catatan'])) : ?>
                        <dt class="col-sm-3 text-muted">Catatan</dt>
                        <dd class="col-sm-9"><?= nl2br(e($pesanan['catatan'])); ?></dd>
                    <?php endif; ?>

                    <dt class="col-sm-3 text-muted">Penerima</dt>
                    <dd class="col-sm-9"><?= e($pesanan['nama_pelanggan']); ?> (<?= e($pesanan['no_hp_pelanggan']); ?>)</dd>
                </dl>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="summary-box mb-3">
                <h2 class="h6 fw-bold mb-3">Ringkasan</h2>
                <div class="summary-line">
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

            <div class="summary-box mb-3">
                <h2 class="h6 fw-bold mb-2">Pembayaran</h2>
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
                    <div class="alert alert-danger py-2 small mt-2 mb-2">
                        Bukti ditolak: <?= e($pesanan['alasan_tolak']); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pesanan['bukti_bayar'])) : ?>
                    <div class="mt-2">
                        <a class="small" href="<?= e(bukti_bayar_url($pesanan['bukti_bayar'])); ?>" target="_blank" rel="noopener">
                            Lihat bukti pembayaran
                        </a>
                    </div>
                <?php endif; ?>

                <?php if ($bisaBayar) : ?>
                    <a class="btn btn-brand w-100 mt-2" href="<?= BASE_URL; ?>/pesanan/bayar/<?= e($pesanan['kode']); ?>">
                        Bayar &amp; Unggah Bukti
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($bisaBatal || $bisaTerima) : ?>
                <div class="summary-box">
                    <h2 class="h6 fw-bold mb-2">Aksi</h2>

                    <?php if ($bisaTerima) : ?>
                        <form action="<?= BASE_URL; ?>/pesanan/terima" method="POST" class="mb-2"
                              data-konfirmasi="Pastikan pesanan sudah kamu terima dengan baik. Setelah dikonfirmasi, pesanan tidak bisa dibatalkan."
                              data-konfirmasi-judul="Pesanan sudah diterima?"
                              data-konfirmasi-aksi="Ya, sudah diterima"
                              data-konfirmasi-tipe="primary">
                            <?= Auth::csrfField(); ?>
                            <input type="hidden" name="kode" value="<?= e($pesanan['kode']); ?>">
                            <button class="btn btn-brand w-100" type="submit">Pesanan Diterima</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($bisaBatal) : ?>
                        <form action="<?= BASE_URL; ?>/pesanan/batal" method="POST"
                              data-konfirmasi="Pesanan akan dibatalkan dan stok menu dikembalikan ke toko."
                              data-konfirmasi-judul="Batalkan pesanan?"
                              data-konfirmasi-aksi="Ya, batalkan">
                            <?= Auth::csrfField(); ?>
                            <input type="hidden" name="kode" value="<?= e($pesanan['kode']); ?>">
                            <button class="btn btn-outline-danger w-100" type="submit">Batalkan Pesanan</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($aktifBerjalan) : ?>
        <script>
            (function () {
                var kode = <?= json_encode($pesanan['kode']); ?>;
                var awal = <?= json_encode($pesanan['status']); ?>;
                var url = <?= json_encode(BASE_URL . '/pesanan/status/' . $pesanan['kode']); ?>;

                setInterval(function () {
                    fetch(url, { headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (data) {
                            if (data && data.status && data.status !== awal) {
                                window.location.reload();
                            }
                        })
                        .catch(function () {});
                }, 5000);
            })();
        </script>
    <?php endif; ?>
</main>
