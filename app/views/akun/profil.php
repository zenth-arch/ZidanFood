<main class="container page-shell">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
                <div>
                    <h1 class="page-title mb-1">Profil Saya</h1>
                    <p class="text-muted mb-0">Kelola data pengiriman dan keamanan akun.</p>
                </div>
                <?php if (Auth::isPelanggan()) : ?>
                    <a class="btn btn-outline-brand btn-sm" href="<?= BASE_URL; ?>/pesanan">Pesanan Saya</a>
                <?php endif; ?>
            </div>

            <?php if (!empty($error)) : ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($error as $pesan) : ?>
                            <li><?= e($pesan); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="admin-card p-4" action="<?= BASE_URL; ?>/akun/profil" method="POST">
                <?= Auth::csrfField(); ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" value="<?= e($user['username']); ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Peran</label>
                        <input type="text" class="form-control" value="<?= e($user['role']); ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label for="nama" class="form-label">Nama lengkap</label>
                        <input type="text" class="form-control" id="nama" name="nama"
                               value="<?= e($user['nama']); ?>" maxlength="100" required>
                    </div>
                    <div class="col-md-6">
                        <label for="no_hp" class="form-label">Nomor HP</label>
                        <input type="text" class="form-control" id="no_hp" name="no_hp"
                               value="<?= e($user['no_hp']); ?>" inputmode="numeric" maxlength="20" required>
                    </div>
                    <div class="col-12">
                        <label for="alamat" class="form-label">Alamat pengiriman</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="3"
                                  maxlength="500"><?= e($user['alamat'] ?? ''); ?></textarea>
                    </div>
                </div>

                <hr class="my-4">

                <h2 class="h6 fw-bold">Ganti Password</h2>
                <p class="text-muted small">Kosongkan bila tidak ingin mengganti password.</p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="password_baru" class="form-label">Password baru</label>
                        <input type="password" class="form-control" id="password_baru" name="password_baru"
                               minlength="8" autocomplete="new-password">
                    </div>
                    <div class="col-md-6">
                        <label for="password_konfirmasi" class="form-label">Ulangi password baru</label>
                        <input type="password" class="form-control" id="password_konfirmasi"
                               name="password_konfirmasi" minlength="8" autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" class="btn btn-brand mt-4">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</main>
