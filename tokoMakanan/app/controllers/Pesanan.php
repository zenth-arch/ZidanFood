<?php

class Pesanan extends Controller
{
    public function index()
    {
        Auth::requirePelanggan();

        $pesananModel = $this->model('Pesanan_model');
        $userId = (int) Auth::user()['id'];

        $paginasi = $this->paginate($pesananModel->hitungRiwayat($userId), 8);
        $daftar = $pesananModel->riwayat($userId, $paginasi['perHalaman'], $paginasi['offset']);

        foreach ($daftar as $i => $pesanan) {
            $daftar[$i] = $pesananModel->segarkanStatus($pesanan);
        }

        $data = $paginasi + [
            'judul'   => 'Pesanan Saya',
            'daftar'  => $daftar,
        ];

        $this->view('templates/header', $data);
        $this->view('pesanan/index', $data);
        $this->view('templates/footer');
    }

    public function detail($kode = '')
    {
        Auth::requirePelanggan();

        $pesananModel = $this->model('Pesanan_model');
        $ratingModel = $this->model('Rating_model');
        $userId = (int) Auth::user()['id'];

        $pesanan = $pesananModel->getMilik((string) $kode, $userId);

        if (!$pesanan) {
            $this->halaman404('Pesanan Tidak Ditemukan');
        }

        $pesanan = $pesananModel->segarkanStatus($pesanan);
        $items = $pesananModel->items((int) $pesanan['id']);
        $itemIds = array_map(static function ($item) {
            return (int) $item['id'];
        }, $items);

        $data = [
            'judul'       => 'Pesanan ' . $pesanan['kode'],
            'pesanan'     => $pesanan,
            'items'       => $items,
            'rating'      => $ratingModel->petaItem($itemIds),
            'bisaBayar'   => $pesanan['metode_bayar'] !== 'cod'
                && in_array($pesanan['status_bayar'], ['belum_bayar', 'ditolak'], true)
                && !in_array($pesanan['status'], ['dibatalkan', 'ditolak'], true),
            'bisaTerima'  => $pesanan['status'] === 'diantar',
            'bisaBatal'   => $pesanan['status'] === 'menunggu_konfirmasi',
            'bisaRating'  => $pesanan['status'] === 'diterima',
        ];

        $this->view('templates/header', $data);
        $this->view('pesanan/detail', $data);
        $this->view('templates/footer');
    }

    public function bayar($kode = '')
    {
        Auth::requirePelanggan();

        $pesananModel = $this->model('Pesanan_model');
        $pengaturan = $this->model('Pengaturan_model');
        $userId = (int) Auth::user()['id'];

        $pesanan = $pesananModel->getMilik((string) $kode, $userId);

        if (!$pesanan) {
            $this->halaman404('Pesanan Tidak Ditemukan');
        }

        $pesanan = $pesananModel->segarkanStatus($pesanan);

        if ($pesanan['metode_bayar'] === 'cod') {
            $this->redirect('pesanan/detail/' . $pesanan['kode']);
        }

        if ($pesanan['status_bayar'] === 'lunas') {
            Flasher::set('Pembayaran pesanan ini sudah lunas.', 'success');
            $this->redirect('pesanan/detail/' . $pesanan['kode']);
        }

        $data = [
            'judul'      => 'Pembayaran ' . $pesanan['kode'],
            'pesanan'    => $pesanan,
            'pengaturan' => $pengaturan->semua(),
            'bisaUnggah' => in_array($pesanan['status_bayar'], ['belum_bayar', 'ditolak'], true),
        ];

        $this->view('templates/header', $data);
        $this->view('pesanan/bayar', $data);
        $this->view('templates/footer');
    }

    public function unggahBukti()
    {
        Auth::requirePelanggan();
        $this->cekPost();
        $this->cekCsrf('pesanan');

        $pesananModel = $this->model('Pesanan_model');
        $userId = (int) Auth::user()['id'];
        $kode = (string) ($_POST['kode'] ?? '');

        $pesanan = $pesananModel->getMilik($kode, $userId);

        if (!$pesanan) {
            Flasher::set('Pesanan tidak ditemukan.', 'danger');
            $this->redirect('pesanan');
        }

        if ($pesanan['metode_bayar'] === 'cod') {
            Flasher::set('Pesanan COD tidak membutuhkan bukti pembayaran.', 'warning');
            $this->redirect('pesanan/detail/' . $pesanan['kode']);
        }

        if (!in_array($pesanan['status_bayar'], ['belum_bayar', 'ditolak'], true)) {
            Flasher::set('Bukti pembayaran tidak bisa diunggah pada status ini.', 'warning');
            $this->redirect('pesanan/detail/' . $pesanan['kode']);
        }

        if (!isset($_FILES['bukti']) || ($_FILES['bukti']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Flasher::set('Pilih file bukti pembayaran terlebih dahulu.', 'danger');
            $this->redirect('pesanan/bayar/' . $pesanan['kode']);
        }

        $error = [];
        $namaFile = Upload::gambar($_FILES['bukti'], 'bukti', $error);

        if ($namaFile === null) {
            Flasher::set($error[0] ?? 'Bukti pembayaran gagal diunggah.', 'danger');
            $this->redirect('pesanan/bayar/' . $pesanan['kode']);
        }

        try {
            $pesananModel->setBukti((int) $pesanan['id'], $namaFile);

            if (!empty($pesanan['bukti_bayar'])) {
                Upload::hapus('bukti', $pesanan['bukti_bayar']);
            }

            Flasher::set('Bukti pembayaran terkirim. Menunggu verifikasi owner.', 'success');
        } catch (RuntimeException $e) {
            Upload::hapus('bukti', $namaFile);
            Flasher::set($e->getMessage(), 'danger');
        }

        $this->redirect('pesanan/detail/' . $pesanan['kode']);
    }

    public function terima()
    {
        Auth::requirePelanggan();
        $this->cekPost();
        $this->cekCsrf('pesanan');

        $pesananModel = $this->model('Pesanan_model');
        $kode = (string) ($_POST['kode'] ?? '');
        $pesanan = $pesananModel->getMilik($kode, (int) Auth::user()['id']);

        if (!$pesanan) {
            Flasher::set('Pesanan tidak ditemukan.', 'danger');
            $this->redirect('pesanan');
        }

        try {
            $pesananModel->terimaPelanggan((int) $pesanan['id'], (int) Auth::user()['id']);
            Flasher::set('Pesanan ditandai sudah diterima. Silakan beri rating.', 'success');
        } catch (RuntimeException $e) {
            Flasher::set($e->getMessage(), 'danger');
        }

        $this->redirect('pesanan/detail/' . $pesanan['kode']);
    }

    public function batal()
    {
        Auth::requirePelanggan();
        $this->cekPost();
        $this->cekCsrf('pesanan');

        $pesananModel = $this->model('Pesanan_model');
        $kode = (string) ($_POST['kode'] ?? '');
        $pesanan = $pesananModel->getMilik($kode, (int) Auth::user()['id']);

        if (!$pesanan) {
            Flasher::set('Pesanan tidak ditemukan.', 'danger');
            $this->redirect('pesanan');
        }

        try {
            $pesananModel->batalkan((int) $pesanan['id'], (int) Auth::user()['id']);
            Flasher::set('Pesanan dibatalkan dan stok dikembalikan.', 'success');
        } catch (RuntimeException $e) {
            Flasher::set($e->getMessage(), 'danger');
        }

        $this->redirect('pesanan/detail/' . $pesanan['kode']);
    }

    public function rating()
    {
        Auth::requirePelanggan();
        $this->cekPost();
        $this->cekCsrf('pesanan');

        $pesananModel = $this->model('Pesanan_model');
        $ratingModel = $this->model('Rating_model');
        $userId = (int) Auth::user()['id'];
        $kode = (string) ($_POST['kode'] ?? '');
        $pesanan = $pesananModel->getMilik($kode, $userId);

        if (!$pesanan) {
            Flasher::set('Pesanan tidak ditemukan.', 'danger');
            $this->redirect('pesanan');
        }

        $tujuan = 'pesanan/detail/' . $pesanan['kode'];

        if ($pesanan['status'] !== 'diterima') {
            Flasher::set('Rating hanya bisa diberikan setelah pesanan diterima.', 'warning');
            $this->redirect($tujuan);
        }

        $itemId = $this->inputInt('item_id');
        $item = null;

        foreach ($pesananModel->items((int) $pesanan['id']) as $baris) {
            if ((int) $baris['id'] === (int) $itemId) {
                $item = $baris;
                break;
            }
        }

        if (!$item) {
            Flasher::set('Item pesanan tidak ditemukan.', 'danger');
            $this->redirect($tujuan);
        }

        if ($ratingModel->sudahMenilai((int) $item['id'])) {
            Flasher::set('Item ini sudah pernah dinilai.', 'warning');
            $this->redirect($tujuan);
        }

        $bintang = $this->inputInt('bintang');
        $komentar = $this->input('komentar');

        if ($bintang === null || $bintang < 1 || $bintang > 5) {
            Flasher::set('Pilih rating bintang 1 sampai 5.', 'danger');
            $this->redirect($tujuan);
        }

        if (mb_strlen($komentar) > 1000) {
            Flasher::set('Komentar maksimal 1000 karakter.', 'danger');
            $this->redirect($tujuan);
        }

        try {
            $ratingModel->tambah((int) $item['id'], $userId, (int) $item['menu_id'], $bintang, $komentar);
            Flasher::set('Terima kasih, rating Anda sudah tersimpan.', 'success');
        } catch (PDOException $e) {
            error_log('Rating gagal disimpan: ' . $e->getMessage());
            Flasher::set('Rating gagal disimpan. Silakan coba lagi.', 'danger');
        }

        $this->redirect($tujuan . '#item-' . (int) $item['id']);
    }

    public function status($kode = '')
    {
        if (!Auth::check()) {
            $this->json(['error' => 'Unauthorized'], 401);
        }

        $pesananModel = $this->model('Pesanan_model');
        $pesanan = $pesananModel->getMilik((string) $kode, (int) Auth::user()['id']);

        if (!$pesanan) {
            $this->json(['error' => 'Pesanan tidak ditemukan'], 404);
        }

        $pesanan = $pesananModel->segarkanStatus($pesanan);

        $this->json([
            'status'                   => $pesanan['status'],
            'status_label'             => status_pesanan_label($pesanan['status']),
            'status_bayar'             => $pesanan['status_bayar'],
            'status_bayar_label'       => status_bayar_label($pesanan['status_bayar']),
            'status_diperbarui'        => $pesanan['status_diperbarui'],
            'diterima_pada'            => $pesanan['diterima_pada'],
            'diterima_pelanggan_pada'  => $pesanan['diterima_pelanggan_pada'],
        ]);
    }
}
