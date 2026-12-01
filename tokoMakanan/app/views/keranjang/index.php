<main class="container page-shell">
    <div class="section-heading">
        <div>
            <h1 class="page-title mb-1">Keranjang</h1>
            <p class="text-muted mb-0">Periksa pesananmu sebelum checkout.</p>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL; ?>">Lanjut Belanja</a>
    </div>

    <?php if (empty($baris)) : ?>
        <div class="admin-card p-5 text-center">
            <div class="display-6 mb-2">🛒</div>
            <h2 class="h5 mb-2">Keranjang masih kosong</h2>
            <p class="text-muted mb-3">Pilih menu favoritmu terlebih dahulu.</p>
            <a class="btn btn-brand btn-sm" href="<?= BASE_URL; ?>">Lihat Menu</a>
        </div>
    <?php else : ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <?php foreach ($baris as $line) : ?>
                    <?php $m = $line['menu']; ?>
                    <div class="cart-line">
                        <img class="cart-thumb" src="<?= e(menu_foto_url($m['foto'])); ?>" alt="<?= e($m['nama']); ?>">

                        <div class="cart-info">
                            <div class="d-flex justify-content-between gap-2">
                                <div>
                                    <a class="fw-bold text-decoration-none text-dark"
                                       href="<?= BASE_URL; ?>/menu/detail/<?= (int) $m['id']; ?>">
                                        <?= e($m['nama']); ?>
                                    </a>
                                    <div class="cart-topping">
                                        <?= rupiah($m['harga']); ?> / porsi &middot; <?= (int) $line['qty']; ?> porsi
                                    </div>
                                </div>
                                <strong><?= rupiah($line['subtotal']); ?></strong>
                            </div>

                            <?php if (!empty($line['topping'])) : ?>
                                <p class="cart-topping mt-1 mb-0">
                                    Topping:
                                    <?php
                                    $toppingTeks = [];
                                    foreach ($line['topping'] as $t) {
                                        $toppingTeks[] = $t['nama'] . ' ×' . $t['qty'];
                                    }
                                    echo e(implode(', ', $toppingTeks));
                                    ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($line['catatan'] !== '') : ?>
                                <p class="cart-topping mb-0">Catatan: <?= e($line['catatan']); ?></p>
                            <?php endif; ?>

                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <a class="btn btn-sm btn-outline-brand"
                                   href="<?= BASE_URL; ?>/keranjang/item/<?= e($line['kunci']); ?>">Ubah</a>

                                <form action="<?= BASE_URL; ?>/keranjang/hapus" method="POST"
                                      data-konfirmasi="Item ini akan dihapus dari keranjang."
                                      data-konfirmasi-judul="Hapus item?"
                                      data-konfirmasi-aksi="Ya, hapus">
                                    <?= Auth::csrfField(); ?>
                                    <input type="hidden" name="kunci" value="<?= e($line['kunci']); ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <form action="<?= BASE_URL; ?>/keranjang/kosong" method="POST"
                      data-konfirmasi="Semua item di keranjang akan dihapus."
                      data-konfirmasi-judul="Kosongkan keranjang?"
                      data-konfirmasi-aksi="Ya, kosongkan" class="mt-2">
                    <?= Auth::csrfField(); ?>
                    <button class="btn btn-sm btn-link text-danger px-0" type="submit">Kosongkan keranjang</button>
                </form>
            </div>

            <div class="col-lg-4">
                <div class="summary-box">
                    <h2 class="h6 fw-bold mb-3">Ringkasan</h2>
                    <div class="summary-line">
                        <span>Subtotal (<?= (int) $jumlah_item; ?> porsi)</span>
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

                    <a class="btn btn-brand w-100 mt-3" href="<?= BASE_URL; ?>/checkout">Lanjut ke Checkout</a>
                    <p class="text-muted small mb-0 mt-2">Pembayaran dipilih pada langkah berikutnya.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>
