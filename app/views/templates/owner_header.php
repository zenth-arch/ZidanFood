<?php
$pengguna = Auth::user();
$namaToko = pengaturan_toko('nama_toko', APP_NAME);
$pathSekarang = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$aktif = static function ($potongan) use ($pathSekarang) {
    return strpos($pathSekarang, $potongan) !== false ? 'active' : '';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul ?? 'Panel Owner'); ?> | <?= e($namaToko); ?></title>
    <link rel="stylesheet" href="<?= BASE_URL; ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL; ?>/css/style.css?v=11">
</head>
<body class="owner-body">
<header class="owner-topbar">
    <div class="d-flex align-items-center gap-3">
        <a class="brand brand-light" href="<?= BASE_URL; ?>/owner">
            <span class="brand-mark">TM</span>
            <span class="brand-text">Panel Owner</span>
        </a>
        <span class="owner-badge d-none d-md-inline"><?= e($namaToko); ?></span>
    </div>

    <div class="d-flex align-items-center gap-2">
        <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL; ?>">Lihat Toko</a>
        <?php if ($pengguna) : ?>
            <span class="text-white-50 d-none d-md-inline small"><?= e($pengguna['nama']); ?></span>
            <form action="<?= BASE_URL; ?>/akun/logout" method="POST" class="d-inline">
                <?= Auth::csrfField(); ?>
                <button type="submit" class="btn btn-sm btn-light">Logout</button>
            </form>
        <?php endif; ?>
    </div>
</header>

<div class="container-fluid">
    <div class="row">
        <aside class="col-lg-2 owner-sidebar">
            <div class="owner-store">
                <span class="owner-store-mark" aria-hidden="true"><?= e(mb_substr($namaToko, 0, 1)); ?></span>
                <span class="owner-store-text">
                    <span class="owner-store-label">Toko</span>
                    <strong class="owner-store-name" title="<?= e($namaToko); ?>"><?= e($namaToko); ?></strong>
                </span>
            </div>

            <nav class="owner-nav">
                <a class="<?= $aktif('/owner/') === '' && preg_match('#/owner/?$#', $pathSekarang) ? 'active' : ''; ?>"
                   href="<?= BASE_URL; ?>/owner"><?= ikon('dashboard'); ?><span>Dashboard</span></a>
                <a class="<?= $aktif('ownermenu'); ?>" href="<?= BASE_URL; ?>/ownermenu"><?= ikon('menu'); ?><span>Menu</span></a>
                <a class="<?= $aktif('ownerkategori'); ?>" href="<?= BASE_URL; ?>/ownerkategori"><?= ikon('kategori'); ?><span>Kategori</span></a>
                <a class="<?= $aktif('ownertopping'); ?>" href="<?= BASE_URL; ?>/ownertopping"><?= ikon('topping'); ?><span>Topping</span></a>
                <a class="<?= $aktif('ownerpesanan'); ?>" href="<?= BASE_URL; ?>/ownerpesanan"><?= ikon('pesanan'); ?><span>Pesanan</span></a>
                <a class="<?= $aktif('ownerpelanggan'); ?>" href="<?= BASE_URL; ?>/ownerpelanggan"><?= ikon('pelanggan'); ?><span>Pelanggan</span></a>
                <a class="<?= $aktif('ownerrating'); ?>" href="<?= BASE_URL; ?>/ownerrating"><?= ikon('rating'); ?><span>Rating</span></a>
                <a class="<?= $aktif('ownerlaporan'); ?>" href="<?= BASE_URL; ?>/ownerlaporan"><?= ikon('laporan'); ?><span>Laporan</span></a>
                <a class="<?= $aktif('ownerpengaturan'); ?>" href="<?= BASE_URL; ?>/ownerpengaturan"><?= ikon('pengaturan'); ?><span>Pengaturan</span></a>
            </nav>
        </aside>

        <main class="col-lg-10 owner-main">
            <div class="flash-wrap flash-wrap-owner">
                <?php Flasher::show(); ?>
            </div>
