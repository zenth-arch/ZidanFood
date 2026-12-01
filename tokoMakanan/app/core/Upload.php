<?php

class Upload
{
    /**
     * Menyimpan file gambar. Mengembalikan nama file atau null.
     * Pesan kesalahan ditambahkan ke $error.
     */
    public static function gambar($file, $folder, array &$error)
    {
        if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error[] = 'File gagal diunggah (kode ' . (int) $file['error'] . ').';
            return null;
        }

        if ((int) $file['size'] > UPLOAD_MAKS_BYTE) {
            $error[] = 'Ukuran file maksimal 2 MB.';
            return null;
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            $error[] = 'File tidak valid.';
            return null;
        }

        $info = @getimagesize($file['tmp_name']);

        if ($info === false) {
            $error[] = 'File bukan gambar yang valid.';
            return null;
        }

        $mime = $info['mime'] ?? '';
        $diizinkan = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($diizinkan[$mime])) {
            $error[] = 'Format file harus JPG, PNG, atau WEBP.';
            return null;
        }

        $folderPath = self::folderPath($folder);

        if (!is_dir($folderPath) && !mkdir($folderPath, 0755, true)) {
            $error[] = 'Folder unggahan tidak dapat dibuat.';
            return null;
        }

        $namaFile = $folder . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $diizinkan[$mime];
        $tujuan = $folderPath . '/' . $namaFile;

        if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
            $error[] = 'File gagal disimpan.';
            return null;
        }

        return $namaFile;
    }

    public static function hapus($folder, $namaFile)
    {
        if (empty($namaFile)) {
            return;
        }

        $path = self::folderPath($folder) . '/' . basename($namaFile);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Lokasi folder unggahan. Dapat diarahkan ke folder sementara saat pengujian
     * melalui variabel lingkungan TM_UPLOAD_DIR.
     */
    private static function folderPath($folder)
    {
        $dasar = getenv('TM_UPLOAD_DIR');

        if ($dasar === false || $dasar === '') {
            $dasar = __DIR__ . '/../../public/uploads';
        }

        return rtrim($dasar, '/') . '/' . $folder;
    }
}
