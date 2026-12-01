<?php

class OwnerLaporan extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $dari = isset($_GET['dari']) && is_string($_GET['dari']) ? trim($_GET['dari']) : date('Y-m-d');
        $sampai = isset($_GET['sampai']) && is_string($_GET['sampai']) ? trim($_GET['sampai']) : date('Y-m-d');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) || strtotime($dari) === false) {
            $dari = date('Y-m-d');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) || strtotime($sampai) === false) {
            $sampai = date('Y-m-d');
        }

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $pesananModel = $this->model('Pesanan_model');
        $paginasi = $this->paginate($pesananModel->hitungRentang($dari, $sampai), 20);
        $daftar = $pesananModel->rentang($dari, $sampai, $paginasi['perHalaman'], $paginasi['offset']);

        foreach ($daftar as $i => $pesanan) {
            $daftar[$i] = $pesananModel->segarkanStatus($pesanan);
        }

        $data = $paginasi + [
            'judul'  => 'Laporan',
            'dari'   => $dari,
            'sampai' => $sampai,
            'rekap'  => $pesananModel->rekapRentang($dari, $sampai),
            'daftar' => $daftar,
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/laporan', $data);
        $this->view('templates/owner_footer');
    }
}
