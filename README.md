# Toko Makanan

Aplikasi pemesanan makanan online sederhana dengan PHP native (MVC buatan sendiri), MySQL/MariaDB, dan Bootstrap 5. Tanpa framework, tanpa Composer.

Ada dua peran:

- **Pelanggan** — daftar/masuk, melihat katalog, memilih dan mengganti topping, keranjang, checkout (COD, QRIS, e-wallet, transfer), unggah bukti bayar, memantau status otomatis, konfirmasi terima, dan memberi rating.
- **Owner** — kelola kategori, menu, topping, stok porsi, pesanan, verifikasi pembayaran, rating, pengaturan toko, dan laporan harian.

## Kebutuhan

- XAMPP (Apache + PHP 8.x + MySQL/MariaDB)
- Ekstensi PHP: `pdo_mysql`, `curl` (untuk pengujian), `gd` (hanya untuk pengujian)
- `mod_rewrite` aktif (bawaan XAMPP)

## Persiapan database

Database **tidak** dibuat oleh aplikasi. Buat manual lewat phpMyAdmin/CLI:

1. Buat database `toko_makanan` (utf8mb4).
2. Buat tabel sesuai kontrak skema. Referensi struktur ada di `tests/schema.sql` (khusus struktur, tanpa data). Bila diimpor lewat CLI, matikan pemeriksaan foreign key lebih dulu karena urutan tabel di file tidak mengikuti dependensi:

   ```bash
   (echo "SET FOREIGN_KEY_CHECKS=0;"; cat tests/schema.sql; echo "SET FOREIGN_KEY_CHECKS=1;") \
     | mysql -u root toko_makanan
   ```
3. Tambahkan akun owner. Contoh hash password `owner123` yang dipakai data demo:

```sql
INSERT INTO users (username, password, nama, no_hp, role) VALUES
('owner', '$2y$12$gZXBfAA3dWdvyyHtZMAZzeUZUVaMHWc9RAoReRidgOAxSNWJal/re', 'Owner', '081200000000', 'owner');
```

4. (Opsional) Isi data katalog contoh: jalankan `sql/demo.sql`.

**Database yang dibuat sebelum fitur nonaktif pelanggan** (belum punya kolom `users.aktif`) perlu menjalankan migrasi sekali:

```bash
mysql -u root toko_makanan < sql/migrasi_aktif_pelanggan.sql
```

Aplikasi tidak pernah menjalankan migrasi otomatis. Untuk database baru, kolom tersebut sudah ada di `tests/schema.sql`.

Akun demo yang sudah tersedia di database lokal:

| Peran | Username | Password |
| --- | --- | --- |
| Owner | `owner` | `owner123` |
| Pelanggan | `budi` | `rahasia123` |

Ganti password sebelum dipakai di lingkungan nyata.

## Konfigurasi

`app/config/config.php`:

- `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` — dapat dioverride lewat env `TM_DB_HOST`, `TM_DB_USER`, `TM_DB_PASS`, `TM_DB_NAME`.
- `BASE_URL` dideteksi otomatis. Bisa dipaksa lewat env `TM_BASE_URL`.
- `UPLOAD_MAKS_BYTE` — batas unggahan gambar (2 MB).

## Izin folder unggahan

Apache XAMPP berjalan sebagai user `daemon`, sedangkan folder proyek biasanya milik user Anda. Agar unggah foto menu, bukti bayar, dan QRIS berhasil:

```bash
chmod -R 777 public/uploads
```

Ini khusus pengembangan lokal. Pada server produksi, gunakan pemilik/grup yang tepat, bukan `777`.

Folder:

- `public/uploads/menu` — foto menu
- `public/uploads/bukti` — bukti pembayaran
- `public/uploads/qris` — gambar QRIS

Folder unggahan dilindungi `.htaccess` agar file skrip tidak dapat dieksekusi.

## Menjalankan

Letakkan folder ini di `htdocs`, lalu buka:

```
http://localhost/database/tokoMakanan/
```

Pastikan Apache dan MySQL dari XAMPP sudah berjalan.

## Membuka dari HP (satu Wi-Fi)

1. Pastikan HP dan komputer berada di jaringan Wi-Fi yang sama.
2. Cari IP LAN komputer:

   ```bash
   ip -4 addr show | grep "inet "
   ```

   Contoh hasil: `inet 192.168.1.10/24` → IP-nya `192.168.1.10`.
3. Di browser HP, buka:

   ```
   http://<IP-LAN>/database/tokoMakanan/
   ```

   Contoh: `http://192.168.1.10/database/tokoMakanan/`.

Apache mendengarkan di semua antarmuka, dan `BASE_URL` menyesuaikan otomatis dengan alamat yang dipakai, jadi tidak perlu mengubah konfigurasi. IP dari DHCP bisa berubah setelah komputer reconnect; cek ulang langkah 2 bila alamat lama tidak bisa dibuka.

Jika HP tetap tidak bisa terhubung padahal satu Wi-Fi:

- Banyak Wi-Fi kampus/kantor memakai **client isolation** sehingga perangkat tidak bisa saling terhubung. Solusi: gunakan hotspot HP, lalu sambungkan komputer ke hotspot tersebut dan akses IP komputer yang baru.
- Pastikan firewall komputer mengizinkan port 80: `sudo ufw allow 80/tcp` (Ubuntu) atau `sudo firewall-cmd --add-service=http --permanent && sudo firewall-cmd --reload` (Fedora).
- Cek dari komputer sendiri: `curl http://<IP-LAN>/database/tokoMakanan/` harus menghasilkan halaman beranda.

Untuk akses dari luar jaringan lokal, gunakan tunnel seperti Cloudflare Tunnel atau ngrok (misalnya `ngrok http 80`) alih-alih membuka port router ke internet. Sebelum membuka akses, ganti password owner yang masih default dan jangan biarkan MySQL tanpa password.

## Alur status pesanan

1. Pelanggan checkout → status `menunggu_konfirmasi`, stok langsung dikurangi.
2. Owner menerima → `dimasak` (waktu terima dicatat).
3. Setelah `durasi_siap_menit` → `siap` (dihitung otomatis saat halaman dibaca).
4. Setelah `durasi_diantar_menit` → `diantar`.
5. Pelanggan menekan **Pesanan Diterima** → `diterima`.
6. Untuk COD, status bayar otomatis menjadi `lunas` saat pesanan diterima.

Pesanan non-COD hanya bisa diterima owner setelah pembayaran diverifikasi `lunas`. Pembatalan oleh pelanggan atau penolakan oleh owner mengembalikan stok menu dan topping.

Durasi dan ongkir diatur di **Panel Owner → Pengaturan**.

## Rute utama

| Rute | Keterangan |
| --- | --- |
| `/` | Katalog, pencarian, filter kategori, pagination |
| `/menu/detail/{id}` | Detail menu, topping, ulasan |
| `/akun/login`, `/akun/register`, `/akun/logout` | Autentikasi |
| `/akun/profil` | Profil dan ganti password |
| `/keranjang` | Keranjang dan ubah/hapus item |
| `/keranjang/item/{kunci}` | Ubah jumlah, topping, dan catatan satu item keranjang |
| `/checkout`, `/checkout/proses` | Checkout dan pembuatan pesanan |
| `/pesanan` | Riwayat pesanan pelanggan |
| `/pesanan/detail/{kode}` | Detail, timeline status, rating |
| `/pesanan/bayar/{kode}` | Instruksi dan unggah bukti bayar |
| `/pesanan/status/{kode}` | JSON status untuk polling 5 detik |
| `/owner` | Dashboard owner |
| `/ownermenu`, `/ownerkategori`, `/ownertopping` | Kelola katalog |
| `/ownerpesanan` | Daftar dan detail pesanan |
| `/ownerpelanggan` | Daftar pelanggan terdaftar dan riwayat pembeliannya |
| `/ownerpelanggan/detail/{id}` | Profil pelanggan, statistik belanja, riwayat, dan reset password |
| `/ownerrating` | Rating dan rekap per menu |
| `/ownerlaporan` | Laporan rentang tanggal |
| `/ownerpengaturan` | Ongkir, durasi, QRIS, e-wallet, transfer |

## Pengujian

Pengujian integrasi memakai satu seam HTTP: server PHP built-in dijalankan otomatis, database uji terpisah `toko_makanan_test` dibuat dari `tests/schema.sql`, dan folder unggahan diarahkan ke direktori sementara.

```bash
/opt/lampp/bin/php tests/run.php
```

Yang diuji antara lain: registrasi/login/otorisasi, katalog dan pagination, keranjang dengan topping, rollback stok saat checkout gagal, snapshot harga, pembatalan/penolakan yang mengembalikan stok, status otomatis, rating (termasuk rating ganda), pembayaran non-COD (unggah bukti valid/tidak valid/terlalu besar, tolak, unggah ulang, verifikasi), CRUD owner, CSRF, dan logout.

Database uji dibuat ulang setiap kali skrip dijalankan. Database `toko_makanan` tidak disentuh. Port default `8099`, bisa diubah lewat `TM_TEST_PORT`. Kredensial MySQL dapat diatur lewat `TM_DB_USER` / `TM_DB_PASS`.

## Struktur folder

```
app/
  config/       konfigurasi aplikasi dan database
  controllers/  ................... controller publik dan owner
  core/         router, controller dasar, database, auth, upload, keranjang
  helpers/      fungsi tampilan (rupiah, tanggal, badge, dll.)
  models/       akses data
  views/        template dan halaman
public/
  css/, js/     Bootstrap dan gaya kustom
  img/          placeholder gambar
  uploads/      unggahan pengguna (dilindungi)
  index.php     front controller
sql/demo.sql    data katalog contoh (opsional)
tests/          schema uji, router server uji, runner integrasi
```

## Catatan keamanan

- Password disimpan dengan `password_hash` (bcrypt).
- Semua form POST memakai token CSRF.
- Semua keluaran dinamis di-escape dengan `htmlspecialchars`.
- Query memakai prepared statement PDO.
- Unggahan divalidasi sebagai gambar (JPG/PNG/WEBP) dan dibatasi 2 MB.
- Pembayaran disimulasikan; tidak ada payment gateway nyata.
