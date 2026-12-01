<?php
/**
 * Pengujian integrasi Toko Makanan.
 *
 * Satu-satunya seam adalah HTTP: skrip ini menjalankan server PHP built-in
 * yang menunjuk ke public/index.php, lalu memeriksa respons HTTP dan efeknya
 * pada database uji `toko_makanan_test` serta folder unggahan sementara.
 *
 * Jalankan: /opt/lampp/bin/php tests/run.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$akar = dirname(__DIR__);
$host = getenv('TM_TEST_HOST') ?: '127.0.0.1';
$port = (int) (getenv('TM_TEST_PORT') ?: 8099);
$baseUrl = 'http://' . $host . ':' . $port;
$namaDb = getenv('TM_TEST_DB') ?: 'toko_makanan_test';
$dbHost = getenv('TM_DB_HOST') ?: 'localhost';
$dbUser = getenv('TM_DB_USER') ?: 'root';
$dbPass = getenv('TM_DB_PASS') === false ? '' : getenv('TM_DB_PASS');
$folderUnggah = getenv('TM_TEST_UPLOAD') ?: sys_get_temp_dir() . '/tm_uploads_' . getmypid();
$logServer = sys_get_temp_dir() . '/tm_server_' . getmypid() . '.log';

/* ------------------------------------------------------------------ */
/* Pelaporan                                                          */
/* ------------------------------------------------------------------ */

$jumlahLulus = 0;
$jumlahGagal = 0;
$daftarGagal = [];

function check($kondisi, $label, $tambahan = '')
{
    global $jumlahLulus, $jumlahGagal, $daftarGagal;

    if ($kondisi) {
        $jumlahLulus++;
        echo "  \033[32mLULUS\033[0m  {$label}\n";
        return;
    }

    $jumlahGagal++;
    $daftarGagal[] = $label . ($tambahan !== '' ? ' — ' . $tambahan : '');
    echo "  \033[31mGAGAL\033[0m  {$label}" . ($tambahan !== '' ? " — {$tambahan}" : '') . "\n";
}

function contains($jarum, $jerami, $label)
{
    check(strpos((string) $jerami, (string) $jarum) !== false, $label, 'teks tidak ditemukan: ' . $jarum);
}

function tidakContains($jarum, $jerami, $label)
{
    check(strpos((string) $jerami, (string) $jarum) === false, $label, 'teks seharusnya tidak ada: ' . $jarum);
}

/* ------------------------------------------------------------------ */
/* Database uji                                                       */
/* ------------------------------------------------------------------ */

$pdo = new PDO(
    'mysql:host=' . $dbHost . ';charset=utf8mb4',
    $dbUser,
    $dbPass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$pdo->exec('DROP DATABASE IF EXISTS `' . $namaDb . '`');
$pdo->exec('CREATE DATABASE `' . $namaDb . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE `' . $namaDb . '`');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

$skema = file_get_contents(__DIR__ . '/schema.sql');

if ($skema === false) {
    fwrite(STDERR, "schema.sql tidak ditemukan.\n");
    exit(1);
}

$skema = preg_replace('/^\/\*!.*$/m', '', $skema);

foreach (preg_split('/;\s*\n/', $skema) as $pernyataan) {
    $pernyataan = trim($pernyataan);

    if ($pernyataan === '') {
        continue;
    }

    $pdo->exec($pernyataan);
}

$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

function q($sql, array $parameter = [])
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameter);
    return $stmt->fetchAll();
}

function q1($sql, array $parameter = [])
{
    $baris = q($sql, $parameter);
    return $baris[0] ?? null;
}

function nilai($sql, array $parameter = [])
{
    $baris = q1($sql, $parameter);

    if (!$baris) {
        return null;
    }

    return array_values($baris)[0];
}

/* Seed data uji */

$hashOwner = password_hash('owner123', PASSWORD_BCRYPT);

q(
    'INSERT INTO users (username, password, nama, no_hp, alamat, role) VALUES (?, ?, ?, ?, ?, ?)',
    ['owner', $hashOwner, 'Owner Uji', '081200000000', 'Jl. Toko 1', 'owner']
);

$pengaturan = [
    'nama_toko'            => 'Toko Makanan Uji',
    'ongkir'               => '5000',
    'durasi_siap_menit'    => '0',
    'durasi_diantar_menit' => '1',
    'qris_gambar'          => '',
    'ewallet_gopay'        => '081200000001',
    'ewallet_ovo'          => '081200000002',
    'ewallet_dana'         => '081200000003',
    'ewallet_shopeepay'    => '081200000004',
    'transfer_bank'        => 'BCA',
    'transfer_nomor'       => '1234567890',
    'transfer_atas_nama'   => 'Toko Uji',
];

foreach ($pengaturan as $kunci => $nilaiPengaturan) {
    q('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)', [$kunci, $nilaiPengaturan]);
}

$kategori = [];

foreach (['Makanan', 'Minuman', 'Camilan'] as $namaKategori) {
    q('INSERT INTO kategori (nama) VALUES (?)', [$namaKategori]);
    $kategori[$namaKategori] = (int) nilai('SELECT id FROM kategori WHERE nama = ?', [$namaKategori]);
}

$menu = [
    'nasi'    => ['Nasi Goreng Spesial', $kategori['Makanan'], 20000, 20],
    'ayam'    => ['Ayam Geprek Sambal Bawang', $kategori['Makanan'], 18000, 15],
    'teh'     => ['Es Teh Manis', $kategori['Minuman'], 5000, 50],
    'pisang'  => ['Pisang Goreng Keju', $kategori['Camilan'], 12000, 10],
];

foreach ($menu as $kunciMenu => $dataMenu) {
    q(
        'INSERT INTO menu (kategori_id, nama, deskripsi, harga, stok, aktif) VALUES (?, ?, ?, ?, ?, 1)',
        [$dataMenu[1], $dataMenu[0], 'Menu uji ' . $dataMenu[0], $dataMenu[2], $dataMenu[3]]
    );
    $menu[$kunciMenu][] = (int) nilai('SELECT id FROM menu WHERE nama = ?', [$dataMenu[0]]);
}

for ($i = 5; $i <= 9; $i++) {
    q(
        'INSERT INTO menu (kategori_id, nama, harga, stok, aktif) VALUES (?, ?, 7000, 5, 1)',
        [$kategori['Makanan'], 'Menu Uji ' . $i]
    );
}

q(
    'INSERT INTO menu (kategori_id, nama, harga, stok, aktif) VALUES (?, ?, 8000, 0, 1)',
    [$kategori['Makanan'], 'Menu Uji Habis']
);

$menuHabis = (int) nilai('SELECT id FROM menu WHERE nama = ?', ['Menu Uji Habis']);

$topping = [];

foreach ([['Telur', 5000, 50], ['Keju', 5000, 30], ['Sambal Ekstra', 0, 100]] as $dataTopping) {
    q('INSERT INTO topping (nama, harga, stok, aktif) VALUES (?, ?, ?, 1)', $dataTopping);
    $topping[$dataTopping[0]] = (int) nilai('SELECT id FROM topping WHERE nama = ?', [$dataTopping[0]]);
}

/* ------------------------------------------------------------------ */
/* Server                                                             */
/* ------------------------------------------------------------------ */

if (!is_dir($folderUnggah)) {
    mkdir($folderUnggah, 0777, true);
}

$perintah = escapeshellarg(PHP_BINARY)
    . ' -S ' . escapeshellarg($host . ':' . $port)
    . ' ' . escapeshellarg(__DIR__ . '/router.php');

$lingkungan = array_merge($_ENV, [
    'PATH'          => getenv('PATH') ?: '/usr/bin:/bin',
    'TM_DB_HOST'    => $dbHost,
    'TM_DB_USER'    => $dbUser,
    'TM_DB_PASS'    => $dbPass,
    'TM_DB_NAME'    => $namaDb,
    'TM_BASE_URL'   => $baseUrl,
    'TM_UPLOAD_DIR' => $folderUnggah,
]);

$proses = proc_open(
    $perintah,
    [
        0 => ['pipe', 'r'],
        1 => ['file', $logServer, 'a'],
        2 => ['file', $logServer, 'a'],
    ],
    $pipa,
    $akar,
    $lingkungan
);

if (!is_resource($proses)) {
    fwrite(STDERR, "Gagal menjalankan server pengujian.\n");
    exit(1);
}

$siap = false;

for ($percobaan = 0; $percobaan < 50; $percobaan++) {
    $socket = @fsockopen($host, $port, $kodeError, $pesanError, 0.2);

    if ($socket) {
        fclose($socket);
        $siap = true;
        break;
    }

    usleep(100000);
}

if (!$siap) {
    proc_terminate($proses);
    fwrite(STDERR, "Server pengujian tidak siap. Lihat {$logServer}.\n");
    exit(1);
}

function hapusRekursif($folder)
{
    if (!is_dir($folder)) {
        return;
    }

    foreach (scandir($folder) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $folder . '/' . $item;

        if (is_dir($path)) {
            hapusRekursif($path);
        } else {
            @unlink($path);
        }
    }

    @rmdir($folder);
}

register_shutdown_function(function () use ($proses, $pipa, $folderUnggah, $logServer) {
    if (isset($pipa[0]) && is_resource($pipa[0])) {
        fclose($pipa[0]);
    }

    if (is_resource($proses)) {
        proc_terminate($proses);
        proc_close($proses);
    }

    hapusRekursif($folderUnggah);

    if (is_file($logServer)) {
        @unlink($logServer);
    }
});

/* ------------------------------------------------------------------ */
/* Klien HTTP                                                         */
/* ------------------------------------------------------------------ */

class Http
{
    private $base;
    private $jar;
    public $terakhir;

    public function __construct($base, $namaSesi)
    {
        $this->base = rtrim($base, '/');
        $this->jar = sys_get_temp_dir() . '/tm_cookie_' . getmypid() . '_' . $namaSesi . '.txt';
        @unlink($this->jar);
    }

    public function get($path)
    {
        return $this->kirim('GET', $path);
    }

    public function post($path, array $data = [], array $berkas = [], array $header = [])
    {
        return $this->kirim('POST', $path, $data, $berkas, $header);
    }

    private function kirim($metode, $path, array $data = [], array $berkas = [], array $header = [])
    {
        $ch = curl_init($this->base . $path);

        $opsi = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_TIMEOUT        => 20,
        ];

        if ($header) {
            $opsi[CURLOPT_HTTPHEADER] = $header;
        }

        if ($metode === 'POST') {
            $opsi[CURLOPT_POST] = true;

            if ($berkas) {
                foreach ($berkas as $kunci => $info) {
                    $data[$kunci] = new CURLFile($info['path'], $info['type'], $info['name']);
                }

                $opsi[CURLOPT_POSTFIELDS] = $data;
            } else {
                $opsi[CURLOPT_POSTFIELDS] = http_build_query($data);
            }
        }

        curl_setopt_array($ch, $opsi);
        $mentah = curl_exec($ch);

        if ($mentah === false) {
            throw new RuntimeException('HTTP gagal: ' . curl_error($ch));
        }

        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $ukuranHeader = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $header = substr($mentah, 0, $ukuranHeader);
        $body = substr($mentah, $ukuranHeader);
        curl_close($ch);

        $lokasi = null;

        if (preg_match('/^Location:\s*(.+)$/mi', $header, $cocok)) {
            $lokasi = trim($cocok[1]);
        }

        $this->terakhir = [
            'status'   => $status,
            'body'     => $body,
            'location' => $lokasi,
            'headers'  => $header,
        ];

        return $this->terakhir;
    }
}

function csrf(Http $klien, $halaman)
{
    $respons = $klien->get($halaman);

    if (!preg_match('/name="csrf_token" value="([^"]+)"/', $respons['body'], $cocok)) {
        throw new RuntimeException('Token CSRF tidak ditemukan pada ' . $halaman);
    }

    return $cocok[1];
}

function buatKodeGambar($path)
{
    $gambar = imagecreatetruecolor(240, 160);
    $putih = imagecolorallocate($gambar, 255, 255, 255);
    $hitam = imagecolorallocate($gambar, 0, 0, 0);
    imagefilledrectangle($gambar, 0, 0, 239, 159, $putih);
    imagestring($gambar, 5, 40, 70, 'BUKTI UJI', $hitam);
    imagepng($gambar, $path);
    imagedestroy($gambar);
}

function itemPesanan($idPesanan)
{
    return q1('SELECT * FROM pesanan_item WHERE pesanan_id = ? ORDER BY id LIMIT 1', [$idPesanan]);
}

/* ------------------------------------------------------------------ */
/* Skenario                                                           */
/* ------------------------------------------------------------------ */

$tamu = new Http($baseUrl, 'tamu');
$pelanggan = new Http($baseUrl, 'pelanggan');
$owner = new Http($baseUrl, 'owner');
$tamuCadangan = new Http($baseUrl, 'tamu2');

$fileBukti = sys_get_temp_dir() . '/tm_bukti_' . getmypid() . '.png';
$fileTeks = sys_get_temp_dir() . '/tm_teks_' . getmypid() . '.png';
$fileBesar = sys_get_temp_dir() . '/tm_besar_' . getmypid() . '.png';

buatKodeGambar($fileBukti);
file_put_contents($fileTeks, 'ini bukan gambar');
file_put_contents($fileBesar, str_repeat('a', 2 * 1024 * 1024 + 100));

echo "\n== Katalog publik ==\n";

$respons = $tamu->get('/');
check($respons['status'] === 200, 'beranda dapat diakses');
contains('Menu Uji 9', $respons['body'], 'beranda menampilkan menu');
contains('Menu Uji Habis', $respons['body'], 'menu stok habis tetap tampil di katalog');
contains('Habis', $respons['body'], 'badge stok habis tampil');
check(substr_count($respons['body'], 'food-card') === 8, 'halaman pertama menampilkan 8 menu');

$respons = $tamu->get('/?halaman=2');
check(substr_count($respons['body'], 'food-card') === 2, 'halaman kedua menampilkan sisa menu');
contains('Nasi Goreng Spesial', $respons['body'], 'menu lama tampil di halaman kedua');

$respons = $tamu->get('/?cari=goreng');
check(substr_count($respons['body'], 'food-card') === 2, 'pencarian "goreng" menemukan 2 menu');

$respons = $tamu->get('/?kategori=' . $kategori['Minuman']);
check(substr_count($respons['body'], 'food-card') === 1, 'filter kategori minuman menampilkan 1 menu');

$respons = $tamu->get('/menu/detail/' . $menu['nasi'][4]);
check($respons['status'] === 200, 'detail menu dapat diakses');
contains('Masuk', $respons['body'], 'tamu diminta login untuk memesan');

$respons = $tamu->get('/menu/detail/' . $menuHabis);
check($respons['status'] === 200, 'detail menu habis tetap dapat dibuka');

$respons = $tamu->get('/menu/detail/99999');
check($respons['status'] === 404, 'menu tidak ditemukan menghasilkan 404');

echo "\n== Registrasi dan login ==\n";

$tokenTamu = csrf($tamu, '/akun/register');

$respons = $tamu->post('/akun/register', [
    'csrf_token'            => $tokenTamu,
    'username'              => 'pelanggan1',
    'nama'                  => 'Pelanggan Satu',
    'no_hp'                 => '081234567890',
    'alamat'                => 'Jl. Uji No. 1',
    'password'              => 'pendek',
    'password_konfirmasi'   => 'beda',
]);
check($respons['status'] === 200, 'registrasi tidak valid ditolak');
contains('Password minimal 8 karakter', $respons['body'], 'validasi password minimal');
contains('Konfirmasi password tidak sama', $respons['body'], 'validasi konfirmasi password');
contains('Pelanggan Satu', $respons['body'], 'isian nama dipertahankan saat validasi gagal');

$respons = $pelanggan->get('/akun/register');
$tokenPelanggan = csrf($pelanggan, '/akun/register');

$respons = $pelanggan->post('/akun/register', [
    'csrf_token'          => $tokenPelanggan,
    'username'            => 'pelanggan1',
    'nama'                => 'Pelanggan Satu',
    'no_hp'               => '081234567890',
    'alamat'              => 'Jl. Uji No. 1',
    'password'            => 'rahasia123',
    'password_konfirmasi' => 'rahasia123',
]);
check($respons['status'] === 302, 'registrasi valid berhasil');
check((int) nilai('SELECT COUNT(*) FROM users WHERE username = ?', ['pelanggan1']) === 1, 'akun pelanggan tersimpan');

$tokenTamuCadangan = csrf($tamuCadangan, '/akun/register');
$respons = $tamuCadangan->post('/akun/register', [
    'csrf_token'          => $tokenTamuCadangan,
    'username'            => 'pelanggan1',
    'nama'                => 'Duplikat',
    'no_hp'               => '081234567891',
    'alamat'              => 'Jl. Uji No. 2',
    'password'            => 'rahasia123',
    'password_konfirmasi' => 'rahasia123',
]);
contains('Username sudah dipakai', $respons['body'], 'username duplikat ditolak');

$tokenTamuCadangan = csrf($tamuCadangan, '/akun/login');
$respons = $tamuCadangan->post('/akun/login', [
    'csrf_token' => $tokenTamuCadangan,
    'username'   => 'pelanggan1',
    'password'   => 'salah',
]);
contains('Username atau password salah', $respons['body'], 'login dengan password salah ditolak');

$respons = $pelanggan->get('/owner');
check($respons['status'] === 302, 'pelanggan tidak boleh membuka panel owner');
$respons = $pelanggan->get('/');
contains('Halaman tersebut hanya untuk owner', $respons['body'], 'pesan penolakan akses owner tampil');

echo "\n== Keranjang ==\n";

$respons = $pelanggan->get('/menu/detail/' . $menuHabis);
contains('Menu ini sedang habis', $respons['body'], 'detail menu habis memberi pesan untuk pelanggan');

$respons = $pelanggan->get('/menu/detail/' . $menu['nasi'][4]);
contains('Telur', $respons['body'], 'detail menu menampilkan topping untuk pelanggan');

$tokenPelanggan = csrf($pelanggan, '/menu/detail/' . $menu['nasi'][4]);

$respons = $pelanggan->post('/keranjang/tambah', [
    'csrf_token' => $tokenPelanggan,
    'menu_id'    => $menu['nasi'][4],
    'qty'        => 2,
    'catatan'    => 'Pedas sedang',
    'topping'    => [
        $topping['Telur'] => 2,
        $topping['Keju']  => 1,
    ],
]);
check($respons['status'] === 302, 'tambah keranjang dengan topping berhasil');

$respons = $pelanggan->get('/keranjang');
contains('Nasi Goreng Spesial', $respons['body'], 'keranjang menampilkan menu');
contains('Telur ×2', $respons['body'], 'keranjang menampilkan topping');
contains('Rp55.000', $respons['body'], 'subtotal menu + topping benar');
contains('Rp60.000', $respons['body'], 'total dengan ongkir benar');

if (!preg_match('/name="kunci" value="([^"]+)"/', $respons['body'], $cocok)) {
    check(false, 'kunci keranjang ditemukan');
    $kunciKeranjang = '';
} else {
    $kunciKeranjang = $cocok[1];
    check(true, 'kunci keranjang ditemukan');
}

check(substr_count($respons['body'], '>Ubah</a>') === 1, 'keranjang hanya punya satu tombol Ubah');
check(strpos($respons['body'], 'name="qty"') === false, 'keranjang tidak lagi memuat input qty langsung');
contains('/keranjang/item/', $respons['body'], 'tombol Ubah menuju halaman ubah item');

echo "\n== Ubah item dari keranjang ==\n";

$respons = $pelanggan->get('/keranjang/item/' . $kunciKeranjang);
check($respons['status'] === 200, 'halaman ubah item terbuka');
contains('Ubah Item', $respons['body'], 'judul halaman ubah item tampil');
check(
    preg_match('/id="topping-' . (int) $topping['Telur'] . '"[^>]*checked/', $respons['body']) === 1,
    'topping lama otomatis tercentang'
);

$tokenTopping = csrf($pelanggan, '/keranjang/item/' . $kunciKeranjang);
$respons = $pelanggan->post('/keranjang/item/' . $kunciKeranjang, [
    'csrf_token' => $tokenTopping,
    'qty'        => 1,
    'catatan'    => 'Tanpa telur',
    'topping'    => [
        $topping['Keju'] => 3,
    ],
]);
check($respons['status'] === 302, 'simpan perubahan topping berhasil');

$respons = $pelanggan->get('/keranjang');
contains('Keju ×3', $respons['body'], 'topping baru tampil di keranjang');
check(strpos($respons['body'], 'Telur ×2') === false, 'topping lama sudah diganti');
contains('Rp35.000', $respons['body'], 'subtotal mengikuti topping baru');
contains('Tanpa telur', $respons['body'], 'catatan baru tersimpan');

if (!preg_match('/name="kunci" value="([^"]+)"/', $respons['body'], $cocok)) {
    $kunciToppingBaru = '';
} else {
    $kunciToppingBaru = $cocok[1];
}
check($kunciToppingBaru !== '' && $kunciToppingBaru !== $kunciKeranjang, 'kunci baris berubah setelah topping diganti');

$tokenTopping = csrf($pelanggan, '/keranjang/item/' . $kunciToppingBaru);
$respons = $pelanggan->post('/keranjang/item/' . $kunciToppingBaru, [
    'csrf_token' => $tokenTopping,
    'qty'        => 1,
    'catatan'    => 'Tanpa telur',
    'topping'    => [
        $topping['Keju'] => 999,
    ],
]);
$respons = $pelanggan->get('/keranjang');
contains('Stok topping', $respons['body'], 'topping melebihi stok ditolak');
contains('Keju ×3', $respons['body'], 'keranjang tidak berubah saat perubahan topping gagal');

$respons = $pelanggan->get('/keranjang/item/kunci-tidak-ada');
check($respons['status'] === 302, 'kunci item yang tidak ada ditolak');

// Kembalikan konfigurasi awal agar alur checkout berikutnya tetap sama.
$tokenTopping = csrf($pelanggan, '/keranjang/item/' . $kunciToppingBaru);
$respons = $pelanggan->post('/keranjang/item/' . $kunciToppingBaru, [
    'csrf_token' => $tokenTopping,
    'qty'        => 2,
    'catatan'    => 'Pedas sedang',
    'topping'    => [
        $topping['Telur'] => 2,
        $topping['Keju']  => 1,
    ],
]);
$respons = $pelanggan->get('/keranjang');
contains('Rp55.000', $respons['body'], 'konfigurasi topping bisa dikembalikan');
contains('Telur ×2', $respons['body'], 'topping awal kembali terpasang');

$respons = $pelanggan->post('/keranjang/tambah', [
    'csrf_token' => $tokenPelanggan,
    'menu_id'    => $menu['teh'][4],
    'qty'        => 1,
]);
$respons = $pelanggan->get('/keranjang');
check(substr_count($respons['body'], 'class="cart-line"') === 2, 'keranjang berisi dua baris');

if (preg_match_all('/name="kunci" value="([^"]+)"/', $respons['body'], $semuaKunci)) {
    $kunciTeh = end($semuaKunci[1]);
} else {
    $kunciTeh = '';
}

$respons = $pelanggan->post('/keranjang/hapus', [
    'csrf_token' => $tokenPelanggan,
    'kunci'      => $kunciTeh,
]);
$respons = $pelanggan->get('/keranjang');
check(substr_count($respons['body'], 'class="cart-line"') === 1, 'hapus baris keranjang berhasil');

echo "\n== Checkout dan stok ==\n";

$stokAwalNasi = (int) nilai('SELECT stok FROM menu WHERE id = ?', [$menu['nasi'][4]]);
$jumlahPesananAwal = (int) nilai('SELECT COUNT(*) FROM pesanan');

// Stok dikecilkan setelah item masuk keranjang untuk menguji rollback transaksi.
q('UPDATE menu SET stok = 1 WHERE id = ?', [$menu['nasi'][4]]);

$respons = $pelanggan->post('/checkout/proses', [
    'csrf_token'   => $tokenPelanggan,
    'alamat'       => 'Jl. Uji No. 1',
    'catatan'      => 'Antar cepat',
    'metode_bayar' => 'cod',
]);
check($respons['status'] === 302, 'checkout dengan stok kurang diarahkan kembali');
check((int) nilai('SELECT COUNT(*) FROM pesanan') === $jumlahPesananAwal, 'checkout gagal tidak membuat pesanan');
check((int) nilai('SELECT stok FROM menu WHERE id = ?', [$menu['nasi'][4]]) === 1, 'checkout gagal tidak mengubah stok');

q('UPDATE menu SET stok = ? WHERE id = ?', [$stokAwalNasi, $menu['nasi'][4]]);

$respons = $pelanggan->post('/checkout/proses', [
    'csrf_token'   => $tokenPelanggan,
    'alamat'       => 'Jl. Uji No. 1',
    'catatan'      => 'Antar cepat',
    'metode_bayar' => 'cod',
]);
check($respons['status'] === 302, 'checkout COD berhasil');

$pesananPertama = q1('SELECT * FROM pesanan ORDER BY id DESC LIMIT 1');
check($pesananPertama !== null, 'pesanan tersimpan');
check(preg_match('/^TM-\d{8}-[A-Z0-9]{4}$/', $pesananPertama['kode']) === 1, 'format kode pesanan benar');
check((int) $pesananPertama['total'] === 60000, 'total pesanan sesuai');
check((int) nilai('SELECT stok FROM menu WHERE id = ?', [$menu['nasi'][4]]) === $stokAwalNasi - 2, 'stok menu berkurang saat checkout');
check((int) nilai('SELECT stok FROM topping WHERE id = ?', [$topping['Telur']]) === 48, 'stok topping berkurang saat checkout');

$itemPertama = itemPesanan((int) $pesananPertama['id']);
check((int) $itemPertama['harga_menu'] === 20000, 'snapshot harga menu tersimpan');
check((int) $itemPertama['subtotal'] === 55000, 'subtotal item termasuk topping benar');

q('UPDATE menu SET harga = 25000 WHERE id = ?', [$menu['nasi'][4]]);
check((int) nilai('SELECT harga_menu FROM pesanan_item WHERE id = ?', [$itemPertama['id']]) === 20000, 'harga menu berubah tidak memengaruhi snapshot');
q('UPDATE menu SET harga = 20000 WHERE id = ?', [$menu['nasi'][4]]);

$respons = $pelanggan->get('/pesanan/detail/' . $pesananPertama['kode']);
contains('Menunggu Konfirmasi', $respons['body'], 'detail pesanan menampilkan status awal');

$respons = $pelanggan->post('/pesanan/batal', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananPertama['kode'],
]);
check($respons['status'] === 302, 'pembatalan pesanan berhasil');
check(nilai('SELECT status FROM pesanan WHERE id = ?', [(int) $pesananPertama['id']]) === 'dibatalkan', 'status pesanan menjadi dibatalkan');
check((int) nilai('SELECT stok FROM menu WHERE id = ?', [$menu['nasi'][4]]) === $stokAwalNasi, 'pembatalan mengembalikan stok menu');
check((int) nilai('SELECT stok FROM topping WHERE id = ?', [$topping['Telur']]) === 50, 'pembatalan mengembalikan stok topping');

echo "\n== Login owner dan panel ==\n";

$tokenOwner = csrf($owner, '/akun/login');
$respons = $owner->post('/akun/login', [
    'csrf_token' => $tokenOwner,
    'username'   => 'owner',
    'password'   => 'owner123',
]);
check($respons['status'] === 302, 'login owner berhasil');
check(strpos((string) $respons['location'], '/owner') !== false, 'owner diarahkan ke dashboard');

$tokenOwner = csrf($owner, '/ownermenu');

foreach ([
    '/ownermenu'       => 'Kelola Menu',
    '/ownerkategori'   => 'Kelola Kategori',
    '/ownertopping'    => 'Kelola Topping',
    '/ownerpesanan'    => 'Pesanan Masuk',
    '/ownerpelanggan'  => 'Pelanggan',
    '/ownerrating'     => 'Rating',
    '/ownerlaporan'    => 'Laporan',
    '/ownerpengaturan' => 'Pengaturan Toko',
] as $alamat => $teks) {
    $respons = $owner->get($alamat);
    check($respons['status'] === 200, 'halaman ' . $alamat . ' dapat diakses');
    contains($teks, $respons['body'], 'halaman ' . $alamat . ' memuat judul');
}

echo "\n== Owner melihat pelanggan ==\n";

$idPelanggan = (int) nilai('SELECT id FROM users WHERE username = ?', ['pelanggan1']);

$respons = $owner->get('/ownerpelanggan');
contains('pelanggan1', $respons['body'], 'daftar pelanggan menampilkan akun terdaftar');
tidakContains('rahasia123', $respons['body'], 'daftar pelanggan tidak menampilkan password');

$respons = $owner->get('/ownerpelanggan?cari=pelanggan1');
contains('pelanggan1', $respons['body'], 'pencarian pelanggan berdasarkan username');

$respons = $owner->get('/ownerpelanggan?cari=tidakada');
contains('Tidak ada pelanggan', $respons['body'], 'pencarian pelanggan kosong memberi pesan');

$respons = $owner->get('/ownerpelanggan/detail/' . $idPelanggan);
check($respons['status'] === 200, 'detail pelanggan dapat dibuka');
contains('Riwayat Pembelian', $respons['body'], 'detail pelanggan memuat riwayat pembelian');
tidakContains('rahasia123', $respons['body'], 'detail pelanggan tidak membocorkan password');

echo "\n== Status otomatis dan rating ==\n";

$respons = $pelanggan->post('/keranjang/tambah', [
    'csrf_token' => $tokenPelanggan,
    'menu_id'    => $menu['teh'][4],
    'qty'        => 1,
]);
$respons = $pelanggan->post('/checkout/proses', [
    'csrf_token'   => $tokenPelanggan,
    'alamat'       => 'Jl. Uji No. 1',
    'metode_bayar' => 'cod',
]);
$pesananKedua = q1('SELECT * FROM pesanan ORDER BY id DESC LIMIT 1');
$itemKedua = itemPesanan((int) $pesananKedua['id']);

$respons = $pelanggan->post('/pesanan/rating', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananKedua['kode'],
    'item_id'    => $itemKedua['id'],
    'bintang'    => 5,
]);
check((int) nilai('SELECT COUNT(*) FROM rating') === 0, 'rating ditolak sebelum pesanan diterima');

$respons = $owner->post('/ownerpesanan/terima', [
    'csrf_token' => $tokenOwner,
    'id'         => $pesananKedua['id'],
]);
check($respons['status'] === 302, 'owner menerima pesanan COD');
check(nilai('SELECT status FROM pesanan WHERE id = ?', [(int) $pesananKedua['id']]) === 'dimasak', 'status pesanan menjadi dimasak');
check(nilai('SELECT diterima_pada FROM pesanan WHERE id = ?', [(int) $pesananKedua['id']]) !== null, 'waktu diterima owner tersimpan');

$respons = $pelanggan->get('/pesanan/status/' . $pesananKedua['kode']);
$json = json_decode($respons['body'], true);
check(($json['status'] ?? '') === 'siap', 'status otomatis menjadi siap setelah durasi siap');

q('UPDATE pesanan SET diterima_pada = NOW() - INTERVAL 2 MINUTE WHERE id = ?', [(int) $pesananKedua['id']]);
$respons = $pelanggan->get('/pesanan/status/' . $pesananKedua['kode']);
$json = json_decode($respons['body'], true);
check(($json['status'] ?? '') === 'diantar', 'status otomatis menjadi diantar setelah durasi antar');

$respons = $pelanggan->get('/pesanan/detail/' . $pesananKedua['kode']);
contains('Pesanan Diterima', $respons['body'], 'tombol pesanan diterima tampil saat diantar');

$respons = $pelanggan->post('/pesanan/terima', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananKedua['kode'],
]);
check($respons['status'] === 302, 'pelanggan mengonfirmasi pesanan diterima');
$pesananKeduaDb = q1('SELECT * FROM pesanan WHERE id = ?', [(int) $pesananKedua['id']]);
check($pesananKeduaDb['status'] === 'diterima', 'status pesanan menjadi diterima');
check($pesananKeduaDb['status_bayar'] === 'lunas', 'COD otomatis lunas setelah diterima');

$respons = $pelanggan->post('/pesanan/rating', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananKedua['kode'],
    'item_id'    => $itemKedua['id'],
    'bintang'    => 5,
    'komentar'   => 'Enak sekali',
]);
check((int) nilai('SELECT COUNT(*) FROM rating') === 1, 'rating tersimpan setelah pesanan diterima');

$respons = $pelanggan->post('/pesanan/rating', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananKedua['kode'],
    'item_id'    => $itemKedua['id'],
    'bintang'    => 1,
    'komentar'   => 'Ulang',
]);
check((int) nilai('SELECT COUNT(*) FROM rating') === 1, 'rating ganda ditolak');
check((int) nilai('SELECT bintang FROM rating LIMIT 1') === 5, 'rating lama tidak berubah');

$respons = $tamu->get('/menu/detail/' . $menu['teh'][4]);
contains('Enak sekali', $respons['body'], 'ulasan tampil di halaman menu');

echo "\n== Pembayaran non-COD ==\n";

$respons = $pelanggan->post('/keranjang/tambah', [
    'csrf_token' => $tokenPelanggan,
    'menu_id'    => $menu['ayam'][4],
    'qty'        => 1,
]);
$respons = $pelanggan->post('/checkout/proses', [
    'csrf_token'   => $tokenPelanggan,
    'alamat'       => 'Jl. Uji No. 1',
    'metode_bayar' => 'qris',
]);
$pesananQris = q1('SELECT * FROM pesanan ORDER BY id DESC LIMIT 1');
check($pesananQris['metode_bayar'] === 'qris', 'pesanan QRIS tersimpan');
check($pesananQris['status_bayar'] === 'belum_bayar', 'pesanan QRIS belum dibayar');

$respons = $owner->post('/ownerpesanan/terima', [
    'csrf_token' => $tokenOwner,
    'id'         => $pesananQris['id'],
]);
check(nilai('SELECT status FROM pesanan WHERE id = ?', [(int) $pesananQris['id']]) === 'menunggu_konfirmasi', 'pesanan non-COD tidak bisa diterima sebelum lunas');
$respons = $owner->get('/ownerpesanan/detail/' . $pesananQris['id']);
contains('belum lunas', $respons['body'], 'owner mendapat pesan pembayaran belum lunas');

$respons = $pelanggan->post('/pesanan/unggahBukti', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananQris['kode'],
], ['bukti' => ['path' => $fileTeks, 'type' => 'image/png', 'name' => 'bukti.png']]);
check(nilai('SELECT status_bayar FROM pesanan WHERE id = ?', [(int) $pesananQris['id']]) === 'belum_bayar', 'file bukan gambar ditolak');
$respons = $pelanggan->get('/pesanan/bayar/' . $pesananQris['kode']);
contains('bukan gambar', $respons['body'], 'pesan file bukan gambar tampil');

$respons = $pelanggan->post('/pesanan/unggahBukti', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananQris['kode'],
], ['bukti' => ['path' => $fileBesar, 'type' => 'image/png', 'name' => 'besar.png']]);
$respons = $pelanggan->get('/pesanan/bayar/' . $pesananQris['kode']);
contains('maksimal 2 MB', $respons['body'], 'file terlalu besar ditolak');

$respons = $pelanggan->post('/pesanan/unggahBukti', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananQris['kode'],
], ['bukti' => ['path' => $fileBukti, 'type' => 'image/png', 'name' => 'bukti.png']]);
check(nilai('SELECT status_bayar FROM pesanan WHERE id = ?', [(int) $pesananQris['id']]) === 'menunggu_verifikasi', 'bukti valid mengubah status pembayaran');
$buktiTersimpan = nilai('SELECT bukti_bayar FROM pesanan WHERE id = ?', [(int) $pesananQris['id']]);
check($buktiTersimpan !== null && is_file($folderUnggah . '/bukti/' . $buktiTersimpan), 'file bukti tersimpan di folder unggahan');

$respons = $owner->post('/ownerpesanan/tolakBayar', [
    'csrf_token' => $tokenOwner,
    'id'         => $pesananQris['id'],
    'alasan'     => 'Nominal tidak sesuai',
]);
check(nilai('SELECT status_bayar FROM pesanan WHERE id = ?', [(int) $pesananQris['id']]) === 'ditolak', 'owner menolak bukti pembayaran');

$respons = $pelanggan->get('/pesanan/bayar/' . $pesananQris['kode']);
contains('Nominal tidak sesuai', $respons['body'], 'alasan penolakan pembayaran tampil');

$respons = $pelanggan->post('/pesanan/unggahBukti', [
    'csrf_token' => $tokenPelanggan,
    'kode'       => $pesananQris['kode'],
], ['bukti' => ['path' => $fileBukti, 'type' => 'image/png', 'name' => 'bukti2.png']]);
check(nilai('SELECT status_bayar FROM pesanan WHERE id = ?', [(int) $pesananQris['id']]) === 'menunggu_verifikasi', 'pelanggan dapat mengunggah ulang bukti');

$respons = $owner->post('/ownerpesanan/verifikasi', [
    'csrf_token' => $tokenOwner,
    'id'         => $pesananQris['id'],
]);
check(nilai('SELECT status_bayar FROM pesanan WHERE id = ?', [(int) $pesananQris['id']]) === 'lunas', 'owner memverifikasi pembayaran lunas');

$respons = $owner->post('/ownerpesanan/terima', [
    'csrf_token' => $tokenOwner,
    'id'         => $pesananQris['id'],
]);
check(nilai('SELECT status FROM pesanan WHERE id = ?', [(int) $pesananQris['id']]) === 'dimasak', 'pesanan non-COD diterima setelah lunas');

echo "\n== Penolakan pesanan dan stok ==\n";

$respons = $pelanggan->post('/keranjang/tambah', [
    'csrf_token' => $tokenPelanggan,
    'menu_id'    => $menu['pisang'][4],
    'qty'        => 2,
]);
$respons = $pelanggan->post('/checkout/proses', [
    'csrf_token'   => $tokenPelanggan,
    'alamat'       => 'Jl. Uji No. 1',
    'metode_bayar' => 'cod',
]);
$pesananTolak = q1('SELECT * FROM pesanan ORDER BY id DESC LIMIT 1');
check(nilai('SELECT status FROM pesanan WHERE id = ?', [(int) $pesananTolak['id']]) === 'menunggu_konfirmasi', 'pesanan baru menunggu konfirmasi');
check((int) nilai('SELECT stok FROM menu WHERE id = ?', [$menu['pisang'][4]]) === 8, 'stok berkurang sebelum penerimaan');

$respons = $owner->post('/ownerpesanan/tolak', [
    'csrf_token' => $tokenOwner,
    'id'         => $pesananTolak['id'],
    'alasan'     => 'Bahan habis',
]);
check(nilai('SELECT status FROM pesanan WHERE id = ?', [(int) $pesananTolak['id']]) === 'ditolak', 'owner menolak pesanan');
check(nilai('SELECT alasan_tolak FROM pesanan WHERE id = ?', [(int) $pesananTolak['id']]) === 'Bahan habis', 'alasan penolakan tersimpan');
check((int) nilai('SELECT stok FROM menu WHERE id = ?', [$menu['pisang'][4]]) === 10, 'penolakan mengembalikan stok');

echo "\n== Keamanan dan CRUD owner ==\n";

$idMenuUji = (int) nilai('SELECT id FROM menu WHERE nama = ?', ['Menu Uji 5']);

$respons = $owner->post('/ownermenu/aktif', ['id' => $idMenuUji]);
check((int) nilai('SELECT aktif FROM menu WHERE id = ?', [$idMenuUji]) === 1, 'POST tanpa CSRF tidak mengubah data');

$respons = $owner->get('/ownermenu/hapus?id=' . $idMenuUji);
check((int) nilai('SELECT COUNT(*) FROM menu WHERE id = ?', [$idMenuUji]) === 1, 'hapus lewat GET tidak menghapus data');

$respons = $owner->post('/ownermenu/hapus', [
    'csrf_token' => $tokenOwner,
    'id'         => $menu['nasi'][4],
]);
check((int) nilai('SELECT COUNT(*) FROM menu WHERE id = ?', [$menu['nasi'][4]]) === 1, 'menu dengan riwayat pesanan tidak bisa dihapus');
$respons = $owner->get('/ownermenu');
contains('riwayat pesanan', $respons['body'], 'pesan larangan hapus menu tampil');

$respons = $owner->post('/ownermenu/aktif', [
    'csrf_token' => $tokenOwner,
    'id'         => $idMenuUji,
]);
check((int) nilai('SELECT aktif FROM menu WHERE id = ?', [$idMenuUji]) === 0, 'owner menonaktifkan menu');
$respons = $tamu->get('/');
tidakContains('Menu Uji 5', $respons['body'], 'menu nonaktif hilang dari katalog');
$respons = $owner->post('/ownermenu/aktif', [
    'csrf_token' => $tokenOwner,
    'id'         => $idMenuUji,
]);

$respons = $owner->post('/ownertopping/aktif', [
    'csrf_token' => $tokenOwner,
    'id'         => $topping['Sambal Ekstra'],
]);
check((int) nilai('SELECT aktif FROM topping WHERE id = ?', [$topping['Sambal Ekstra']]) === 0, 'owner menonaktifkan topping');
$respons = $owner->post('/ownertopping/aktif', [
    'csrf_token' => $tokenOwner,
    'id'         => $topping['Sambal Ekstra'],
]);

$respons = $owner->post('/ownerkategori/simpan', [
    'csrf_token' => $tokenOwner,
    'nama'       => 'Kategori Uji',
]);
$idKategoriUji = (int) nilai('SELECT id FROM kategori WHERE nama = ?', ['Kategori Uji']);
check($idKategoriUji > 0, 'owner menambah kategori');

$respons = $owner->post('/ownerkategori/simpan', [
    'csrf_token' => $tokenOwner,
    'id'         => $idKategoriUji,
    'nama'       => 'Kategori Uji Ubah',
]);
check(nilai('SELECT nama FROM kategori WHERE id = ?', [$idKategoriUji]) === 'Kategori Uji Ubah', 'owner mengubah kategori');

$respons = $owner->post('/ownerkategori/hapus', [
    'csrf_token' => $tokenOwner,
    'id'         => $idKategoriUji,
]);
check((int) nilai('SELECT COUNT(*) FROM kategori WHERE id = ?', [$idKategoriUji]) === 0, 'owner menghapus kategori kosong');

$respons = $owner->post('/ownerkategori/hapus', [
    'csrf_token' => $tokenOwner,
    'id'         => $kategori['Makanan'],
]);
check((int) nilai('SELECT COUNT(*) FROM kategori WHERE id = ?', [$kategori['Makanan']]) === 1, 'kategori yang dipakai menu tidak bisa dihapus');

$respons = $owner->post('/ownertopping/simpan', [
    'csrf_token' => $tokenOwner,
    'nama'       => 'Topping Uji',
    'harga'      => 1000,
    'stok'       => 5,
    'aktif'      => 1,
]);
check((int) nilai('SELECT COUNT(*) FROM topping WHERE nama = ?', ['Topping Uji']) === 1, 'owner menambah topping');

echo "\n== Owner mereset password pelanggan ==\n";

$tokenReset = csrf($owner, '/ownerpelanggan/detail/' . $idPelanggan);
$respons = $owner->post('/ownerpelanggan/resetPassword', [
    'csrf_token' => $tokenReset,
    'id'         => $idPelanggan,
]);
check($respons['status'] === 302, 'owner mereset password pelanggan');

$hashBaru = (string) nilai('SELECT password FROM users WHERE id = ?', [$idPelanggan]);
check($hashBaru !== '' && $hashBaru !== 'rahasia123', 'password pelanggan disimpan sebagai hash');
check(password_verify('rahasia123', $hashBaru) === false, 'password lama tidak berlaku lagi');

$respons = $owner->get('/ownerpelanggan/detail/' . $idPelanggan);
check(
    preg_match('/Password baru:\s*<code>([^<]+)<\/code>/', $respons['body'], $cocokSandi) === 1,
    'password baru ditampilkan sekali ke owner'
);

$sandiBaru = $cocokSandi[1] ?? '';

$respons = $owner->get('/ownerpelanggan/detail/' . $idPelanggan);
tidakContains('Password baru:', $respons['body'], 'password baru tidak ditampilkan lagi setelah halaman dimuat ulang');

$klienSandiBaru = new Http($baseUrl, 'pelanggan-sandi-baru');
$tokenSandiBaru = csrf($klienSandiBaru, '/akun/login');
$respons = $klienSandiBaru->post('/akun/login', [
    'csrf_token' => $tokenSandiBaru,
    'username'   => 'pelanggan1',
    'password'   => $sandiBaru,
]);
check($respons['status'] === 302, 'pelanggan bisa login dengan password hasil reset');

$klienSandiLama = new Http($baseUrl, 'pelanggan-sandi-lama');
$tokenSandiLama = csrf($klienSandiLama, '/akun/login');
$respons = $klienSandiLama->post('/akun/login', [
    'csrf_token' => $tokenSandiLama,
    'username'   => 'pelanggan1',
    'password'   => 'rahasia123',
]);
check($respons['status'] === 200, 'password lama ditolak setelah reset');

$respons = $pelanggan->get('/ownerpelanggan');
check($respons['status'] === 302, 'pelanggan tidak boleh membuka daftar pelanggan owner');

echo "\n== Nonaktifkan, aktifkan, dan hapus akun pelanggan ==\n";

// Sesi baru agar tidak mengganggu klien pelanggan yang dipakai tes lain.
$klienAktif = new Http($baseUrl, 'pelanggan-status');
$tokenAktif = csrf($klienAktif, '/akun/login');
$respons = $klienAktif->post('/akun/login', [
    'csrf_token' => $tokenAktif,
    'username'   => 'pelanggan1',
    'password'   => $sandiBaru,
]);
check($respons['status'] === 302, 'pelanggan bisa login sebelum akun dinonaktifkan');

$tokenStatus = csrf($owner, '/ownerpelanggan/detail/' . $idPelanggan);
$respons = $owner->post('/ownerpelanggan/nonaktifkan', [
    'csrf_token' => $tokenStatus,
    'id'         => $idPelanggan,
]);
check($respons['status'] === 302, 'permintaan nonaktif saat ada pesanan berjalan diproses');
check((int) nilai('SELECT aktif FROM users WHERE id = ?', [$idPelanggan]) === 1, 'akun dengan pesanan berjalan tetap aktif');

$respons = $owner->get('/ownerpelanggan/detail/' . $idPelanggan);
contains('Masih ada', $respons['body'], 'pesan pesanan berjalan tampil saat mencoba menonaktifkan');

// Selesaikan pesanan yang masih berjalan agar penonaktifan bisa diuji.
q(
    "UPDATE pesanan SET status = 'diterima'
     WHERE user_id = ? AND status IN ('menunggu_konfirmasi', 'dimasak', 'siap', 'diantar')",
    [$idPelanggan]
);

$tokenStatus = csrf($owner, '/ownerpelanggan/detail/' . $idPelanggan);
$respons = $owner->post('/ownerpelanggan/nonaktifkan', [
    'csrf_token' => $tokenStatus,
    'id'         => $idPelanggan,
]);
check($respons['status'] === 302, 'owner menonaktifkan akun pelanggan');
check((int) nilai('SELECT aktif FROM users WHERE id = ?', [$idPelanggan]) === 0, 'status akun menjadi nonaktif');

$respons = $klienAktif->get('/pesanan');
check($respons['status'] === 302, 'sesi pelanggan nonaktif langsung dihentikan');

$klienNonaktif = new Http($baseUrl, 'pelanggan-nonaktif');
$tokenNonaktif = csrf($klienNonaktif, '/akun/login');
$respons = $klienNonaktif->post('/akun/login', [
    'csrf_token' => $tokenNonaktif,
    'username'   => 'pelanggan1',
    'password'   => $sandiBaru,
]);
check($respons['status'] === 200, 'akun nonaktif tidak bisa login');
contains('dinonaktifkan', $respons['body'], 'pesan akun nonaktif ditampilkan saat login');

$tokenStatus = csrf($owner, '/ownerpelanggan/detail/' . $idPelanggan);
$respons = $owner->post('/ownerpelanggan/aktifkan', [
    'csrf_token' => $tokenStatus,
    'id'         => $idPelanggan,
]);
check($respons['status'] === 302, 'owner mengaktifkan kembali akun pelanggan');
check((int) nilai('SELECT aktif FROM users WHERE id = ?', [$idPelanggan]) === 1, 'status akun kembali aktif');

$klienAktifLagi = new Http($baseUrl, 'pelanggan-aktif-lagi');
$tokenAktifLagi = csrf($klienAktifLagi, '/akun/login');
$respons = $klienAktifLagi->post('/akun/login', [
    'csrf_token' => $tokenAktifLagi,
    'username'   => 'pelanggan1',
    'password'   => $sandiBaru,
]);
check($respons['status'] === 302, 'pelanggan bisa login lagi setelah diaktifkan');

// Akun yang punya riwayat tidak boleh dihapus permanen.
$tokenHapus = csrf($owner, '/ownerpelanggan/detail/' . $idPelanggan);
$respons = $owner->post('/ownerpelanggan/hapus', [
    'csrf_token' => $tokenHapus,
    'id'         => $idPelanggan,
]);
check($respons['status'] === 302, 'permintaan hapus akun beriwayat diproses');
check((int) nilai('SELECT COUNT(*) FROM users WHERE id = ?', [$idPelanggan]) === 1, 'akun beriwayat tetap ada');

$respons = $owner->get('/ownerpelanggan/detail/' . $idPelanggan);
contains('tidak bisa dihapus permanen', $respons['body'], 'pesan penolakan hapus akun beriwayat tampil');

// Akun baru tanpa pesanan boleh dihapus permanen.
$klienBaru = new Http($baseUrl, 'akun-baru-hapus');
$tokenDaftar = csrf($klienBaru, '/akun/register');
$respons = $klienBaru->post('/akun/register', [
    'csrf_token'          => $tokenDaftar,
    'username'            => 'akunhapus',
    'nama'                => 'Akun Hapus',
    'no_hp'               => '081200001111',
    'alamat'              => 'Jl. Uji Hapus',
    'password'            => 'rahasia123',
    'password_konfirmasi' => 'rahasia123',
]);
check($respons['status'] === 302, 'akun tanpa riwayat berhasil dibuat');

$idAkunHapus = (int) nilai('SELECT id FROM users WHERE username = ?', ['akunhapus']);
check($idAkunHapus > 0, 'akun tanpa riwayat tersimpan');

$tokenHapusBaru = csrf($owner, '/ownerpelanggan/detail/' . $idAkunHapus);
$respons = $owner->post('/ownerpelanggan/hapus', [
    'csrf_token' => $tokenHapusBaru,
    'id'         => $idAkunHapus,
]);
check($respons['status'] === 302, 'owner menghapus akun tanpa riwayat');
check((int) nilai('SELECT COUNT(*) FROM users WHERE id = ?', [$idAkunHapus]) === 0, 'akun tanpa riwayat benar-benar terhapus');

// Akun owner tidak boleh tersentuh lewat halaman pelanggan.
$idOwner = (int) nilai('SELECT id FROM users WHERE role = ?', ['owner']);
$tokenHapusOwner = csrf($owner, '/ownerpelanggan');
$respons = $owner->post('/ownerpelanggan/hapus', [
    'csrf_token' => $tokenHapusOwner,
    'id'         => $idOwner,
]);
check((int) nilai('SELECT COUNT(*) FROM users WHERE id = ? AND role = ?', [$idOwner, 'owner']) === 1, 'akun owner tidak bisa dihapus dari halaman pelanggan');

echo "\n== Logout ==\n";

$respons = $pelanggan->post('/akun/logout', ['csrf_token' => $tokenPelanggan]);
check($respons['status'] === 302, 'logout pelanggan berhasil');
$respons = $pelanggan->get('/pesanan');
check($respons['status'] === 302, 'setelah logout halaman pesanan dilindungi');

/* ------------------------------------------------------------------ */
/* Ringkasan                                                          */
/* ------------------------------------------------------------------ */

foreach ([$fileBukti, $fileTeks, $fileBesar] as $berkasSementara) {
    @unlink($berkasSementara);
}

echo "\n----------------------------------------\n";
echo "Lulus: {$jumlahLulus}  Gagal: {$jumlahGagal}\n";

if ($jumlahGagal > 0) {
    echo "Daftar gagal:\n";

    foreach ($daftarGagal as $gagal) {
        echo " - {$gagal}\n";
    }

    exit(1);
}

echo "Semua pengujian lulus.\n";
exit(0);
