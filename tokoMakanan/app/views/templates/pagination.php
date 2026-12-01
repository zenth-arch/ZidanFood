<?php
$queryTambahan = $queryTambahan ?? [];
$labelItem = $labelItem ?? 'data';
$baseUrl = $baseUrl ?? BASE_URL;
$buatURL = function ($halamanTujuan) use ($baseUrl, $queryTambahan) {
    $query = $queryTambahan;
    $query['halaman'] = $halamanTujuan;
    return $baseUrl . '?' . http_build_query($query);
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <small class="text-muted">
        Menampilkan <?= $total > 0 ? $offset + 1 : 0; ?>&ndash;<?= min($offset + $perHalaman, $total); ?>
        dari <?= $total; ?> <?= e($labelItem); ?>
    </small>

    <?php if ($totalHalaman > 1) : ?>
        <nav aria-label="Navigasi halaman">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $halaman <= 1 ? 'disabled' : ''; ?>">
                    <?php if ($halaman <= 1) : ?>
                        <span class="page-link">Sebelumnya</span>
                    <?php else : ?>
                        <a class="page-link" href="<?= e($buatURL($halaman - 1)); ?>">Sebelumnya</a>
                    <?php endif; ?>
                </li>
                <li class="page-item disabled">
                    <span class="page-link">Halaman <?= $halaman; ?> dari <?= $totalHalaman; ?></span>
                </li>
                <li class="page-item <?= $halaman >= $totalHalaman ? 'disabled' : ''; ?>">
                    <?php if ($halaman >= $totalHalaman) : ?>
                        <span class="page-link">Berikutnya</span>
                    <?php else : ?>
                        <a class="page-link" href="<?= e($buatURL($halaman + 1)); ?>">Berikutnya</a>
                    <?php endif; ?>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
