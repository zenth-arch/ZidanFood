-- Migrasi: kolom status aktif untuk akun pelanggan.
--
-- Jalankan SEKALI pada database yang sudah ada (phpMyAdmin atau CLI):
--   mysql -u root toko_makanan < sql/migrasi_aktif_pelanggan.sql
--
-- Database baru tidak perlu file ini karena tests/schema.sql sudah memuat kolomnya.
-- Aplikasi tidak pernah menjalankan migrasi otomatis.

ALTER TABLE `users`
  ADD COLUMN `aktif` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`;
