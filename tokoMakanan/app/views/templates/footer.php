<?php $namaToko = pengaturan_toko('nama_toko', APP_NAME); ?>
<footer class="site-footer">
    <div class="container">
        <div class="row g-4 py-4">
            <div class="col-lg-5">
                <a class="brand footer-brand" href="<?= BASE_URL; ?>">
                    <span class="brand-mark">TM</span>
                    <span class="brand-text"><?= e($namaToko); ?></span>
                </a>
                <p class="footer-text mt-3 mb-0">
                    Pesan makanan favoritmu secara online, pilih topping sendiri,
                    dan pantau status masakan sampai diantar.
                </p>
            </div>

            <div class="col-6 col-lg-2">
                <h6>Jelajahi</h6>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL; ?>">Katalog</a></li>
                    <li><a href="<?= BASE_URL; ?>/keranjang">Keranjang</a></li>
                    <li><a href="<?= BASE_URL; ?>/pesanan">Pesanan Saya</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-2">
                <h6>Akun</h6>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL; ?>/akun/login">Masuk</a></li>
                    <li><a href="<?= BASE_URL; ?>/akun/register">Daftar</a></li>
                    <li><a href="<?= BASE_URL; ?>/akun/profil">Profil</a></li>
                </ul>
            </div>

            <div class="col-lg-3">
                <h6>Jam Layanan</h6>
                <p class="footer-text mb-1">Senin&ndash;Minggu</p>
                <p class="footer-text mb-1">08.00&ndash;21.00 WIB</p>
                <p class="footer-text mb-0">Pembayaran COD, QRIS, e-wallet, transfer.</p>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y'); ?> <?= e($namaToko); ?>. Semua hak dilindungi.</span>
            <span>Pemesanan online</span>
        </div>
    </div>
</footer>

<?php require __DIR__ . '/modal_konfirmasi.php'; ?>

<script src="<?= BASE_URL; ?>/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL; ?>/js/app.js?v=3"></script>
</body>
</html>
