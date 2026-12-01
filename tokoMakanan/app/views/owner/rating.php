<?php
$queryTambahan = [];
$baseUrl = BASE_URL . '/ownerrating';
$labelItem = 'ulasan';
?>
<main>
    <div class="owner-page-head">
        <div>
            <h1 class="page-title mb-1">Rating &amp; Feedback</h1>
            <p class="text-muted mb-0">Masukan pelanggan setelah pesanan diterima.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-4">
            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3">Rekap per Menu</h2>

                <?php if (empty($rekap)) : ?>
                    <p class="text-muted mb-0">Belum ada rating.</p>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 rekap-table">
                            <thead>
                                <tr>
                                    <th>Menu</th>
                                    <th>Rata-rata</th>
                                    <th>Ulasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rekap as $r) : ?>
                                    <tr>
                                        <td><?= e($r['nama']); ?></td>
                                        <td>
                                            <span class="stars"><?= bintang($r['rata']); ?></span>
                                            <span class="small text-muted"><?= e($r['rata']); ?></span>
                                        </td>
                                        <td><?= (int) $r['jumlah']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="admin-card p-4">
                <h2 class="h6 fw-bold mb-3">Ulasan Terbaru</h2>

                <?php if (empty($daftar)) : ?>
                    <p class="text-muted mb-0">Belum ada ulasan dari pelanggan.</p>
                <?php else : ?>
                    <?php foreach ($daftar as $r) : ?>
                        <div class="review-item">
                            <div class="d-flex justify-content-between gap-2 flex-wrap">
                                <div>
                                    <span class="review-name"><?= e($r['nama_pelanggan']); ?></span>
                                    <span class="text-muted small">&middot; <?= e($r['nama_menu']); ?></span>
                                </div>
                                <span class="review-date"><?= e(tanggal_waktu_id($r['created_at'])); ?></span>
                            </div>
                            <div class="stars"><?= bintang($r['bintang']); ?></div>
                            <?php if (!empty($r['komentar'])) : ?>
                                <p class="mb-0 mt-1"><?= nl2br(e($r['komentar'])); ?></p>
                            <?php else : ?>
                                <p class="text-muted mb-0 mt-1">Tanpa komentar.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <?php require __DIR__ . '/../templates/pagination.php'; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
