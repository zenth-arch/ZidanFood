<?php
$queryTambahan = [];

if ($keyword !== '') {
    $queryTambahan['cari'] = $keyword;
}

if ($status !== '') {
    $queryTambahan['status'] = $status;
}

$baseUrl = BASE_URL . '/ownerpelanggan';
$labelItem = 'pelanggan';
?>
<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Pelanggan</h1>
            <p class="text-muted mb-0">Daftar akun pelanggan yang terdaftar beserta ringkasan belanjanya.</p>
        </div>
    </div>

    <div class="admin-card p-3 p-md-4">
        <form class="row g-2 mb-3" action="<?= BASE_URL; ?>/ownerpelanggan" method="GET">
            <div class="col-md-5">
                <input type="search" class="form-control" name="cari"
                       placeholder="Cari nama, username, atau no HP..."
                       value="<?= e($keyword); ?>">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">Semua status</option>
                    <option value="aktif" <?= $status === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-brand" type="submit">Cari</button>
            </div>
            <?php if ($keyword !== '' || $status !== '') : ?>
                <div class="col-auto">
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL; ?>/ownerpelanggan">Reset</a>
                </div>
            <?php endif; ?>
        </form>

        <?php if (empty($daftar)) : ?>
            <div class="alert alert-light border mb-0">
                <?= ($keyword !== '' || $status !== '')
                    ? 'Tidak ada pelanggan yang cocok dengan pencarian.'
                    : 'Belum ada pelanggan yang mendaftar.'; ?>
            </div>
        <?php else : ?>
            <div class="table-responsive border rounded">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>No HP</th>
                            <th class="text-center">Pesanan</th>
                            <th>Total Belanja</th>
                            <th>Terakhir Pesan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $p) : ?>
                            <?php $aktif = (int) $p['aktif'] === 1; ?>
                            <tr class="<?= $aktif ? '' : 'text-muted'; ?>">
                                <td>
                                    <div class="fw-semibold"><?= e($p['nama']); ?></div>
                                    <?php if (!$aktif) : ?>
                                        <span class="badge text-bg-secondary">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($p['username']); ?></td>
                                <td class="text-nowrap"><?= e($p['no_hp']); ?></td>
                                <td class="text-center"><?= (int) $p['jumlah_pesanan']; ?></td>
                                <td class="text-nowrap"><?= rupiah($p['total_belanja']); ?></td>
                                <td class="text-nowrap">
                                    <?= !empty($p['pesanan_terakhir'])
                                        ? e(tanggal_waktu_id($p['pesanan_terakhir']))
                                        : '<span class="text-muted">Belum pernah</span>'; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-brand"
                                       href="<?= BASE_URL; ?>/ownerpelanggan/detail/<?= (int) $p['id']; ?>">Detail</a>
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
