<main class="container auth-shell page-shell">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="auth-card p-4 p-md-5">
                <div class="auth-brand">
                    <span class="brand-mark">TM</span>
                    <span class="fw-bold"><?= e(pengaturan_toko('nama_toko', APP_NAME)); ?></span>
                </div>

                <h1 class="auth-title">Masuk</h1>
                <p class="auth-subtitle">Masuk untuk memesan makanan atau mengelola toko.</p>

                <?php if (!empty($error)) : ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($error as $pesan) : ?>
                                <li><?= e($pesan); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL; ?>/akun/login" method="POST">
                    <?= Auth::csrfField(); ?>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= e($old['username']); ?>" maxlength="50"
                               autocomplete="username" required autofocus>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password"
                               autocomplete="current-password" required>
                    </div>

                    <button type="submit" class="btn btn-brand w-100">Masuk</button>
                </form>

                <p class="text-center text-muted small mt-4 mb-0">
                    Belum punya akun?
                    <a href="<?= BASE_URL; ?>/akun/register">Daftar sebagai pelanggan</a>
                </p>
            </div>

            <div class="text-center mt-3">
                <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL; ?>">Kembali ke Katalog</a>
            </div>
        </div>
    </div>
</main>
