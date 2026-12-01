<?php
$penyedia = (string) ($pesanan['penyedia_bayar'] ?? '');
$nomorEwallet = $penyedia !== '' ? (string) ($pengaturan['ewallet_' . $penyedia] ?? '') : '';
$adaBukti = !empty($pesanan['bukti_bayar']);
?>
<main class="container page-shell">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <a class="small text-decoration-none" href="<?= BASE_URL; ?>/pesanan/detail/<?= e($pesanan['kode']); ?>">
                &larr; Kembali ke pesanan
            </a>
            <h1 class="page-title mb-1 mt-1">Pembayaran</h1>
            <p class="text-muted mb-0"><?= e($pesanan['kode']); ?> &middot; <?= e(metode_bayar_label($pesanan['metode_bayar'])); ?></p>
        </div>
        <div><?= badge_bayar($pesanan['status_bayar']); ?></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3">Instruksi Pembayaran</h2>

                <div class="d-flex justify-content-between align-items-center border rounded p-3 mb-3">
                    <span class="text-muted">Jumlah yang harus dibayar</span>
                    <span class="fs-5 fw-bold text-brand"><?= rupiah($pesanan['total']); ?></span>
                </div>

                <?php if ($pesanan['metode_bayar'] === 'qris') : ?>
                    <?php if (!empty($pengaturan['qris_gambar'])) : ?>
                        <p class="text-muted">Scan gambar QRIS berikut menggunakan aplikasi pembayaranmu.</p>
                        <img class="img-fluid border rounded mb-3" style="max-width: 320px;"
                             src="<?= BASE_URL; ?>/uploads/qris/<?= e($pengaturan['qris_gambar']); ?>"
                             alt="QRIS <?= e(pengaturan_toko('nama_toko', APP_NAME)); ?>">
                    <?php else : ?>
                        <div class="alert alert-warning">Gambar QRIS belum diatur owner. Hubungi toko untuk melanjutkan pembayaran.</div>
                    <?php endif; ?>
                <?php elseif ($pesanan['metode_bayar'] === 'ewallet') : ?>
                    <p class="text-muted">Kirim pembayaran ke nomor e-wallet berikut:</p>
                    <dl class="row mb-3">
                        <dt class="col-sm-4">Penyedia</dt>
                        <dd class="col-sm-8"><?= e(penyedia_bayar_label($penyedia)); ?></dd>
                        <dt class="col-sm-4">Nomor tujuan</dt>
                        <dd class="col-sm-8 fw-semibold"><?= $nomorEwallet !== '' ? e($nomorEwallet) : 'Belum diatur owner'; ?></dd>
                    </dl>
                <?php elseif ($pesanan['metode_bayar'] === 'transfer') : ?>
                    <p class="text-muted">Transfer ke rekening berikut:</p>
                    <dl class="row mb-3">
                        <dt class="col-sm-4">Bank</dt>
                        <dd class="col-sm-8 fw-semibold"><?= e($pengaturan['transfer_bank'] ?: 'Belum diatur owner'); ?></dd>
                        <dt class="col-sm-4">Nomor rekening</dt>
                        <dd class="col-sm-8 fw-semibold"><?= e($pengaturan['transfer_nomor'] ?: '-'); ?></dd>
                        <dt class="col-sm-4">Atas nama</dt>
                        <dd class="col-sm-8"><?= e($pengaturan['transfer_atas_nama'] ?: '-'); ?></dd>
                    </dl>
                <?php endif; ?>

                <p class="text-muted small mb-0">
                    Setelah membayar, unggah bukti pembayaran (JPG, PNG, atau WEBP, maksimal 2 MB).
                    Owner akan memverifikasi sebelum pesanan diproses.
                </p>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="summary-box">
                <h2 class="h6 fw-bold mb-3">Unggah Bukti</h2>

                <?php if ($pesanan['status_bayar'] === 'ditolak') : ?>
                    <div class="alert alert-danger small">
                        Bukti pembayaran sebelumnya ditolak.
                        <?php if (!empty($pesanan['alasan_tolak'])) : ?>
                            <div class="mt-1"><strong>Alasan:</strong> <?= e($pesanan['alasan_tolak']); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($pesanan['status_bayar'] === 'menunggu_verifikasi') : ?>
                    <div class="alert alert-warning small mb-3">
                        Bukti pembayaran sudah terkirim dan sedang menunggu verifikasi owner.
                    </div>
                <?php endif; ?>

                <?php if ($adaBukti) : ?>
                    <p class="small text-muted mb-1">Bukti terunggah:</p>
                    <a href="<?= e(bukti_bayar_url($pesanan['bukti_bayar'])); ?>" target="_blank" rel="noopener">
                        <img class="bukti-preview mb-3" src="<?= e(bukti_bayar_url($pesanan['bukti_bayar'])); ?>"
                             alt="Bukti pembayaran">
                    </a>
                <?php endif; ?>

                <?php if ($bisaUnggah) : ?>
                    <form action="<?= BASE_URL; ?>/pesanan/unggahBukti" method="POST" enctype="multipart/form-data">
                        <?= Auth::csrfField(); ?>
                        <input type="hidden" name="kode" value="<?= e($pesanan['kode']); ?>">

                        <div class="mb-3">
                            <label for="bukti" class="form-label">File bukti pembayaran</label>
                            <input type="file" class="form-control" id="bukti" name="bukti"
                                   accept="image/jpeg,image/png,image/webp" required>
                        </div>

                        <button class="btn btn-brand w-100" type="submit">Kirim Bukti Pembayaran</button>
                    </form>
                <?php elseif ($pesanan['status_bayar'] === 'lunas') : ?>
                    <div class="alert alert-success mb-0">Pembayaran sudah lunas.</div>
                <?php else : ?>
                    <p class="text-muted small mb-0">Unggah bukti tidak tersedia pada status ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
