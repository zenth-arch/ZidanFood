<?php

class Checkout extends Controller
{
    public function index()
    {
        Auth::requirePelanggan();

        $service = new KeranjangService;
        $rangkuman = $service->rangkum();

        if (empty($rangkuman['baris'])) {
            Flasher::set('Keranjang masih kosong.', 'warning');
            $this->redirect('keranjang');
        }

        $userModel = $this->model('User_model');
        $pengaturan = $this->model('Pengaturan_model');
        $user = $userModel->getById((int) Auth::user()['id']);

        $ongkir = (int) $pengaturan->get('ongkir', 0);

        $data = [
            'judul'       => 'Checkout',
            'baris'       => $rangkuman['baris'],
            'subtotal'    => $rangkuman['subtotal'],
            'ongkir'      => $ongkir,
            'total'       => $rangkuman['subtotal'] + $ongkir,
            'user'        => $user,
            'pengaturan'  => $pengaturan->semua(),
            'error'       => [],
            'old'         => [
                'alamat'       => $user['alamat'] ?? '',
                'catatan'      => '',
                'metode_bayar' => 'cod',
                'penyedia'     => 'gopay',
            ],
        ];

        $this->view('templates/header', $data);
        $this->view('checkout/index', $data);
        $this->view('templates/footer');
    }

    public function proses()
    {
        Auth::requirePelanggan();
        $this->cekPost();
        $this->cekCsrf('checkout');

        $service = new KeranjangService;
        $baris = $service->barisUntukCheckout();

        if (empty($baris)) {
            Flasher::set('Keranjang masih kosong.', 'warning');
            $this->redirect('keranjang');
        }

        $alamat = $this->input('alamat');
        $catatan = $this->input('catatan');
        $metode = $this->input('metode_bayar');
        $penyedia = $this->input('penyedia_bayar');

        $metodeValid = ['cod', 'qris', 'ewallet', 'transfer'];
        $penyediaValid = ['gopay', 'ovo', 'dana', 'shopeepay'];

        if ($alamat === '') {
            Flasher::set('Alamat pengiriman wajib diisi.', 'danger');
            $this->redirect('checkout');
        }

        if (mb_strlen($alamat) > 500) {
            Flasher::set('Alamat maksimal 500 karakter.', 'danger');
            $this->redirect('checkout');
        }

        if (mb_strlen($catatan) > 500) {
            Flasher::set('Catatan pesanan maksimal 500 karakter.', 'danger');
            $this->redirect('checkout');
        }

        if (!in_array($metode, $metodeValid, true)) {
            Flasher::set('Metode pembayaran tidak valid.', 'danger');
            $this->redirect('checkout');
        }

        if ($metode === 'ewallet' && !in_array($penyedia, $penyediaValid, true)) {
            Flasher::set('Pilih penyedia e-wallet terlebih dahulu.', 'danger');
            $this->redirect('checkout');
        }

        if ($metode !== 'ewallet') {
            $penyedia = '';
        }

        $pengaturan = $this->model('Pengaturan_model');
        $ongkir = (int) $pengaturan->get('ongkir', 0);

        try {
            $pesananModel = $this->model('Pesanan_model');
            $hasil = $pesananModel->buat(
                (int) Auth::user()['id'],
                $alamat,
                $catatan,
                $metode,
                $penyedia,
                $baris,
                $ongkir
            );

            $service->kosong();

            Flasher::set('Pesanan ' . $hasil['kode'] . ' berhasil dibuat.', 'success');

            $this->redirect(
                $metode === 'cod'
                    ? 'pesanan/detail/' . $hasil['kode']
                    : 'pesanan/bayar/' . $hasil['kode']
            );
        } catch (RuntimeException $e) {
            Flasher::set($e->getMessage(), 'danger');
            $this->redirect('checkout');
        }
    }
}
