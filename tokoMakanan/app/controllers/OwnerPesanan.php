<?php

class OwnerPesanan extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $pesananModel = $this->model('Pesanan_model');

        $filter = [
            'status' => isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '',
            'bayar'  => isset($_GET['bayar']) && is_string($_GET['bayar']) ? trim($_GET['bayar']) : '',
            'dari'   => isset($_GET['dari']) && is_string($_GET['dari']) ? trim($_GET['dari']) : '',
            'sampai' => isset($_GET['sampai']) && is_string($_GET['sampai']) ? trim($_GET['sampai']) : '',
            'cari'   => isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '',
        ];

        $paginasi = $this->paginate($pesananModel->hitungOwner($filter), 10);
        $daftar = $pesananModel->daftarOwner($filter, $paginasi['perHalaman'], $paginasi['offset']);

        foreach ($daftar as $i => $pesanan) {
            $daftar[$i] = $pesananModel->segarkanStatus($pesanan);
        }

        $data = $paginasi + [
            'judul'  => 'Pesanan Masuk',
            'daftar' => $daftar,
            'filter' => $filter,
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/pesanan_index', $data);
        $this->view('templates/owner_footer');
    }

    public function detail($id = 0)
    {
        Auth::requireOwner();

        $pesananModel = $this->model('Pesanan_model');
        $pesanan = $pesananModel->getById((int) $id);

        if (!$pesanan) {
            $this->halaman404('Pesanan Tidak Ditemukan');
        }

        $pesanan = $pesananModel->segarkanStatus($pesanan);
        $items = $pesananModel->items((int) $pesanan['id']);

        $data = [
            'judul'          => 'Pesanan ' . $pesanan['kode'],
            'pesanan'        => $pesanan,
            'items'          => $items,
            'bisaVerifikasi' => $pesanan['status_bayar'] === 'menunggu_verifikasi',
            'bisaTerima'     => $pesanan['status'] === 'menunggu_konfirmasi'
                && ($pesanan['metode_bayar'] === 'cod' || $pesanan['status_bayar'] === 'lunas'),
            'bisaTolak'      => $pesanan['status'] === 'menunggu_konfirmasi',
            'bisaTolakBayar' => $pesanan['status_bayar'] === 'menunggu_verifikasi',
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/pesanan_detail', $data);
        $this->view('templates/owner_footer');
    }

    public function verifikasi()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerpesanan');

        $pesananModel = $this->model('Pesanan_model');
        $id = (int) ($_POST['id'] ?? 0);

        try {
            $pesananModel->verifikasiBayar($id);
            Flasher::set('Pembayaran berhasil diverifikasi sebagai lunas.', 'success');
        } catch (RuntimeException $e) {
            Flasher::set($e->getMessage(), 'danger');
        }

        $this->redirect('ownerpesanan/detail/' . $id);
    }

    public function tolakBayar()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerpesanan');

        $pesananModel = $this->model('Pesanan_model');
        $id = (int) ($_POST['id'] ?? 0);
        $alasan = $this->input('alasan');

        if ($alasan === '') {
            Flasher::set('Alasan penolakan pembayaran wajib diisi.', 'danger');
            $this->redirect('ownerpesanan/detail/' . $id);
        }

        try {
            $pesananModel->tolakBayar($id, $alasan);
            Flasher::set('Bukti pembayaran ditolak. Pelanggan dapat mengunggah ulang.', 'success');
        } catch (RuntimeException $e) {
            Flasher::set($e->getMessage(), 'danger');
        }

        $this->redirect('ownerpesanan/detail/' . $id);
    }

    public function terima()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerpesanan');

        $pesananModel = $this->model('Pesanan_model');
        $id = (int) ($_POST['id'] ?? 0);

        try {
            $pesananModel->terima($id);
            Flasher::set('Pesanan diterima dan mulai dimasak.', 'success');
        } catch (RuntimeException $e) {
            Flasher::set($e->getMessage(), 'danger');
        }

        $this->redirect('ownerpesanan/detail/' . $id);
    }

    public function tolak()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerpesanan');

        $pesananModel = $this->model('Pesanan_model');
        $id = (int) ($_POST['id'] ?? 0);
        $alasan = $this->input('alasan');

        if ($alasan === '') {
            Flasher::set('Alasan penolakan pesanan wajib diisi.', 'danger');
            $this->redirect('ownerpesanan/detail/' . $id);
        }

        try {
            $pesananModel->tolak($id, $alasan);
            Flasher::set('Pesanan ditolak dan stok dikembalikan.', 'success');
        } catch (RuntimeException $e) {
            Flasher::set($e->getMessage(), 'danger');
        }

        $this->redirect('ownerpesanan/detail/' . $id);
    }
}
