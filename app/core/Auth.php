<?php

class Auth
{
    public static function check()
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']);
    }

    public static function user()
    {
        return self::check() ? $_SESSION['user'] : null;
    }

    public static function isOwner()
    {
        return self::check() && ($_SESSION['user']['role'] ?? '') === 'owner';
    }

    public static function isPelanggan()
    {
        return self::check() && ($_SESSION['user']['role'] ?? '') === 'pelanggan';
    }

    public static function login(array $user)
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'       => (int) $user['id'],
            'username' => $user['username'],
            'nama'     => $user['nama'],
            'role'     => $user['role'],
        ];

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function logout()
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    public static function requireLogin()
    {
        if (!self::check()) {
            Flasher::set('Silakan login terlebih dahulu.', 'warning');
            header('Location: ' . BASE_URL . '/akun/login');
            exit;
        }

        if (!self::masihAktif((int) ($_SESSION['user']['id'] ?? 0))) {
            self::logout();
            Flasher::set('Akun Anda sudah dinonaktifkan oleh owner toko.', 'danger');
            header('Location: ' . BASE_URL . '/akun/login');
            exit;
        }
    }

    /**
     * Memastikan akun yang sedang login belum dinonaktifkan owner.
     * Dicek hanya pada halaman yang butuh login, bukan setiap request.
     */
    private static function masihAktif($id)
    {
        static $hasil = [];

        if ($id <= 0) {
            return false;
        }

        if (array_key_exists($id, $hasil)) {
            return $hasil[$id];
        }

        try {
            $db = new Database;
            $row = $db->query('SELECT aktif FROM users WHERE id = :id')
                ->bind(':id', $id)
                ->single();

            $hasil[$id] = $row ? (int) ($row['aktif'] ?? 1) === 1 : false;
        } catch (Throwable $e) {
            // Kolom belum ada (database lama): jangan kunci pengguna.
            error_log('Cek status akun gagal: ' . $e->getMessage());
            $hasil[$id] = true;
        }

        return $hasil[$id];
    }

    public static function requirePelanggan()
    {
        self::requireLogin();

        if (!self::isPelanggan()) {
            Flasher::set('Halaman tersebut hanya untuk pelanggan.', 'warning');
            header('Location: ' . BASE_URL);
            exit;
        }
    }

    public static function requireOwner()
    {
        self::requireLogin();

        if (!self::isOwner()) {
            Flasher::set('Halaman tersebut hanya untuk owner.', 'danger');
            header('Location: ' . BASE_URL);
            exit;
        }
    }

    public static function csrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function csrfField()
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8')
            . '">';
    }

    public static function verifyCsrf()
    {
        $token = $_POST['csrf_token'] ?? '';

        return is_string($token)
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}
