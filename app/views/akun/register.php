<main class="container auth-shell page-shell">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-7">
            <div class="auth-card p-4 p-md-5">
                <div class="auth-brand">
                    <span class="brand-mark">TM</span>
                    <span class="fw-bold"><?= e(pengaturan_toko('nama_toko', APP_NAME)); ?></span>
                </div>

                <h1 class="auth-title">Daftar Pelanggan</h1>
                <p class="auth-subtitle">Buat akun untuk memesan makanan dan memberi rating.</p>

                <?php if (!empty($error)) : ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($error as $pesan) : ?>
                                <li><?= e($pesan); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL; ?>/akun/register" method="POST">
                    <?= Auth::csrfField(); ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username"
                                   value="<?= e($old['username']); ?>" maxlength="50" required>
                            <div class="form-text">3–50 karakter: huruf, angka, titik, garis bawah.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="nama" class="form-label">Nama lengkap</label>
                            <input type="text" class="form-control" id="nama" name="nama"
                                   value="<?= e($old['nama']); ?>" maxlength="100" required>
                        </div>

                        <div class="col-md-6">
                            <label for="no_hp" class="form-label">Nomor HP</label>
                            <input type="text" class="form-control" id="no_hp" name="no_hp"
                                   value="<?= e($old['no_hp']); ?>" inputmode="numeric" maxlength="20" required>
                            <div class="form-text">10–20 digit angka.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   minlength="8" autocomplete="new-password" required>
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="password_konfirmasi" class="form-label">Ulangi password</label>
                            <input type="password" class="form-control" id="password_konfirmasi"
                                   name="password_konfirmasi" minlength="8" autocomplete="new-password" required>
                        </div>

                        <div class="col-12">
                            <label for="alamat" class="form-label">Alamat pengiriman (opsional)</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="2"
                                      maxlength="500"><?= e($old['alamat']); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 mt-4">Daftar</button>
                </form>

                <p class="text-center text-muted small mt-4 mb-0">
                    Sudah punya akun?
                    <a href="<?= BASE_URL; ?>/akun/login">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</main>
