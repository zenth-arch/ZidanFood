<?php
$queryTambahan = [];
$baseUrl = BASE_URL . '/ownerpelanggan/detail/' . (int) $pelanggan['id'];
$labelItem = 'pesanan';

$aktif = (int) $pelanggan['aktif'] === 1;
$bolehHapus = (int) $riwayat['pesanan'] === 0 && (int) $riwayat['rating'] === 0;
?>
<main>
    <div class="owner-page-head">
        <div>
            <a class="small text-decoration-none" href="<?= BASE_URL; ?>/ownerpelanggan">&larr; Kembali ke daftar pelanggan</a>
            <h1 class="page-title mb-1 mt-1">
                <?= e($pelanggan['nama']); ?>
                <span class="badge align-middle <?= $aktif ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                    <?= $aktif ? 'Aktif' : 'Nonaktif'; ?>
                </span>
            </h1>
            <p class="text-muted mb-0">
                @<?= e($pelanggan['username']); ?>
                &middot; terdaftar <?= e(tanggal_waktu_id($pelanggan['created_at'])); ?>
            </p>
        </div>
    </div>

    <?php if (!empty($passwordBaru)) : ?>
        <div class="alert alert-success">
            <strong>Password baru: <code><?= e($passwordBaru); ?></code></strong>
            <p class="mb-0 mt-2 small">
                Catat dan berikan password ini kepada pelanggan sekarang. Demi keamanan,
                password hanya ditampilkan sekali di halaman ini dan tidak bisa dilihat lagi setelah halaman dimuat ulang.
            </p>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="admin-card p-4 mb-4">
                <h2 class="h6 fw-bold mb-3">Informasi Akun</h2>

                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted fw-normal">Nama</dt>
                    <dd class="col-7 fw-semibold"><?= e($pelanggan['nama']); ?></dd>

                    <dt class="col-5 text-muted fw-normal">Username</dt>
                    <dd class="col-7"><?= e($pelanggan['username']); ?></dd>

                    <dt class="col-5 text-muted fw-normal">No HP</dt>
                    <dd class="col-7"><?= e($pelanggan['no_hp']); ?></dd>

                    <dt class="col-5 text-muted fw-normal">Alamat</dt>
                    <dd class="col-7">
                        <?= !empty($pelanggan['alamat']) ? nl2br(e($pelanggan['alamat'])) : '<span class="text-muted">Belum diisi</span>'; ?>
                    </dd>

                    <dt class="col-5 text-muted fw-normal">Terdaftar</dt>
                    <dd class="col-7"><?= e(tanggal_waktu_id($pelanggan['created_at'])); ?></dd>
                </dl>
            </div>

            <div class="admin-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <h2 class="h6 fw-bold mb-0">Status Akun</h2>
                    <span class="badge <?= $aktif ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                        <?= $aktif ? 'Aktif' : 'Nonaktif'; ?>
                    </span>
                </div>

                <p class="text-muted small mb-3">
                    <?= $aktif
                        ? 'Akun aktif: pelanggan bisa login dan membuat pesanan.'
                        : 'Akun nonaktif: pelanggan tidak bisa login, tetapi riwayat pesanan tetap tersimpan.'; ?>
                </p>

                <?php if ($aktif) : ?>
                    <?php if ((int) $statistik['aktif'] > 0) : ?>
                        <div class="alert alert-warning small mb-0">
                            Masih ada <?= (int) $statistik['aktif']; ?> pesanan berjalan. Selesaikan pesanan tersebut
                            sebelum menonaktifkan akun.
                        </div>
                    <?php else : ?>
                        <form action="<?= BASE_URL; ?>/ownerpelanggan/nonaktifkan" method="POST"
                              data-konfirmasi="Pelanggan tidak akan bisa login dan memesan sampai akun diaktifkan kembali. Riwayat pesanan tetap tersimpan."
                              data-konfirmasi-judul="Nonaktifkan akun?"
                              data-konfirmasi-aksi="Ya, nonaktifkan">
                            <?= Auth::csrfField(); ?>
                            <input type="hidden" name="id" value="<?= (int) $pelanggan['id']; ?>">
                            <button class="btn btn-outline-secondary w-100" type="submit">Nonaktifkan Akun</button>
                        </form>
                    <?php endif; ?>
                <?php else : ?>
                    <form action="<?= BASE_URL; ?>/ownerpelanggan/aktifkan" method="POST"
                          data-konfirmasi="Pelanggan akan bisa login dan memesan kembali."
                          data-konfirmasi-judul="Aktifkan akun?"
                          data-konfirmasi-aksi="Ya, aktifkan"
                          data-konfirmasi-tipe="primary">
                        <?= Auth::csrfField(); ?>
                        <input type="hidden" name="id" value="<?= (int) $pelanggan['id']; ?>">
                        <button class="btn btn-brand w-100" type="submit">Aktifkan Akun</button>
                    </form>
                <?php endif; ?>

                <hr>

                <?php if ($bolehHapus) : ?>
                    <form action="<?= BASE_URL; ?>/ownerpelanggan/hapus" method="POST"
                          data-konfirmasi="Akun akan dihapus permanen dan tidak bisa dikembalikan. Akun ini belum punya riwayat pesanan."
                          data-konfirmasi-judul="Hapus akun permanen?"
                          data-konfirmasi-aksi="Ya, hapus">
                        <?= Auth::csrfField(); ?>
                        <input type="hidden" name="id" value="<?= (int) $pelanggan['id']; ?>">
                        <button class="btn btn-outline-danger w-100" type="submit">Hapus Permanen</button>
                    </form>
                <?php else : ?>
                    <button class="btn btn-outline-danger w-100" type="button" disabled>Hapus Permanen</button>
                    <p class="text-muted small mb-0 mt-2">
                        Tidak bisa dihapus karena sudah punya <?= (int) $riwayat['pesanan']; ?> pesanan
                        dan <?= (int) $riwayat['rating']; ?> rating. Nonaktifkan akun ini jika pelanggan tidak aktif lagi.
                    </p>
                <?php endif; ?>
            </div>

            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-2">Password</h2>
                <p class="text-muted small mb-3">
                    Password pelanggan disimpan dalam bentuk hash satu arah, jadi isinya tidak bisa
                    dilihat oleh siapa pun, termasuk owner. Jika pelanggan lupa password, buatkan
                    password baru di sini.
                </p>

                <form action="<?= BASE_URL; ?>/ownerpelanggan/resetPassword" method="POST"
                      data-konfirmasi="Sistem akan membuat password baru secara acak. Password lama langsung tidak berlaku. Pastikan Anda mencatat password baru yang muncul setelah ini."
                      data-konfirmasi-judul="Reset password pelanggan?"
                      data-konfirmasi-aksi="Ya, reset"
                      data-konfirmasi-tipe="primary">
                    <?= Auth::csrfField(); ?>
                    <input type="hidden" name="id" value="<?= (int) $pelanggan['id']; ?>">
                    <button class="btn btn-outline-brand w-100" type="submit">Reset Password</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="row g-3 mb-1">
                <div class="col-sm-4">
                    <div class="stat-card">
                        <div class="stat-label">Total Pesanan</div>
                        <div class="stat-value"><?= (int) $statistik['jumlah']; ?></div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="stat-card">
                        <div class="stat-label">Total Belanja Lunas</div>
                        <div class="stat-value"><?= rupiah($statistik['total_lunas']); ?></div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="stat-card">
                        <div class="stat-label">Pesanan Terakhir</div>
                        <div class="stat-value stat-value-sm">
                            <?= !empty($statistik['terakhir'])
                                ? e(tanggal_waktu_id($statistik['terakhir']))
                                : 'Belum ada'; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-card p-3 p-md-4 mt-3">
                <h2 class="h6 fw-bold mb-3">Riwayat Pembelian</h2>

                <?php if (empty($daftar)) : ?>
                    <p class="text-muted mb-0">Pelanggan ini belum pernah membuat pesanan.</p>
                <?php else : ?>
                    <div class="table-responsive border rounded">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Tanggal</th>
                                    <th>Total</th>
                                    <th>Pembayaran</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftar as $p) : ?>
                                    <tr>
                                        <td class="fw-semibold text-nowrap"><?= e($p['kode']); ?></td>
                                        <td class="text-nowrap"><?= e(tanggal_waktu_id($p['created_at'])); ?></td>
                                        <td class="text-nowrap"><?= rupiah($p['total']); ?></td>
                                        <td><?= badge_bayar($p['status_bayar']); ?></td>
                                        <td><?= badge_pesanan($p['status']); ?></td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-brand"
                                               href="<?= BASE_URL; ?>/ownerpesanan/detail/<?= (int) $p['id']; ?>">Detail</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php require __DIR__ . '/../templates/pagination.php'; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
