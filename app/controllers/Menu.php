<?php

class Menu extends Controller
{
    public function detail($id = 0)
    {
        $menuModel = $this->model('Menu_model');
        $toppingModel = $this->model('Topping_model');
        $ratingModel = $this->model('Rating_model');

        $menu = $menuModel->getPublikById((int) $id);

        if (!$menu) {
            $this->halaman404('Menu Tidak Ditemukan');
        }

        $paginasi = $this->paginate($ratingModel->hitungUlasanMenu((int) $menu['id']), 5);

        $data = $paginasi + [
            'judul'    => $menu['nama'],
            'menu'     => $menu,
            'topping'  => $toppingModel->aktif(),
            'ulasan'   => $ratingModel->ulasanMenu((int) $menu['id'], $paginasi['perHalaman'], $paginasi['offset']),
        ];

        $this->view('templates/header', $data);
        $this->view('menu/detail', $data);
        $this->view('templates/footer');
    }
}
