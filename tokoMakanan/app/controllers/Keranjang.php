<?php

class Keranjang extends Controller
{
    public function index()
    {
        Auth::requirePelanggan();

        $service = new KeranjangService;
        $rangkuman = $service->rangkum();
        $pengaturan = $this->model('Pengaturan_model');
        $ongkir = (int) $pengaturan->get('ongkir', 0);

        if ($rangkuman['dihapus'] > 0) {
            Flasher::set('Beberapa item dihapus karena sudah tidak tersedia.', 'warning');
        }

        $data = [
            'judul'       => 'Keranjang',
            'baris'       => $rangkuman['baris'],
            'subtotal'    => $rangkuman['subtotal'],
            'ongkir'      => $ongkir,
            'total'       => $rangkuman['subtotal'] + $ongkir,
            'jumlah_item' => $rangkuman['jumlah_item'],
        ];

        $this->view('templates/header', $data);
        $this->view('keranjang/index', $data);
        $this->view('templates/footer');
    }

    public function tambah()
    {
        Auth::requirePelanggan();

        $menuId = (int) ($_POST['menu_id'] ?? 0);
        $this->cekPost();
        $this->cekCsrf($menuId > 0 ? 'menu/detail/' . $menuId : '');

        $topping = $_POST['topping'] ?? [];

        if (!is_array($topping)) {
            $topping = [];
        }

        try {
            $service = new KeranjangService;
            $service->tambah(
                $menuId,
                (int) ($_POST['qty'] ?? 1),
                (string) ($_POST['catatan'] ?? ''),
                $topping
            );

            Flasher::set('Menu ditambahkan ke keranjang.', 'success');
            $this->redirect('keranjang');
        } catch (RuntimeException $e) {
            Flasher::set($e->getMessage(), 'danger');
            $this->redirect($menuId > 0 ? 'menu/detail/' . $menuId : '');
        }
    }

    /**
     * Halaman ubah item keranjang: jumlah, catatan, dan topping.
     */
    public function item($kunci = '')
    {
        Auth::requirePelanggan();

        $service = new KeranjangService;
        $baris = $service->baris($kunci);

        if (!$baris) {
            Flasher::set('Item keranjang tidak ditemukan.', 'danger');
            $this->redirect('keranjang');
        }

        $toppingModel = $this->model('Topping_model');
        $dipilih = [];

        foreach ($baris['topping'] as $t) {
            $dipilih[(int) $t['id']] = (int) $t['qty'];
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->cekCsrf('keranjang/item/' . $kunci);

            $topping = $_POST['topping'] ?? [];

            if (!is_array($topping)) {
                $topping = [];
            }

            try {
                $service->ubahKonfigurasi(
                    $kunci,
                    (int) ($_POST['qty'] ?? 0),
                    (string) ($_POST['catatan'] ?? ''),
                    $topping
                );

                Flasher::set('Item keranjang diperbarui.', 'success');
                $this->redirect('keranjang');
            } catch (RuntimeException $e) {
                Flasher::set($e->getMessage(), 'danger');
                $this->redirect('keranjang/item/' . $kunci);
            }
        }

        $data = [
            'judul'         => 'Ubah Item',
            'baris'         => $baris,
            'menu'          => $baris['menu'],
            'daftarTopping' => $toppingModel->aktif(),
            'dipilih'       => $dipilih,
        ];

        $this->view('templates/header', $data);
        $this->view('keranjang/item', $data);
        $this->view('templates/footer', $data);
    }

    public function hapus()
    {
        Auth::requirePelanggan();
        $this->cekPost();
        $this->cekCsrf('keranjang');

        $service = new KeranjangService;
        $service->hapus((string) ($_POST['kunci'] ?? ''));

        Flasher::set('Item dihapus dari keranjang.', 'success');
        $this->redirect('keranjang');
    }

    public function kosong()
    {
        Auth::requirePelanggan();
        $this->cekPost();
        $this->cekCsrf('keranjang');

        $service = new KeranjangService;
        $service->kosong();

        Flasher::set('Keranjang dikosongkan.', 'success');
        $this->redirect('keranjang');
    }
}
