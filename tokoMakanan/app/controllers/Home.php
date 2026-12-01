<?php

class Home extends Controller
{
    public function index()
    {
        $menuModel = $this->model('Menu_model');
        $kategoriModel = $this->model('Kategori_model');

        $keyword = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
        $kategoriId = isset($_GET['kategori']) && is_numeric($_GET['kategori']) ? (int) $_GET['kategori'] : 0;

        $paginasi = $this->paginate($menuModel->hitungPublik($keyword, $kategoriId), 8);

        $data = $paginasi + [
            'judul'      => 'Beranda',
            'menu'       => $menuModel->publik($paginasi['perHalaman'], $paginasi['offset'], $keyword, $kategoriId),
            'kategori'   => $kategoriModel->semuaSederhana(),
            'keyword'    => $keyword,
            'kategoriId' => $kategoriId,
        ];

        $this->view('templates/header', $data);
        $this->view('home/index', $data);
        $this->view('templates/footer');
    }
}
