<?php

class Flasher
{
    public static function set($pesan, $tipe = 'success')
    {
        $_SESSION['flash'] = [
            'pesan' => $pesan,
            'tipe'  => $tipe,
        ];
    }

    /**
     * Menampilkan pesan flash sebagai toast Bootstrap di pojok kanan atas.
     * Teks dirender di sini, lalu public/js/app.js yang menjalankan animasinya.
     */
    public static function show()
    {
        if (!isset($_SESSION['flash'])) {
            return;
        }

        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        $pesan = trim((string) ($flash['pesan'] ?? ''));

        if ($pesan === '') {
            return;
        }

        $tipe = preg_replace('/[^a-z]/', '', (string) ($flash['tipe'] ?? 'success'));

        if (!in_array($tipe, ['success', 'danger', 'warning', 'info'], true)) {
            $tipe = 'success';
        }

        echo '<div class="toast-container tm-toast-wrap position-fixed end-0 p-3">'
            . '<div class="toast tm-toast tm-toast-' . $tipe . '" role="alert" aria-live="assertive"'
            . ' aria-atomic="true" data-tm-toast data-bs-delay="5000">'
            . '<div class="toast-header">'
            . '<span class="tm-toast-icon" aria-hidden="true">' . self::ikon($tipe) . '</span>'
            . '<strong class="me-auto">' . self::e(self::judul($tipe)) . '</strong>'
            . '<button type="button" class="btn-close ms-2" data-bs-dismiss="toast" aria-label="Tutup"></button>'
            . '</div>'
            . '<div class="toast-body">' . self::e($pesan) . '</div>'
            . '<div class="tm-toast-progress" aria-hidden="true"><span></span></div>'
            . '</div>'
            . '</div>';
    }

    private static function e($teks)
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }

    private static function judul($tipe)
    {
        $judul = [
            'success' => 'Berhasil',
            'danger'  => 'Gagal',
            'warning' => 'Perhatian',
            'info'    => 'Informasi',
        ];

        return $judul[$tipe] ?? 'Informasi';
    }

    private static function ikon($tipe)
    {
        $ikon = [
            'success' => '<path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022'
                . 'L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02'
                . 'l4.992-4.99a.75.75 0 0 0-.01-1.05z"/>',
            'danger'  => '<path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 4.646a.5.5 0 1 0-.708.708'
                . 'L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708'
                . 'L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z"/>',
            'warning' => '<path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767'
                . 'h13.71c.89 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0'
                . 'L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>',
            'info'    => '<path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m.93-9.412-1 4.705c-.07.34.029.533.304.533'
                . '.193 0 .468-.057.72-.176l-.06.279c-.407.176-.75.242-1.055.242-.52 0-.78-.242-.78-.65'
                . ' 0-.088.014-.176.043-.264l.884-4.154c.029-.147.043-.25.043-.323 0-.176-.087-.264-.26-.264'
                . '-.072 0-.187.014-.344.043l.058-.28c.375-.117.72-.176 1.032-.176.476 0 .684.235.684.617'
                . ' 0 .074-.014.162-.069.348M8 4.5a.906.906 0 0 1 .93.906c0 .521-.416.937-.93.937'
                . 'a.935.935 0 0 1-.937-.937c0-.52.416-.906.937-.906"/>',
        ];

        $isi = $ikon[$tipe] ?? $ikon['info'];

        return '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor"'
            . ' viewBox="0 0 16 16" focusable="false">' . $isi . '</svg>';
    }
}
