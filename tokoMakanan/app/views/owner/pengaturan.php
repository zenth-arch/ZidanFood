<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Pengaturan Toko</h1>
            <p class="text-muted mb-0">Atur ongkir, durasi status otomatis, dan data pembayaran.</p>
        </div>
    </div>

    <form action="<?= BASE_URL; ?>/ownerpengaturan/simpan" method="POST" enctype="multipart/form-data">
        <?= Auth::csrfField(); ?>

        <div class="row g-4">
            <div class="col-xl-6">
                <div class="admin-card p-4 mb-4">
                    <h2 class="h6 fw-bold mb-3">Informasi Toko</h2>

                    <div class="mb-3">
                        <label for="nama_toko" class="form-label">Nama toko</label>
                        <input type="text" class="form-control" id="nama_toko" name="nama_toko" maxlength="100"
                               value="<?= e($pengaturan['nama_toko']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="ongkir" class="form-label">Ongkir (Rp)</label>
                        <input type="number" class="form-control" id="ongkir" name="ongkir" min="0"
                               value="<?= e($pengaturan['ongkir']); ?>" required>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="durasi_siap_menit" class="form-label">Dimasak → Siap (menit)</label>
                            <input type="number" class="form-control" id="durasi_siap_menit"
                                   name="durasi_siap_menit" min="0" value="<?= e($pengaturan['durasi_siap_menit']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="durasi_diantar_menit" class="form-label">Diterima → Diantar (menit)</label>
                            <input type="number" class="form-control" id="durasi_diantar_menit"
                                   name="durasi_diantar_menit" min="0" value="<?= e($pengaturan['durasi_diantar_menit']); ?>" required>
                        </div>
                    </div>
                    <div class="form-text mt-2">
                        Durasi dihitung sejak owner menerima pesanan. Setelah durasi “diantar” tercapai,
                        pelanggan dapat menandai pesanan diterima.
                    </div>
                </div>

                <div class="admin-card p-4">
                    <h2 class="h6 fw-bold mb-3">QRIS</h2>

                    <?php if (!empty($pengaturan['qris_gambar'])) : ?>
                        <img class="bukti-preview mb-3"
                             src="<?= BASE_URL; ?>/uploads/qris/<?= e($pengaturan['qris_gambar']); ?>"
                             alt="QRIS toko">
                    <?php else : ?>
                        <p class="text-muted small">Belum ada gambar QRIS.</p>
                    <?php endif; ?>

                    <label for="qris_gambar" class="form-label">Ganti gambar QRIS</label>
                    <input type="file" class="form-control" id="qris_gambar" name="qris_gambar"
                           accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPG, PNG, atau WEBP. Maksimal 2 MB. Kosongkan bila tidak diganti.</div>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="admin-card p-4 mb-4">
                    <h2 class="h6 fw-bold mb-3">Nomor E-Wallet</h2>

                    <?php
                    $daftarEwallet = [
                        'ewallet_gopay'     => 'GoPay',
                        'ewallet_ovo'       => 'OVO',
                        'ewallet_dana'      => 'DANA',
                        'ewallet_shopeepay' => 'ShopeePay',
                    ];
                    ?>

                    <?php foreach ($daftarEwallet as $kunci => $label) : ?>
                        <div class="mb-3">
                            <label for="<?= e($kunci); ?>" class="form-label"><?= e($label); ?></label>
                            <input type="text" class="form-control" id="<?= e($kunci); ?>" name="<?= e($kunci); ?>"
                                   maxlength="50" value="<?= e($pengaturan[$kunci]); ?>"
                                   placeholder="Nomor tujuan atau kosongkan">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="admin-card p-4">
                    <h2 class="h6 fw-bold mb-3">Transfer Bank</h2>

                    <div class="mb-3">
                        <label for="transfer_bank" class="form-label">Nama bank</label>
                        <input type="text" class="form-control" id="transfer_bank" name="transfer_bank"
                               maxlength="50" value="<?= e($pengaturan['transfer_bank']); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="transfer_nomor" class="form-label">Nomor rekening</label>
                        <input type="text" class="form-control" id="transfer_nomor" name="transfer_nomor"
                               maxlength="50" value="<?= e($pengaturan['transfer_nomor']); ?>">
                    </div>

                    <div class="mb-0">
                        <label for="transfer_atas_nama" class="form-label">Atas nama</label>
                        <input type="text" class="form-control" id="transfer_atas_nama" name="transfer_atas_nama"
                               maxlength="100" value="<?= e($pengaturan['transfer_atas_nama']); ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-brand" type="submit">Simpan Pengaturan</button>
            <a class="btn btn-outline-secondary" href="<?= BASE_URL; ?>/owner">Kembali</a>
        </div>
    </form>
</main>
