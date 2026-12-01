<?php
$queryTambahan = [
    'dari'   => $dari,
    'sampai' => $sampai,
];
$baseUrl = BASE_URL . '/ownerlaporan';
$labelItem = 'pesanan';
?>
<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Laporan</h1>
            <p class="text-muted mb-0">Rekap pesanan dan pendapatan lunas pada rentang tanggal.</p>
        </div>
    </div>

    <div class="admin-card p-3 p-md-4 mb-4">
        <form class="row g-2 align-items-end" action="<?= BASE_URL; ?>/ownerlaporan" method="GET">
            <div class="col-md-3">
                <label for="dari" class="form-label small">Dari tanggal</label>
                <input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari); ?>">
            </div>
            <div class="col-md-3">
                <label for="sampai" class="form-label small">Sampai tanggal</label>
                <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai); ?>">
            </div>
            <div class="col-md-3">
                <button class="btn btn-brand" type="submit">Tampilkan</button>
                <a class="btn btn-outline-secondary" href="<?= BASE_URL; ?>/ownerlaporan">Hari Ini</a>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-label">Jumlah Pesanan</div>
                <div class="stat-value"><?= (int) $rekap['jumlah']; ?></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-label">Pendapatan Lunas</div>
                <div class="stat-value"><?= rupiah($rekap['pendapatan']); ?></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-label">Pesanan Selesai</div>
                <div class="stat-value"><?= (int) $rekap['selesai']; ?></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-label">Batal / Ditolak</div>
                <div class="stat-value"><?= (int) $rekap['batal']; ?></div>
            </div>
        </div>
    </div>

    <div class="admin-card p-3 p-md-4">
        <h2 class="h6 fw-bold mb-3">Daftar Pesanan</h2>

        <?php if (empty($daftar)) : ?>
            <p class="text-muted mb-0">Tidak ada pesanan pada rentang tanggal ini.</p>
        <?php else : ?>
            <div class="table-responsive border rounded">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $p) : ?>
                            <tr>
                                <td class="fw-semibold">
                                    <a class="text-decoration-none"
                                       href="<?= BASE_URL; ?>/ownerpesanan/detail/<?= (int) $p['id']; ?>">
                                        <?= e($p['kode']); ?>
                                    </a>
                                </td>
                                <td class="text-nowrap"><?= e(tanggal_waktu_id($p['created_at'])); ?></td>
                                <td><?= e($p['nama_pelanggan']); ?></td>
                                <td><?= rupiah($p['total']); ?></td>
                                <td><?= badge_bayar($p['status_bayar']); ?></td>
                                <td><?= badge_pesanan($p['status']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php require __DIR__ . '/../templates/pagination.php'; ?>
        <?php endif; ?>
    </div>
</main>
