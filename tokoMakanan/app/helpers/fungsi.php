<?php

function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

/**
 * Ikon kaca pembesar untuk tombol pencarian (SVG inline, tanpa library).
 */
function ikon_cari($ukuran = 18)
{
    $ukuran = (int) $ukuran;

    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $ukuran . '" height="' . $ukuran . '"'
        . ' fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">'
        . '<path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115'
        . 'l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1z'
        . 'M12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/></svg>';
}

/**
 * Ikon garis untuk panel owner (SVG inline, tanpa library ikon).
 * Ikon mewarisi warna teks induknya lewat `currentColor`.
 *
 * @param string $nama   dashboard|menu|kategori|topping|pesanan|pelanggan|rating|laporan|pengaturan|tambah|dompet|jam|verifikasi
 * @param int    $ukuran Sisi ikon dalam piksel.
 * @param string $kelas  Kelas CSS tambahan.
 */
function ikon($nama, $ukuran = 18, $kelas = '')
{
    $bentuk = [
        'dashboard' => '<rect x="3" y="3" width="7.5" height="7.5" rx="2"/>'
            . '<rect x="13.5" y="3" width="7.5" height="7.5" rx="2"/>'
            . '<rect x="3" y="13.5" width="7.5" height="7.5" rx="2"/>'
            . '<rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2"/>',
        'menu' => '<path d="M6 3v7a2 2 0 0 0 2 2 2 2 0 0 0 2-2V3"/>'
            . '<path d="M8 12v9"/>'
            . '<path d="M16.5 3c-1.7 0-2.8 2.2-2.8 5s1.1 4 2.8 4 2.8-1.2 2.8-4-1.1-5-2.8-5Z"/>'
            . '<path d="M16.5 12v9"/>',
        'kategori' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/>'
            . '<circle cx="7.5" cy="7.5" r="1.3"/>',
        'topping' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 8v8M8 12h8"/>',
        'pesanan' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2Z"/>'
            . '<path d="M9 8h6M9 12h6M9 16h3"/>',
        'pelanggan' => '<circle cx="12" cy="8" r="3.6"/>'
            . '<path d="M4.5 20.5c.6-4 3.7-6 7.5-6s6.9 2 7.5 6"/>',
        'rating' => '<path d="m12 3.2 2.7 5.4 6 .9-4.3 4.2 1 5.9-5.4-2.8-5.4 2.8 1-5.9L3.3 9.5l6-.9Z"/>',
        'laporan' => '<rect x="3" y="12" width="4" height="8" rx="1"/>'
            . '<rect x="10" y="6" width="4" height="14" rx="1"/>'
            . '<rect x="17" y="9" width="4" height="11" rx="1"/>',
        'pengaturan' => '<circle cx="12" cy="12" r="3"/>'
            . '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2Z"/>',
        'tambah' => '<path d="M12 5v14M5 12h14"/>',
        'dompet' => '<rect x="3" y="6" width="18" height="13" rx="3"/>'
            . '<path d="M3 10h18M16 14.5h2"/>',
        'jam' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'verifikasi' => '<circle cx="12" cy="12" r="8.5"/><path d="m8.5 12.3 2.4 2.4 4.6-5"/>',
    ];

    if (!isset($bentuk[$nama])) {
        return '';
    }

    $ukuran = max(12, min(48, (int) $ukuran));
    $kelas = trim('ikon ' . $kelas);

    return '<svg class="' . e($kelas) . '" width="' . $ukuran . '" height="' . $ukuran . '"'
        . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"'
        . ' stroke-linecap="round" stroke-linejoin="round"'
        . ' aria-hidden="true" focusable="false">' . $bentuk[$nama] . '</svg>';
}

function rupiah($angka)
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

function tanggal_id($waktu)
{
    $ts = strtotime((string) $waktu);

    if ($ts === false) {
        return '-';
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function tanggal_waktu_id($waktu)
{
    $ts = strtotime((string) $waktu);

    if ($ts === false) {
        return '-';
    }

    return tanggal_id($waktu) . ' ' . date('H:i', $ts);
}

function status_pesanan_label($status)
{
    $peta = [
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'dimasak'             => 'Dimasak',
        'siap'                => 'Siap',
        'diantar'             => 'Diantar',
        'diterima'            => 'Diterima',
        'dibatalkan'          => 'Dibatalkan',
        'ditolak'             => 'Ditolak',
    ];

    return $peta[$status] ?? 'Tidak diketahui';
}

function status_pesanan_kelas($status)
{
    $peta = [
        'menunggu_konfirmasi' => 'secondary',
        'dimasak'             => 'warning',
        'siap'                => 'info',
        'diantar'             => 'primary',
        'diterima'            => 'success',
        'dibatalkan'          => 'secondary',
        'ditolak'             => 'danger',
    ];

    return $peta[$status] ?? 'secondary';
}

function badge_pesanan($status)
{
    return '<span class="badge text-bg-' . status_pesanan_kelas($status) . '">'
        . e(status_pesanan_label($status)) . '</span>';
}

function status_bayar_label($status)
{
    $peta = [
        'belum_bayar'         => 'Belum Bayar',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'lunas'               => 'Lunas',
        'ditolak'             => 'Ditolak',
    ];

    return $peta[$status] ?? 'Tidak diketahui';
}

function status_bayar_kelas($status)
{
    $peta = [
        'belum_bayar'         => 'secondary',
        'menunggu_verifikasi' => 'warning',
        'lunas'               => 'success',
        'ditolak'             => 'danger',
    ];

    return $peta[$status] ?? 'secondary';
}

function badge_bayar($status)
{
    return '<span class="badge text-bg-' . status_bayar_kelas($status) . '">'
        . e(status_bayar_label($status)) . '</span>';
}

function metode_bayar_label($metode)
{
    $peta = [
        'cod'      => 'COD (Bayar di Tempat)',
        'qris'     => 'QRIS',
        'ewallet'  => 'E-Wallet',
        'transfer' => 'Transfer Bank',
    ];

    return $peta[$metode] ?? ucfirst((string) $metode);
}

function penyedia_bayar_label($penyedia)
{
    $peta = [
        'gopay'     => 'GoPay',
        'ovo'       => 'OVO',
        'dana'      => 'DANA',
        'shopeepay' => 'ShopeePay',
    ];

    return $peta[$penyedia] ?? ucfirst((string) $penyedia);
}

function menu_foto_url($foto)
{
    if (!empty($foto)) {
        return BASE_URL . '/uploads/menu/' . rawurlencode($foto);
    }

    return BASE_URL . '/img/no-food.svg';
}

function bukti_bayar_url($foto)
{
    if (!empty($foto)) {
        return BASE_URL . '/uploads/bukti/' . rawurlencode($foto);
    }

    return '';
}

function potong_teks($teks, $panjang = 100)
{
    $teks = trim((string) $teks);

    if (mb_strlen($teks) <= $panjang) {
        return $teks;
    }

    return mb_substr($teks, 0, $panjang) . '…';
}

function stok_info($stok)
{
    $stok = (int) $stok;

    if ($stok <= 0) {
        return ['label' => 'Habis', 'kelas' => 'danger'];
    }

    if ($stok <= 5) {
        return ['label' => 'Menipis (' . $stok . ')', 'kelas' => 'warning'];
    }

    return ['label' => 'Tersedia (' . $stok . ')', 'kelas' => 'success'];
}

function ikon_status($status)
{
    $peta = [
        'menunggu_konfirmasi' => '⏳',
        'dimasak'             => '🍳',
        'siap'                => '✅',
        'diantar'             => '🛵',
        'diterima'            => '📦',
        'dibatalkan'          => '✖',
        'ditolak'             => '⛔',
    ];

    return $peta[$status] ?? '•';
}

function pengaturan_toko($kunci, $default = null)
{
    static $model = null;

    if ($model === null) {
        require_once __DIR__ . '/../models/Pengaturan_model.php';
        $model = new Pengaturan_model;
    }

    return $model->get($kunci, $default);
}

function bintang($nilai)
{
    $nilai = max(0, min(5, (int) round((float) $nilai)));
    return str_repeat('★', $nilai) . str_repeat('☆', 5 - $nilai);
}
