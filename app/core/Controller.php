<?php

class Controller
{
    protected function view($view, $data = [])
    {
        $file = __DIR__ . '/../views/' . $view . '.php';

        if (!is_file($file)) {
            throw new RuntimeException('View tidak ditemukan: ' . $view);
        }

        extract($data, EXTR_SKIP);
        require $file;
    }

    protected function model($model)
    {
        $file = __DIR__ . '/../models/' . $model . '.php';

        if (!is_file($file)) {
            throw new RuntimeException('Model tidak ditemukan: ' . $model);
        }

        require_once $file;
        return new $model;
    }

    protected function redirect($url = '')
    {
        $tujuan = BASE_URL . ($url !== '' ? '/' . ltrim($url, '/') : '');
        header('Location: ' . $tujuan);
        exit;
    }

    protected function json($data, $kode = 200)
    {
        http_response_code($kode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    protected function paginate($total, $perHalaman = 8)
    {
        $total = max(0, (int) $total);
        $perHalaman = max(1, (int) $perHalaman);
        $totalHalaman = max(1, (int) ceil($total / $perHalaman));

        $halaman = $_GET['halaman'] ?? 1;
        $halaman = is_numeric($halaman) ? (int) $halaman : 1;
        $halaman = max(1, min($halaman, $totalHalaman));

        return [
            'total'        => $total,
            'totalHalaman' => $totalHalaman,
            'halaman'      => $halaman,
            'perHalaman'   => $perHalaman,
            'offset'       => ($halaman - 1) * $perHalaman,
        ];
    }

    protected function input($kunci)
    {
        $nilai = $_POST[$kunci] ?? '';
        return is_string($nilai) ? trim($nilai) : '';
    }

    protected function inputInt($kunci)
    {
        $nilai = $this->input($kunci);

        if ($nilai === '' || !preg_match('/^-?\d+$/', $nilai)) {
            return null;
        }

        return (int) $nilai;
    }

    protected function cekPost()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            Flasher::set('Permintaan tidak valid.', 'danger');
            $this->redirect('');
        }
    }

    protected function cekCsrf($kembali = '')
    {
        if (!Auth::verifyCsrf()) {
            Flasher::set('Sesi form tidak valid. Silakan coba lagi.', 'danger');
            $this->redirect($kembali);
        }
    }

    protected function tidakDitemukan($pesan = 'Data tidak ditemukan.')
    {
        Flasher::set($pesan, 'danger');
        $this->redirect('');
    }

    protected function halaman404($judul = 'Data Tidak Ditemukan')
    {
        http_response_code(404);
        $this->view('templates/header', ['judul' => $judul]);
        $this->view('templates/404');
        $this->view('templates/footer');
        exit;
    }
}
