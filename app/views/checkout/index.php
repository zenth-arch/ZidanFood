<main class="container page-shell">
    <div class="section-heading">
        <div>
            <h1 class="page-title mb-1">Checkout</h1>
            <p class="text-muted mb-0">Lengkapi alamat dan pilih metode pembayaran.</p>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL; ?>/keranjang">Kembali</a>
    </div>

    <form action="<?= BASE_URL; ?>/checkout/proses" method="POST">
        <?= Auth::csrfField(); ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="admin-card p-4 mb-4">
                    <h2 class="h6 fw-bold mb-3">Alamat Pengiriman</h2>

                    <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat lengkap</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="3" maxlength="500"
                                  required><?= e($old['alamat']); ?></textarea>
                        <div class="form-text">Sertakan patokan bila perlu.</div>
                    </div>

                    <div class="mb-0">
                        <label for="catatan" class="form-label">Catatan pesanan (opsional)</label>
                        <textarea class="form-control" id="catatan" name="catatan" rows="2"
                                  maxlength="500" placeholder="Contoh: antar setelah pukul 12.00"><?= e($old['catatan']); ?></textarea>
                    </div>
                </div>

                <div class="admin-card p-4">
                    <h2 class="h6 fw-bold mb-3">Metode Pembayaran</h2>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="pay-option">
                                <input type="radio" name="metode_bayar" value="cod"
                                       <?= $old['metode_bayar'] === 'cod' ? 'checked' : ''; ?>>
                                <span>
                                    <strong>COD (Bayar di Tempat)</strong>
                                    <small>Bayar tunai saat makanan diterima.</small>
                                </span>
                            </label>
                        </div>

                        <div class="col-md-6">
                            <label class="pay-option">
                                <input type="radio" name="metode_bayar" value="qris"
                                       <?= $old['metode_bayar'] === 'qris' ? 'checked' : ''; ?>>
                                <span>
                                    <strong>QRIS</strong>
                                    <small>Scan QR lalu unggah bukti pembayaran.</small>
                                </span>
                            </label>
                        </div>

                        <div class="col-md-6">
                            <label class="pay-option">
                                <input type="radio" name="metode_bayar" value="ewallet"
                                       <?= $old['metode_bayar'] === 'ewallet' ? 'checked' : ''; ?>>
                                <span>
                                    <strong>E-Wallet</strong>
                                    <small>GoPay, OVO, DANA, atau ShopeePay.</small>
                                </span>
                            </label>
                        </div>

                        <div class="col-md-6">
                            <label class="pay-option">
                                <input type="radio" name="metode_bayar" value="transfer"
                                       <?= $old['metode_bayar'] === 'transfer' ? 'checked' : ''; ?>>
                                <span>
                                    <strong>Transfer Bank</strong>
                                    <small>Transfer lalu unggah bukti pembayaran.</small>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-3 d-none" id="pilihanEwallet">
                        <label for="penyedia_bayar" class="form-label">Pilih e-wallet</label>
                        <select class="form-select" id="penyedia_bayar" name="penyedia_bayar">
                            <option value="gopay" <?= $old['penyedia'] === 'gopay' ? 'selected' : ''; ?>>GoPay</option>
                            <option value="ovo" <?= $old['penyedia'] === 'ovo' ? 'selected' : ''; ?>>OVO</option>
                            <option value="dana" <?= $old['penyedia'] === 'dana' ? 'selected' : ''; ?>>DANA</option>
                            <option value="shopeepay" <?= $old['penyedia'] === 'shopeepay' ? 'selected' : ''; ?>>ShopeePay</option>
                        </select>
                    </div>

                    <p class="text-muted small mb-0 mt-3">
                        Pembayaran disimulasikan. QRIS, e-wallet, dan transfer memerlukan unggah bukti yang akan diverifikasi owner.
                    </p>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="summary-box mb-3">
                    <h2 class="h6 fw-bold mb-3">Pesananmu</h2>

                    <?php foreach ($baris as $line) : ?>
                        <div class="d-flex justify-content-between gap-2 py-1">
                            <span class="small">
                                <?= e($line['menu']['nama']); ?> ×<?= (int) $line['qty']; ?>
                                <?php if (!empty($line['topping'])) : ?>
                                    <?php
                                    $namaTopping = [];
                                    foreach ($line['topping'] as $t) {
                                        $namaTopping[] = $t['nama'] . ' ×' . $t['qty'];
                                    }
                                    ?>
                                    <span class="d-block text-muted">+ <?= e(implode(', ', $namaTopping)); ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="small text-nowrap"><?= rupiah($line['subtotal']); ?></span>
                        </div>
                    <?php endforeach; ?>

                    <hr class="my-2">

                    <div class="summary-line">
                        <span>Subtotal</span>
                        <span><?= rupiah($subtotal); ?></span>
                    </div>
                    <div class="summary-line">
                        <span>Ongkir</span>
                        <span><?= rupiah($ongkir); ?></span>
                    </div>
                    <div class="summary-line total">
                        <span>Total</span>
                        <span><?= rupiah($total); ?></span>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 mt-3">Buat Pesanan</button>
                    <p class="text-muted small mb-0 mt-2">
                        Stok akan dikurangi setelah pesanan dibuat.
                    </p>
                </div>
            </div>
        </div>
    </form>

    <script>
        (function () {
            var pilihan = document.getElementById('pilihanEwallet');
            var radio = document.querySelectorAll('input[name="metode_bayar"]');

            function perbarui() {
                var terpilih = document.querySelector('input[name="metode_bayar"]:checked');
                pilihan.classList.toggle('d-none', !terpilih || terpilih.value !== 'ewallet');
            }

            radio.forEach(function (r) {
                r.addEventListener('change', perbarui);
            });

            perbarui();
        })();
    </script>
</main>
