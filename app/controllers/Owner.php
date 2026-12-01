<?php

class Owner extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $pesananModel = $this->model('Pesanan_model');
        $menuModel = $this->model('Menu_model');
        $toppingModel = $this->model('Topping_model');
        $ratingModel = $this->model('Rating_model');

        $terbaru = $pesananModel->terbaru(6);

        foreach ($terbaru as $i => $pesanan) {
            $terbaru[$i] = $pesananModel->segarkanStatus($pesanan);
        }

        $data = [
            'judul'       => 'Dashboard Owner',
            'statistik'   => $pesananModel->statistikHariIni(),
            'ringkasan'   => $menuModel->ringkasan(),
            'topping'     => $toppingModel->ringkasan(),
            'terbaru'     => $terbaru,
            'ratingBaru'  => $ratingModel->terbaru(5),
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/index', $data);
        $this->view('templates/owner_footer');
    }
}
