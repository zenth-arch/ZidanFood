<?php
$queryTambahan = [];
$baseUrl = BASE_URL . '/pesanan';
$labelItem = 'pesanan';
?>
<main class="container page-shell">
    <div class="section-heading">
        <div>
            <h1 class="page-title mb-1">Pesanan Saya</h1>
            <p class="text-muted mb-0">Pantau status dan beri rating setelah makanan diterima.</p>
        </div>
        <a class="btn btn-outline-brand btn-sm" href="<?= BASE_URL; ?>">Pesan Lagi</a>
    </div>

    <?php if (empty($daftar)) : ?>
        <div class="admin-card p-5 text-center">
            <div class="display-6 mb-2">🧾</div>
            <h2 class="h5 mb-2">Belum ada pesanan</h2>
            <p class="text-muted mb-3">Yuk pesan makanan pertamamu.</p>
            <a class="btn btn-brand btn-sm" href="<?= BASE_URL; ?>">Lihat Menu</a>
        </div>
    <?php else : ?>
        <div class="admin-card p-3 p-md-4">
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
                                <td class="fw-semibold"><?= e($p['kode']); ?></td>
                                <td><?= e(tanggal_waktu_id($p['created_at'])); ?></td>
                                <td><?= rupiah($p['total']); ?></td>
                                <td>
                                    <div><?= e(metode_bayar_label($p['metode_bayar'])); ?></div>
                                    <?= badge_bayar($p['status_bayar']); ?>
                                </td>
                                <td><?= badge_pesanan($p['status']); ?></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-brand"
                                       href="<?= BASE_URL; ?>/pesanan/detail/<?= e($p['kode']); ?>">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php require __DIR__ . '/../templates/pagination.php'; ?>
        </div>
    <?php endif; ?>
</main>
