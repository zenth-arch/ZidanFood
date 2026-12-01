<?php
$m = $baris['menu'];
$infoStok = stok_info($m['stok']);
$hargaDasar = (int) $m['harga'];
?>
<main class="container page-shell">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= BASE_URL; ?>/keranjang">Keranjang</a></li>
            <li class="breadcrumb-item active" aria-current="page">Ubah Item</li>
        </ol>
    </nav>

    <div class="section-heading">
        <div>
            <h1 class="page-title mb-1">Ubah Item</h1>
            <p class="text-muted mb-0">Ganti jumlah, topping, atau catatan untuk item ini.</p>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL; ?>/keranjang">Kembali ke Keranjang</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="admin-card p-3 p-md-4">
                <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-3">
                    <img class="cart-thumb" src="<?= e(menu_foto_url($m['foto'])); ?>" alt="<?= e($m['nama']); ?>">
                    <div>
                        <h2 class="h5 fw-bold mb-1"><?= e($m['nama']); ?></h2>
                        <div class="cart-topping"><?= rupiah($hargaDasar); ?> / porsi</div>
                        <span class="badge text-bg-<?= $infoStok['kelas']; ?> mt-1"><?= e($infoStok['label']); ?></span>
                    </div>
                </div>

                <form action="<?= BASE_URL; ?>/keranjang/item/<?= e($baris['kunci']); ?>" method="POST">
                    <?= Auth::csrfField(); ?>

                    <div class="row g-3">
                        <div class="col-sm-4">
                            <label class="form-label" for="qty">Jumlah porsi</label>
                            <input type="number" class="form-control qty-menu" id="qty" name="qty"
                                   value="<?= (int) $baris['qty']; ?>" min="1"
                                   max="<?= (int) $m['stok']; ?>" required>
                        </div>
                        <div class="col-sm-8">
                            <label class="form-label" for="catatan">Catatan (opsional)</label>
                            <input type="text" class="form-control" id="catatan" name="catatan" maxlength="255"
                                   value="<?= e($baris['catatan']); ?>"
                                   placeholder="Contoh: tanpa pedas, nasi setengah">
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">Topping / condiment</span>
                            <small class="text-muted">Centang lalu tentukan jumlahnya</small>
                        </div>

                        <?php if (empty($daftarTopping)) : ?>
                            <div class="alert alert-light border mb-0">
                                Belum ada topping aktif. Kamu tetap bisa mengubah jumlah dan catatan.
                            </div>
                        <?php else : ?>
                            <div class="d-grid gap-2">
                                <?php foreach ($daftarTopping as $t) : ?>
                                    <?php
                                    $idTopping = (int) $t['id'];
                                    $stokTopping = (int) $t['stok'];
                                    $dicentang = isset($dipilih[$idTopping]) && $stokTopping > 0;
                                    $jumlahTopping = $dicentang ? (int) $dipilih[$idTopping] : 1;
                                    ?>
                                    <div class="topping-row <?= $stokTopping <= 0 ? 'opacity-50' : ''; ?>">
                                        <div class="form-check">
                                            <input class="form-check-input topping-check" type="checkbox"
                                                   id="topping-<?= $idTopping; ?>"
                                                   data-target="qty-<?= $idTopping; ?>"
                                                   data-harga="<?= (int) $t['harga']; ?>"
                                                   <?= $dicentang ? 'checked' : ''; ?>
                                                   <?= $stokTopping <= 0 ? 'disabled' : ''; ?>>
                                            <label class="form-check-label" for="topping-<?= $idTopping; ?>">
                                                <strong><?= e($t['nama']); ?></strong>
                                                <span class="text-muted">+ <?= rupiah($t['harga']); ?></span>
                                                <small class="d-block text-muted">
                                                    <?= $stokTopping > 0 ? 'Stok ' . $stokTopping : 'Stok habis'; ?>
                                                </small>
                                            </label>
                                        </div>
                                        <input type="number" class="form-control form-control-sm qty-topping"
                                               name="topping[<?= $idTopping; ?>]"
                                               id="qty-<?= $idTopping; ?>"
                                               value="<?= $jumlahTopping; ?>" min="1"
                                               max="<?= max(1, $stokTopping); ?>"
                                               <?= $dicentang ? '' : 'disabled'; ?>>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="submit" class="btn btn-brand flex-fill">Simpan Perubahan</button>
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL; ?>/keranjang">Batal</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="summary-box">
                <h2 class="h6 fw-bold mb-3">Perkiraan Subtotal</h2>
                <div class="summary-line total mb-0">
                    <span>Subtotal</span>
                    <span id="pratinjau-subtotal"><?= rupiah($baris['subtotal']); ?></span>
                </div>
                <p class="text-muted small mb-0 mt-3">
                    Subtotal dihitung dari harga menu dikali jumlah porsi, ditambah topping yang dipilih.
                    Ongkir ditambahkan di halaman checkout.
                </p>
            </div>
        </div>
    </div>
</main>

<script>
    (function () {
        var hargaDasar = <?= json_encode($hargaDasar); ?>;
        var inputQty = document.getElementById('qty');
        var pratinjau = document.getElementById('pratinjau-subtotal');

        function angka(nilai) {
            nilai = parseInt(nilai, 10);
            return isNaN(nilai) || nilai < 1 ? 1 : nilai;
        }

        function rupiah(nilai) {
            return 'Rp' + Math.round(nilai).toLocaleString('id-ID');
        }

        function hitung() {
            var total = hargaDasar * angka(inputQty.value);

            document.querySelectorAll('.topping-check').forEach(function (cb) {
                var input = document.getElementById(cb.dataset.target);

                if (!cb.checked || !input) {
                    return;
                }

                total += parseInt(cb.dataset.harga, 10) * angka(input.value);
            });

            pratinjau.textContent = rupiah(total);
        }

        document.querySelectorAll('.topping-check').forEach(function (cb) {
            var qty = document.getElementById(cb.dataset.target);

            if (qty) {
                qty.disabled = !cb.checked;
            }

            cb.addEventListener('change', function () {
                if (qty) {
                    qty.disabled = !cb.checked;

                    if (cb.checked && angka(qty.value) < 1) {
                        qty.value = 1;
                    }
                }

                hitung();
            });
        });

        document.querySelectorAll('.qty-topping').forEach(function (input) {
            input.addEventListener('input', hitung);
            input.addEventListener('change', hitung);
        });

        inputQty.addEventListener('input', hitung);
        hitung();
    })();
</script>
