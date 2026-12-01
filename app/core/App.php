<?php

class App
{
    protected $controller = 'Home';
    protected $method = 'index';
    protected $params = [];

    public function __construct()
    {
        try {
            $this->jalankan();
        } catch (Throwable $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] ' . $e->getMessage() . ' di ' . $e->getFile() . ':' . $e->getLine());

            http_response_code(500);
            $judul = 'Terjadi Kesalahan';
            require __DIR__ . '/../views/templates/header.php';
            require __DIR__ . '/../views/templates/error.php';
            require __DIR__ . '/../views/templates/footer.php';
        }
    }

    private function jalankan()
    {
        $url = $this->parseURL();

        if (isset($url[0])) {
            $controller = $this->cariController($url[0]);

            if ($controller !== null) {
                $this->controller = $controller;
                unset($url[0]);
            } else {
                $this->halaman404();
                return;
            }
        }

        require_once __DIR__ . '/../controllers/' . $this->controller . '.php';
        $objek = new $this->controller();

        if (isset($url[1])
            && strpos($url[1], '__') !== 0
            && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $url[1])
            && is_callable([$objek, $url[1]])) {
            $this->method = $url[1];
            unset($url[1]);
        } elseif (isset($url[1]) && $url[1] !== '') {
            $this->halaman404();
            return;
        }

        $this->params = $url ? array_values($url) : [];

        call_user_func_array([$objek, $this->method], $this->params);
    }

    /**
     * Mencari file controller tanpa membedakan huruf besar/kecil.
     * Mengembalikan nama kelas (sesuai nama file) atau null.
     */
    private function cariController($nama)
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $nama)) {
            return null;
        }

        $folder = __DIR__ . '/../controllers';
        $dicari = strtolower((string) $nama);

        foreach (glob($folder . '/*.php') ?: [] as $file) {
            $kelas = basename($file, '.php');

            if (strtolower($kelas) === $dicari) {
                return $kelas;
            }
        }

        return null;
    }

    private function parseURL()
    {
        if (!isset($_GET['url'])) {
            return [];
        }

        $url = rtrim((string) $_GET['url'], '/');
        $url = filter_var($url, FILTER_SANITIZE_URL);

        if ($url === false || $url === '') {
            return [];
        }

        return explode('/', $url);
    }

    private function halaman404()
    {
        http_response_code(404);
        $judul = 'Halaman Tidak Ditemukan';
        require __DIR__ . '/../views/templates/header.php';
        require __DIR__ . '/../views/templates/404.php';
        require __DIR__ . '/../views/templates/footer.php';
    }
}
