<?php
$queryTambahan = [];

foreach (['status', 'bayar', 'dari', 'sampai', 'cari'] as $kunci) {
    if (!empty($filter[$kunci])) {
        $queryTambahan[$kunci] = $filter[$kunci];
    }
}

$baseUrl = BASE_URL . '/ownerpesanan';
$labelItem = 'pesanan';
?>
<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Pesanan Masuk</h1>
            <p class="text-muted mb-0">Terima pesanan, verifikasi pembayaran, dan pantau status otomatis.</p>
        </div>
    </div>

    <div class="admin-card p-3 p-md-4 mb-4">
        <form class="row g-2" action="<?= BASE_URL; ?>/ownerpesanan" method="GET">
            <div class="col-md-3">
                <input type="search" class="form-control" name="cari" placeholder="Kode pesanan / nama pelanggan"
                       value="<?= e($filter['cari']); ?>">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">Semua status</option>
                    <?php foreach (['menunggu_konfirmasi', 'dimasak', 'siap', 'diantar', 'diterima', 'dibatalkan', 'ditolak'] as $s) : ?>
                        <option value="<?= e($s); ?>" <?= $filter['status'] === $s ? 'selected' : ''; ?>>
                            <?= e(status_pesanan_label($s)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="bayar">
                    <option value="">Semua bayar</option>
                    <?php foreach (['belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak'] as $s) : ?>
                        <option value="<?= e($s); ?>" <?= $filter['bayar'] === $s ? 'selected' : ''; ?>>
                            <?= e(status_bayar_label($s)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="dari" value="<?= e($filter['dari']); ?>" aria-label="Dari tanggal">
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="sampai" value="<?= e($filter['sampai']); ?>" aria-label="Sampai tanggal">
            </div>
            <div class="col-md-1 d-flex gap-2">
                <button class="btn btn-brand" type="submit">Filter</button>
            </div>
        </form>
        <a class="small d-inline-block mt-2" href="<?= BASE_URL; ?>/ownerpesanan">Reset filter</a>
    </div>

    <div class="admin-card p-3 p-md-4">
        <?php if (empty($daftar)) : ?>
            <div class="alert alert-light border mb-0">Tidak ada pesanan yang cocok dengan filter.</div>
        <?php else : ?>
            <div class="table-responsive border rounded">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Metode</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $p) : ?>
                            <tr>
                                <td class="fw-semibold"><?= e($p['kode']); ?></td>
                                <td class="text-nowrap"><?= e(tanggal_waktu_id($p['created_at'])); ?></td>
                                <td><?= e($p['nama_pelanggan']); ?></td>
                                <td><?= rupiah($p['total']); ?></td>
                                <td><?= e(metode_bayar_label($p['metode_bayar'])); ?></td>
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
</main>
