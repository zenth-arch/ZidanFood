-- =====================================================================
-- Data katalog contoh untuk Toko Makanan (OPSIONAL).
--
-- Jalankan lewat phpMyAdmin atau:
--   mysql -u root toko_makanan < sql/demo.sql
--
-- Sifat idempoten: aman dijalankan berulang. Data yang sudah ada tidak
-- diduplikasi dan pengaturan yang sudah diubah owner tidak ditimpa.
-- File ini TIDAK membuat akun owner/pelanggan dan TIDAK membuat tabel.
-- Struktur database tetap tanggung jawab pemilik (lihat README).
-- =====================================================================

-- ---------------------------------------------------------------------
-- Kategori
-- ---------------------------------------------------------------------
INSERT INTO kategori (nama) VALUES
  ('Makanan'),
  ('Minuman'),
  ('Camilan')
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

-- ---------------------------------------------------------------------
-- Topping (global, berlaku untuk semua menu)
-- ---------------------------------------------------------------------
INSERT INTO topping (nama, harga, stok, aktif)
SELECT 'Telur', 5000, 50, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM topping WHERE nama = 'Telur');

INSERT INTO topping (nama, harga, stok, aktif)
SELECT 'Keju', 5000, 30, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM topping WHERE nama = 'Keju');

INSERT INTO topping (nama, harga, stok, aktif)
SELECT 'Sambal Ekstra', 0, 100, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM topping WHERE nama = 'Sambal Ekstra');

-- ---------------------------------------------------------------------
-- Menu contoh
-- ---------------------------------------------------------------------
INSERT INTO menu (kategori_id, nama, deskripsi, harga, stok, aktif)
SELECT k.id,
       'Nasi Goreng Spesial',
       'Nasi goreng kampung dengan telur, ayam suwir, dan kerupuk.',
       20000, 20, 1
FROM kategori k
WHERE k.nama = 'Makanan'
  AND NOT EXISTS (SELECT 1 FROM menu m WHERE m.nama = 'Nasi Goreng Spesial');

INSERT INTO menu (kategori_id, nama, deskripsi, harga, stok, aktif)
SELECT k.id,
       'Ayam Geprek Sambal Bawang',
       'Ayam krispi digeprek sambal bawang pedas, disajikan dengan nasi hangat.',
       18000, 15, 1
FROM kategori k
WHERE k.nama = 'Makanan'
  AND NOT EXISTS (SELECT 1 FROM menu m WHERE m.nama = 'Ayam Geprek Sambal Bawang');

INSERT INTO menu (kategori_id, nama, deskripsi, harga, stok, aktif)
SELECT k.id,
       'Es Teh Manis',
       'Teh tubruk dingin manis segar.',
       5000, 50, 1
FROM kategori k
WHERE k.nama = 'Minuman'
  AND NOT EXISTS (SELECT 1 FROM menu m WHERE m.nama = 'Es Teh Manis');

INSERT INTO menu (kategori_id, nama, deskripsi, harga, stok, aktif)
SELECT k.id,
       'Pisang Goreng Keju',
       'Pisang goreng renyah dengan topping keju dan susu kental manis.',
       12000, 10, 1
FROM kategori k
WHERE k.nama = 'Camilan'
  AND NOT EXISTS (SELECT 1 FROM menu m WHERE m.nama = 'Pisang Goreng Keju');

-- ---------------------------------------------------------------------
-- Pengaturan awal
--
-- INSERT IGNORE: baris yang sudah ada dibiarkan apa adanya, sehingga
-- perubahan owner (ongkir, durasi, rekening) tidak tertimpa.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES
  ('nama_toko',            'Toko Makanan'),
  ('ongkir',               '5000'),
  ('durasi_siap_menit',    '2'),
  ('durasi_diantar_menit', '4'),
  ('qris_gambar',          ''),
  ('ewallet_gopay',        ''),
  ('ewallet_ovo',          ''),
  ('ewallet_dana',         ''),
  ('ewallet_shopeepay',    ''),
  ('transfer_bank',        ''),
  ('transfer_nomor',       ''),
  ('transfer_atas_nama',   '');
