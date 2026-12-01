# BELAJAR.md — Panduan Membaca Kode Toko Makanan

Dokumen ini menjelaskan **kegunaan setiap file** dan **ke mana harus melihat** kalau ingin mengubah sesuatu. Bacalah dari atas ke bawah sekali, lalu gunakan bagian 5 sebagai kamus saat berlatih.

---

## 1. Kalau ingin mengubah nama toko

Nama toko **tidak ditulis ulang di setiap halaman**. Semua halaman mengambilnya dari satu sumber, yaitu tabel `pengaturan` dengan kunci `nama_toko`.

### Cara paling mudah (disarankan, tanpa coding)

1. Masuk sebagai owner (`owner` / `owner123`).
2. Buka menu **Pengaturan** (`/ownerpengaturan`).
3. Ubah kolom **Nama toko**, lalu **Simpan**.

Perubahan langsung tampil di header, footer, judul tab browser, halaman login/daftar, dan alt text gambar QRIS.

### Kalau ingin lewat database

```sql
UPDATE pengaturan SET nilai = 'Warung Bu Sri' WHERE kunci = 'nama_toko';
```

Atau lewat phpMyAdmin: tabel `pengaturan` → baris `nama_toko` → edit `nilai`.

### Kalau ingin mengubah nilai bawaan (fallback) lewat kode

| File | Baris | Guna |
| --- | --- | --- |
| `app/models/Pengaturan_model.php` | `private static $default = ['nama_toko' => 'Toko Makanan', ...]` | Nilai yang dipakai bila baris `nama_toko` belum ada di database |
| `app/config/config.php` | `define('APP_NAME', 'Toko Makanan');` | Nama aplikasi cadangan; dipakai view sebagai argumen kedua `pengaturan_toko('nama_toko', APP_NAME)` |
| `sql/demo.sql` | `('nama_toko', 'Toko Makanan'),` | Nilai awal saat seeder demo dijalankan pada database baru |

Urutan yang menang: **nilai di database** → nilai `$default` di model → `APP_NAME` di config. Jadi, kalau database sudah berisi `nama_toko`, mengubah `APP_NAME` saja **tidak** akan mengubah nama yang tampil.

Contoh pemakaian di view:

```php
$namaToko = pengaturan_toko('nama_toko', APP_NAME);
```

Fungsi `pengaturan_toko()` ada di `app/helpers/fungsi.php`.

---

## 2. Alur satu permintaan (pahami ini dulu)

```
Browser
  │  http://localhost/database/tokoMakanan/keranjang
  ▼
.htaccess (root)            → arahkan ke folder public/
  ▼
public/.htaccess            → kalau bukan file/folder asli, kirim ke index.php?url=keranjang
  ▼
public/index.php            → satu-satunya pintu masuk (front controller)
  ▼
app/init.php                → nyalakan error log, timezone, session, load config + core
  ▼
app/core/App.php            → pecah URL: controller "Keranjang", method "index"
  ▼
app/controllers/Keranjang.php
  ├── app/models/*.php      → ambil/simpan data lewat PDO
  └── app/views/*.php       → tampilkan HTML (header + isi + footer)
```

Aturan nama yang perlu diingat:

- URL `/ownermenu/tambah` → file `app/controllers/OwnerMenu.php`, method `tambah()`.
- Nama controller di URL **tidak peka huruf besar/kecil** (router mencarinya sendiri), tetapi nama file harus sama dengan nama class.
- URL `/menu/detail/3` → controller `Menu`, method `detail`, parameter `3`.
- Method yang diawali `__` tidak bisa dipanggil dari URL.

---

## 3. Peta folder

```
tokoMakanan/
├── .htaccess              root → public/
├── README.md              cara memasang & menjalankan
├── BELAJAR.md             dokumen ini
├── app/                   seluruh kode aplikasi
│   ├── config/            pengaturan aplikasi & database
│   ├── controllers/       penerima permintaan (otak per halaman)
│   ├── core/              mesin: router, database, auth, upload, keranjang
│   ├── helpers/           fungsi bantu tampilan
│   ├── models/            akses data (SQL)
│   └── views/             tampilan HTML
├── public/                satu-satunya folder yang boleh diakses browser
│   ├── index.php          pintu masuk
│   ├── css/, js/, img/    aset statis
│   └── uploads/           hasil unggahan pengguna
├── sql/demo.sql           data contoh opsional
└── tests/                 pengujian integrasi
```

Prinsip penting: **folder `app/` tidak boleh diakses langsung dari browser**. Hanya `public/` yang menjadi akar web.

---

## 4. Penjelasan tiap file

### 4.1 Akar proyek

| File | Kegunaan |
| --- | --- |
| `.htaccess` | Mengarahkan semua permintaan ke folder `public/`, sehingga URL tetap bersih (`/keranjang`, bukan `/public/keranjang`). |
| `README.md` | Petunjuk pemasangan, akun demo, izin folder unggahan, daftar rute, dan cara menjalankan tes. |
| `BELAJAR.md` | Dokumen yang sedang Anda baca. |

### 4.2 Folder `public/` (yang dilihat browser)

| File | Kegunaan |
| --- | --- |
| `public/index.php` | Front controller. Hanya memuat `app/init.php` lalu menjalankan `new App()`. Semua URL masuk lewat sini. |
| `public/.htaccess` | Jika URL bukan file/folder nyata, ubah menjadi `index.php?url=...`. Ini yang membuat routing `?url=` bekerja. |
| `public/css/bootstrap.min.css` | Bootstrap 5 disimpan lokal agar tidak butuh internet. |
| `public/css/style.css` | Seluruh gaya kustom: warna brand, kartu menu, keranjang, timeline status, panel owner, responsif. Ubah di sini kalau ingin mengubah tampilan. |
| `public/js/bootstrap.bundle.min.js` | JavaScript Bootstrap (dropdown, modal, collapse, alert). |
| `public/js/app.js` | Perilaku UI: toast notifikasi dan modal konfirmasi untuk form ber-atribut `data-konfirmasi`. |
| `public/img/no-food.svg` | Gambar pengganti bila menu belum punya foto. |
| `public/uploads/.htaccess` | Melarang daftar isi folder dan melarang eksekusi file skrip (php, pl, py, dll.) di folder unggahan. |
| `public/uploads/menu/` | Foto menu hasil unggahan owner (data, bukan kode). |
| `public/uploads/bukti/` | Bukti pembayaran hasil unggahan pelanggan. |
| `public/uploads/qris/` | Gambar QRIS hasil unggahan owner. |

> Isi `public/uploads/` adalah **data runtime**. Jangan diedit sebagai kode; nama filenya acak dan tercatat di database.

### 4.3 Bootstrap aplikasi

| File | Kegunaan |
| --- | --- |
| `app/init.php` | Menyalakan pelaporan error ke log, timezone `Asia/Jakarta`, session dengan cookie `httponly` + `samesite=Lax`, lalu memuat config, helper, dan seluruh core. File ini dijalankan sekali di setiap request. |
| `app/config/config.php` | `APP_NAME`, `BASE_URL` (otomatis dari request, bisa dipaksa lewat env `TM_BASE_URL`), kredensial database (`DB_*`, bisa lewat env `TM_DB_*`), dan batas unggahan `UPLOAD_MAKS_BYTE` (2 MB). |

`BASE_URL` penting: semua link dan redirect memakai konstanta ini, sehingga aplikasi tetap jalan di folder mana pun.

### 4.4 Folder `app/core/` (mesin aplikasi)

| File | Kegunaan |
| --- | --- |
| `App.php` | Router. Mengambil `?url=`, memecahnya menjadi controller/method/parameter, mencari file controller **tanpa membedakan huruf besar-kecil**, memanggil method, dan menampilkan 404 bila tidak ketemu. |
| `Controller.php` | Class dasar untuk semua controller. Menyediakan `view()`, `model()`, `redirect()`, `json()`, `paginate()`, `input()`, `inputInt()`, `cekPost()`, `cekCsrf()`, `tidakDitemukan()`, dan `halaman404()`. |
| `Database.php` | Pembungkus PDO: `query()`, `bind()`, `execute()`, `resultSet()`, `single()`, `rowCount()`, `lastInsertId()`, serta `begin()`, `commit()`, `rollback()`. Semua query memakai prepared statement. |
| `Auth.php` | Status login berbasis session: `check()`, `user()`, `isOwner()`, `isPelanggan()`, `login()`, `logout()`, serta penjaga halaman owner/pelanggan. Saat halaman butuh login, akun yang sudah dinonaktifkan owner langsung dihentikan sesinya. |
| `Flasher.php` | Pesan sekali tampil (`set()` dan `show()`), misalnya "Menu berhasil ditambahkan." Dirender sebagai toast di pojok kanan atas dan hilang otomatis setelah 5 detik. |
| `Upload.php` | Validasi dan penyimpanan gambar: cek error upload, ukuran maksimal, MIME/tipe gambar, ekstensi, nama file acak, lalu `move_uploaded_file()`. Folder dapat diarahkan lewat env `TM_UPLOAD_DIR` (dipakai saat tes). Juga menyediakan `hapus()`. |
| `KeranjangService.php` | Otak keranjang di session. Kunci baris = kombinasi menu + catatan + topping; menggabungkan baris yang sama; memvalidasi stok; menghitung subtotal dengan topping; mengganti konfigurasi topping/catatan/jumlah; menyiapkan baris untuk checkout. |

### 4.5 Folder `app/helpers/`

| File | Kegunaan |
| --- | --- |
| `fungsi.php` | Kumpulan fungsi tampilan: `e()` (escape HTML), `rupiah()`, `tanggal_id()`, `tanggal_waktu_id()`, label & badge status pesanan/pembayaran, `metode_bayar_label()`, `penyedia_bayar_label()`, URL foto menu/bukti, `potong_teks()`, `stok_info()`, `ikon_status()`, `ikon()`/`ikon_cari()` (SVG inline untuk panel owner), `pengaturan_toko()`, dan `bintang()` (★★★★☆). |

### 4.6 Folder `app/models/` (semua SQL ada di sini)

| File | Kegunaan |
| --- | --- |
| `Kategori_model.php` | Daftar kategori, hitung jumlah menu per kategori, tambah/ubah/hapus. |
| `Menu_model.php` | Query katalog publik (cari, filter kategori, pagination, hanya menu aktif), detail menu, daftar menu owner (termasuk yang nonaktif), CRUD, toggle aktif, dan ringkasan stok. |
| `Pengaturan_model.php` | Membaca semua pengaturan sekali lalu menyimpannya di cache statis; `get()` dengan nilai default; `simpan()` memakai `INSERT ... ON DUPLICATE KEY UPDATE`. |
| `Pesanan_model.php` | File terbesar. Membuat kode pesanan, membuat pesanan dalam transaksi (kurangi stok menu & topping), mesin status otomatis (`segarkanStatus()`), terima/tolak pesanan, batal, konfirmasi terima, unggah/verifikasi/tolak bukti bayar, serta statistik pelanggan, statistik, dan laporan. |
| `Rating_model.php` | Simpan rating, cek rating ganda per item, peta rating untuk daftar pesanan, ulasan per menu, rekap per menu, dan rating terbaru. |
| `Topping_model.php` | Daftar topping aktif/semua, CRUD, toggle aktif, dan ringkasan. |
| `User_model.php` | Cari user berdasarkan id/username, cek username, registrasi, ubah profil, ubah password, daftar/pencarian pelanggan untuk panel owner, serta aktif/nonaktif dan hapus akun pelanggan. |

### 4.7 Folder `app/controllers/` (satu file = satu grup halaman)

| File | Kegunaan |
| --- | --- |
| `Home.php` | Beranda katalog: pencarian `?cari=`, filter `?kategori=`, dan pagination 8 menu per halaman. |
| `Menu.php` | Detail menu: daftar topping, rata-rata rating, dan ulasan. Menu nonaktif/tidak ada → 404. |
| `Akun.php` | Login, registrasi, logout, profil, dan ganti password. Termasuk validasi input dan pengecekan role. |
| `Keranjang.php` | Tampilkan keranjang, tambah item (dengan topping & catatan), ubah item (jumlah, topping, catatan) lewat halaman khusus, hapus baris, dan kosongkan keranjang. |
| `Checkout.php` | Halaman checkout (ringkasan + alamat + metode bayar) dan `proses()` yang membuat pesanan. Bila stok berubah, transaksi dibatalkan dan pelanggan dikembalikan ke keranjang. |
| `Pesanan.php` | Riwayat pesanan, detail pesanan, halaman pembayaran, unggah bukti, konfirmasi "Pesanan diterima", pembatalan, rating, dan endpoint JSON `status()` untuk polling. |
| `Owner.php` | Dashboard owner: statistik hari ini, pesanan terbaru, dan ringkasan stok. |
| `OwnerMenu.php` | Kelola menu: daftar, tambah, ubah (termasuk unggah foto), hapus (ditolak bila sudah punya riwayat pesanan), dan toggle aktif. |
| `OwnerKategori.php` | Kelola kategori: daftar, simpan (tambah/ubah), hapus (ditolak bila masih dipakai menu). |
| `OwnerTopping.php` | Kelola topping: daftar, simpan, hapus, dan toggle aktif. |
| `OwnerPesanan.php` | Daftar pesanan dengan filter, detail pesanan, verifikasi pembayaran, tolak pembayaran, terima pesanan, dan tolak pesanan (stok dikembalikan). |
| `OwnerPelanggan.php` | Daftar pelanggan dengan pencarian/filter status, detail pelanggan beserta riwayat pembelian, reset password acak (tampil sekali), aktif/nonaktif akun, dan hapus permanen khusus akun tanpa riwayat. |
| `OwnerRating.php` | Daftar rating pelanggan dan rekap rating per menu. |
| `OwnerLaporan.php` | Laporan pesanan dalam rentang tanggal: jumlah pesanan, omzet, dan rincian. |
| `OwnerPengaturan.php` | Form pengaturan toko: nama toko, ongkir, durasi status otomatis, gambar QRIS, nomor e-wallet, dan rekening transfer. |

### 4.8 Folder `app/views/`

View hanya berisi HTML dan pemanggilan helper. Controller mengirim data lewat `$this->view('nama/file', $data)`.

**Template bersama**

| File | Kegunaan |
| --- | --- |
| `templates/header.php` | Bagian atas halaman publik: `<head>`, CSS, navbar, nama toko, jumlah keranjang, menu login/akun. |
| `templates/footer.php` | Penutup halaman publik: footer, modal konfirmasi, JavaScript Bootstrap, dan `app.js`. |
| `templates/owner_header.php` | Bagian atas panel owner: sidebar/navbar owner dan nama toko. |
| `templates/owner_footer.php` | Penutup panel owner: modal konfirmasi dan JavaScript. |
| `templates/modal_konfirmasi.php` | Modal Bootstrap yang dipakai ulang untuk konfirmasi hapus/aksi. Teks dan warna diisi oleh `app.js` dari atribut `data-konfirmasi*`. |
| `templates/pagination.php` | Komponen tombol halaman sebelumnya/berikutnya; dipakai katalog, pesanan, laporan, dll. |
| `templates/404.php` | Halaman "tidak ditemukan". |
| `templates/error.php` | Halaman error umum (misalnya kesalahan tak terduga). |

**Halaman publik dan pelanggan**

| File | Kegunaan |
| --- | --- |
| `home/index.php` | Katalog: kartu menu, harga, stok, pencarian, filter kategori, pagination. |
| `menu/detail.php` | Detail menu, pilihan topping, jumlah, catatan, tombol tambah ke keranjang, dan daftar ulasan. |
| `keranjang/index.php` | Daftar item keranjang, satu tombol Ubah per item, hapus, ringkasan harga, dan tombol checkout. |
| `keranjang/item.php` | Halaman ubah item: jumlah, catatan, topping tercentang otomatis, dan perkiraan subtotal langsung. |
| `checkout/index.php` | Form alamat, catatan, pilihan metode bayar (COD/QRIS/e-wallet/transfer), dan ringkasan total. |
| `akun/login.php` | Form masuk. |
| `akun/register.php` | Form daftar pelanggan. |
| `akun/profil.php` | Profil pelanggan dan form ganti password. |
| `pesanan/index.php` | Riwayat pesanan pelanggan beserta status. |
| `pesanan/detail.php` | Detail pesanan, timeline status, tombol batal/terima, form rating per item, dan polling status 5 detik. |
| `pesanan/bayar.php` | Instruksi pembayaran, gambar QRIS, nomor rekening/e-wallet, dan form unggah bukti. |

**Halaman owner**

| File | Kegunaan |
| --- | --- |
| `owner/index.php` | Dashboard: kartu statistik hari ini, pesanan terbaru, ringkasan menu (aktif/stok habis), topping, dan rating baru. |
| `owner/menu_index.php` | Tabel menu dengan filter, status aktif, stok, dan aksi ubah/hapus. |
| `owner/menu_form.php` | Form tambah/ubah menu, termasuk unggah foto dan pratinjau. |
| `owner/kategori.php` | Tabel dan form kategori. |
| `owner/topping.php` | Tabel dan form topping. |
| `owner/pesanan_index.php` | Daftar pesanan dengan filter status/pembayaran/tanggal. |
| `owner/pesanan_detail.php` | Detail pesanan untuk owner: item, bukti bayar, tombol verifikasi/tolak bayar, terima/tolak pesanan. |
| `owner/pelanggan_index.php` | Daftar pelanggan terdaftar dengan pencarian, filter aktif/nonaktif, jumlah pesanan, total belanja, pesanan terakhir, serta tombol nonaktifkan/hapus. |
| `owner/pelanggan_detail.php` | Profil pelanggan, statistik belanja, riwayat pembelian, status akun, reset password, dan hapus permanen. |
| `owner/rating.php` | Daftar ulasan dan rekap bintang per menu. |
| `owner/laporan.php` | Filter rentang tanggal, ringkasan omzet, dan tabel pesanan. |
| `owner/pengaturan.php` | Form pengaturan toko dan unggah QRIS. |

### 4.9 Folder `sql/`

| File | Kegunaan |
| --- | --- |
| `sql/demo.sql` | Data contoh opsional: kategori, topping, 4 menu, dan pengaturan awal. Idempoten (aman dijalankan berulang) dan tidak membuat akun/tabel. |

### 4.10 Folder `tests/`

| File | Kegunaan |
| --- | --- |
| `tests/schema.sql` | Struktur database untuk pengujian (juga bisa dipakai sebagai referensi skema). Tidak berisi data. |
| `tests/router.php` | Router untuk server PHP built-in: meneruskan semua URL ke `public/index.php` seperti `.htaccess`. |
| `tests/run.php` | Runner integrasi: membuat ulang database `toko_makanan_test`, mengisi data uji, menjalankan server di port 8099, lalu menguji alur lewat HTTP (167 asersi). |

Menjalankan tes:

```bash
/opt/lampp/bin/php tests/run.php
```

Variabel lingkungan yang bisa dipakai: `TM_TEST_PORT`, `TM_TEST_DB`, `TM_TEST_UPLOAD`, `TM_DB_USER`, `TM_DB_PASS`.

---

## 5. Kamus: "mau ubah X, buka file Y"

| Kebutuhan | File utama |
| --- | --- |
| Nama toko | Panel owner → Pengaturan (data di tabel `pengaturan`); fallback: `app/models/Pengaturan_model.php` |
| Ongkir, durasi status otomatis | Panel owner → Pengaturan / `pengaturan` |
| Rekening, e-wallet, QRIS | Panel owner → Pengaturan |
| Warna, font, jarak, tampilan | `public/css/style.css` |
| Teks judul halaman | `app/views/...` dan controller terkait (`'judul' => ...`) |
| Jumlah menu per halaman | `app/controllers/Home.php` (`paginate(..., 8)`) |
| Batas ukuran & tipe gambar | `app/core/Upload.php`, `UPLOAD_MAKS_BYTE` di config |
| Aturan status otomatis | `app/models/Pesanan_model.php` (`segarkanStatus()`) |
| Perhitungan harga & topping | `app/core/KeranjangService.php` dan `Pesanan_model::buat()` |
| Format rupiah/tanggal | `app/helpers/fungsi.php` |
| Menambah menu/kategori/topping | Panel owner (tanpa coding) |
| Menambah halaman baru | Buat controller + view + rute otomatis dari nama |
| Koneksi database | `app/config/config.php` |
| Pembatasan akses owner/pelanggan | `app/core/Auth.php` + pengecekan di controller |
| Pesan error/validasi | Controller terkait dan view form |

---

## 6. Konsep yang dipakai (glosarium singkat)

| Istilah | Arti di proyek ini |
| --- | --- |
| **MVC** | Model = data/SQL, View = HTML, Controller = penghubung keduanya. |
| **Front controller** | Semua request masuk lewat `public/index.php`. |
| **Routing** | `App.php` memetakan URL ke controller/method. |
| **CSRF token** | Nilai acak di setiap form POST; dicek `cekCsrf()` untuk mencegah form palsu. |
| **Prepared statement** | Cara PDO mengirim query dan nilai terpisah, sehingga aman dari SQL injection. |
| **Snapshot harga** | Nama dan harga menu disalin ke `pesanan_item` saat checkout, agar riwayat tidak berubah saat harga menu diubah. |
| **Transaksi database** | `begin/commit/rollback`; dipakai saat membuat pesanan dan mengembalikan stok. |
| **Lazy status** | Status `siap`/`diantar` dihitung saat halaman dibaca, bukan oleh cron. |
| **Session** | Tempat menyimpan status login dan isi keranjang. |
| **Flash message** | Pesan singkat sekali tampil setelah redirect. |
| **Escaping** | `e()` mengubah karakter HTML agar teks pengguna tidak dieksekusi browser (anti-XSS). |

---

## 7. Latihan aman (urutan yang disarankan)

1. **Tanpa coding:** ubah nama toko, ongkir, dan durasi lewat panel owner. Perhatikan perubahan di halaman publik.
2. **CSS:** ubah warna `--brand` di `public/css/style.css`, lihat hasilnya.
3. **Teks:** ubah judul di `app/views/home/index.php` atau footer di `app/views/templates/footer.php`.
4. **Helper:** tambahkan fungsi baru di `app/helpers/fungsi.php`, panggil dari salah satu view.
5. **Query:** buka `app/models/Menu_model.php`, pelajari method `publik()`, lalu coba ubah urutan menu.
6. **Controller + view baru:** buat `app/controllers/Tentang.php` dengan method `index()` yang memanggil `$this->view('tentang/index')`, lalu buat `app/views/tentang/index.php`. Buka `/tentang`.
7. **Tes:** jalankan `php tests/run.php` sebelum dan sesudah perubahan untuk memastikan tidak ada yang rusak.
8. **Baca alur nyata:** buka `app/controllers/Checkout.php` → `app/models/Pesanan_model.php` (`buat()`) → `app/views/pesanan/detail.php`, lalu ikuti satu pesanan dari dibuat sampai diterima.

> Tips: setiap kali ingin mengubah perilaku, cari dulu teks atau nama method dengan `grep -rn "kata_kunci" app/`. Hampir semua logika bisnis ada di model, sedangkan controller hanya mengatur alur dan validasi.
