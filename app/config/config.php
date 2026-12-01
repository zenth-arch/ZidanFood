<?php

// Nama aplikasi
define('APP_NAME', 'Toko Makanan');

// Base URL. Biarkan kosong agar dideteksi otomatis.
// Isi manual bila perlu, contoh: 'http://localhost/database/tokoMakanan/public'
define('BASE_URL_MANUAL', getenv('TM_BASE_URL') ?: '');

// Koneksi database
define('DB_HOST', getenv('TM_DB_HOST') ?: 'localhost');
define('DB_USER', getenv('TM_DB_USER') ?: 'root');
define('DB_PASS', getenv('TM_DB_PASS') === false ? '' : getenv('TM_DB_PASS'));
define('DB_NAME', getenv('TM_DB_NAME') ?: 'toko_makanan');

// Batas ukuran unggahan (byte)
define('UPLOAD_MAKS_BYTE', 2 * 1024 * 1024);

if (BASE_URL_MANUAL !== '') {
    define('BASE_URL', rtrim(BASE_URL_MANUAL, '/'));
} else {
    $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $skrip = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $folder = rtrim(str_replace('\\', '/', dirname($skrip)), '/');

    define('BASE_URL', $skema . '://' . $host . $folder);
}
