<?php
$pengguna = Auth::user();
$jumlahKeranjang = isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang']) ? count($_SESSION['keranjang']) : 0;
$namaToko = pengaturan_toko('nama_toko', APP_NAME);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul ?? 'Beranda'); ?> | <?= e($namaToko); ?></title>
    <link rel="stylesheet" href="<?= BASE_URL; ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL; ?>/css/style.css?v=11">
</head>
<body>
<header class="site-header">
    <div class="container header-main">
        <a class="brand" href="<?= BASE_URL; ?>">
            <span class="brand-mark">TM</span>
            <span class="brand-text"><?= e($namaToko); ?></span>
        </a>

        <nav class="main-nav d-none d-lg-flex">
            <a href="<?= BASE_URL; ?>">Katalog</a>
            <?php if ($pengguna && $pengguna['role'] === 'pelanggan') : ?>
                <a href="<?= BASE_URL; ?>/pesanan">Pesanan Saya</a>
            <?php endif; ?>
            <?php if ($pengguna && $pengguna['role'] === 'owner') : ?>
                <a href="<?= BASE_URL; ?>/owner">Panel Owner</a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <form class="header-search d-none d-md-flex" action="<?= BASE_URL; ?>" method="GET" role="search">
                <input type="search" class="form-control" name="cari" placeholder="Cari makanan..."
                       aria-label="Cari makanan" value="<?= e($keyword ?? ''); ?>">
                <button class="btn btn-brand btn-cari" type="submit" aria-label="Cari" title="Cari">
                    <?= ikon_cari(); ?>
                </button>
            </form>

            <?php if ($pengguna && $pengguna['role'] === 'pelanggan') : ?>
                <a class="cart-btn" href="<?= BASE_URL; ?>/keranjang" title="Keranjang">
                    <span aria-hidden="true">🛒</span>
                    <?php if ($jumlahKeranjang > 0) : ?>
                        <span class="cart-count"><?= $jumlahKeranjang; ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if ($pengguna) : ?>
                <div class="dropdown">
                    <button class="btn btn-outline-brand btn-sm dropdown-toggle" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                        <?= e($pengguna['nama']); ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <?php if ($pengguna['role'] === 'owner') : ?>
                            <li><a class="dropdown-item" href="<?= BASE_URL; ?>/owner">Dashboard Owner</a></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL; ?>/ownermenu">Kelola Menu</a></li>
                        <?php else : ?>
                            <li><a class="dropdown-item" href="<?= BASE_URL; ?>/akun/profil">Profil Saya</a></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL; ?>/pesanan">Pesanan Saya</a></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL; ?>/keranjang">Keranjang</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= BASE_URL; ?>/akun/logout" method="POST" class="px-2">
                                <?= Auth::csrfField(); ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100">Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php else : ?>
                <a class="btn btn-outline-brand btn-sm" href="<?= BASE_URL; ?>/akun/login">Masuk</a>
                <a class="btn btn-brand btn-sm" href="<?= BASE_URL; ?>/akun/register">Daftar</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="mobile-nav <?= $pengguna ? 'd-lg-none' : 'd-md-none'; ?>">
        <div class="container">
            <a href="<?= BASE_URL; ?>">Katalog</a>

            <form class="mobile-search d-md-none" action="<?= BASE_URL; ?>" method="GET" role="search">
                <input type="search" class="form-control" name="cari" placeholder="Cari makanan..."
                       aria-label="Cari makanan" value="<?= e($keyword ?? ''); ?>">
                <button class="btn btn-brand btn-cari" type="submit" aria-label="Cari" title="Cari">
                    <?= ikon_cari(16); ?>
                </button>
            </form>

            <?php if ($pengguna && $pengguna['role'] === 'pelanggan') : ?>
                <a class="d-none d-md-inline" href="<?= BASE_URL; ?>/pesanan">Pesanan</a>
                <a class="d-none d-md-inline" href="<?= BASE_URL; ?>/keranjang">Keranjang (<?= $jumlahKeranjang; ?>)</a>
            <?php endif; ?>
            <?php if ($pengguna && $pengguna['role'] === 'owner') : ?>
                <a class="d-none d-md-inline" href="<?= BASE_URL; ?>/owner">Panel Owner</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="container flash-wrap">
    <?php Flasher::show(); ?>
</div>
