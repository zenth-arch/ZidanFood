<?php

class OwnerMenu extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $menuModel = $this->model('Menu_model');
        $kategoriModel = $this->model('Kategori_model');

        $keyword = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
        $kategoriId = isset($_GET['kategori']) && is_numeric($_GET['kategori']) ? (int) $_GET['kategori'] : 0;
        $status = isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '';

        $paginasi = $this->paginate($menuModel->hitungOwner($keyword, $kategoriId, $status), 10);

        $data = $paginasi + [
            'judul'      => 'Kelola Menu',
            'daftar'     => $menuModel->daftarOwner(
                $paginasi['perHalaman'],
                $paginasi['offset'],
                $keyword,
                $kategoriId,
                $status
            ),
            'kategori'   => $kategoriModel->semuaSederhana(),
            'keyword'    => $keyword,
            'kategoriId' => $kategoriId,
            'status'     => $status,
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/menu_index', $data);
        $this->view('templates/owner_footer');
    }

    public function tambah()
    {
        Auth::requireOwner();

        $kategoriModel = $this->model('Kategori_model');
        $menuModel = $this->model('Menu_model');

        $data = [
            'judul'    => 'Tambah Menu',
            'error'    => [],
            'kategori' => $kategoriModel->semuaSederhana(),
            'old'      => [
                'nama'        => '',
                'kategori_id' => '',
                'deskripsi'   => '',
                'harga'       => '',
                'stok'        => '',
                'aktif'       => 1,
                'foto'        => null,
            ],
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->cekCsrf('ownermenu/tambah');

            $data['old'] = $this->ambilInput();
            $data['old']['foto'] = null;
            $error = $this->validasi($data['old']);

            if (empty($error)) {
                $foto = Upload::gambar($_FILES['foto'] ?? null, 'menu', $error);

                if (empty($error)) {
                    $data['old']['foto'] = $foto;

                    try {
                        $menuModel->tambah($data['old']);
                        Flasher::set('Menu berhasil ditambahkan.', 'success');
                        $this->redirect('ownermenu');
                    } catch (PDOException $e) {
                        Upload::hapus('menu', $foto);
                        error_log('Gagal menambah menu: ' . $e->getMessage());
                        $error[] = 'Menu gagal disimpan. Silakan coba lagi.';
                    }
                }
            }

            $data['error'] = $error;
        }

        $this->view('templates/owner_header', $data);
        $this->view('owner/menu_form', $data);
        $this->view('templates/owner_footer');
    }

    public function ubah($id = 0)
    {
        Auth::requireOwner();

        $kategoriModel = $this->model('Kategori_model');
        $menuModel = $this->model('Menu_model');
        $menu = $menuModel->getById((int) $id);

        if (!$menu) {
            Flasher::set('Menu tidak ditemukan.', 'danger');
            $this->redirect('ownermenu');
        }

        $data = [
            'judul'    => 'Ubah Menu',
            'error'    => [],
            'kategori' => $kategoriModel->semuaSederhana(),
            'old'      => [
                'id'          => (int) $menu['id'],
                'nama'        => $menu['nama'],
                'kategori_id' => (int) $menu['kategori_id'],
                'deskripsi'   => $menu['deskripsi'] ?? '',
                'harga'       => (int) $menu['harga'],
                'stok'        => (int) $menu['stok'],
                'aktif'       => (int) $menu['aktif'],
                'foto'        => $menu['foto'],
            ],
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->cekCsrf('ownermenu/ubah/' . (int) $menu['id']);

            $data['old'] = $this->ambilInput();
            $data['old']['id'] = (int) $menu['id'];
            $data['old']['foto'] = $menu['foto'];
            $error = $this->validasi($data['old']);
            $fotoBaru = null;

            if (empty($error)) {
                $fotoBaru = Upload::gambar($_FILES['foto'] ?? null, 'menu', $error);
            }

            if (empty($error)) {
                $data['old']['foto'] = $fotoBaru !== null ? $fotoBaru : $menu['foto'];

                try {
                    $menuModel->ubah((int) $menu['id'], $data['old']);

                    if ($fotoBaru !== null && !empty($menu['foto'])) {
                        Upload::hapus('menu', $menu['foto']);
                    }

                    Flasher::set('Menu berhasil diperbarui.', 'success');
                    $this->redirect('ownermenu');
                } catch (PDOException $e) {
                    Upload::hapus('menu', $fotoBaru);
                    error_log('Gagal mengubah menu: ' . $e->getMessage());
                    $error[] = 'Menu gagal diperbarui. Silakan coba lagi.';
                    $data['old']['foto'] = $menu['foto'];
                }
            }

            $data['error'] = $error;
        }

        $this->view('templates/owner_header', $data);
        $this->view('owner/menu_form', $data);
        $this->view('templates/owner_footer');
    }

    public function hapus()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownermenu');

        $menuModel = $this->model('Menu_model');
        $id = (int) ($_POST['id'] ?? 0);
        $menu = $menuModel->getById($id);

        if (!$menu) {
            Flasher::set('Menu tidak ditemukan.', 'danger');
            $this->redirect('ownermenu');
        }

        try {
            $menuModel->hapus($id);

            if (!empty($menu['foto'])) {
                Upload::hapus('menu', $menu['foto']);
            }

            Flasher::set('Menu berhasil dihapus.', 'success');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Flasher::set('Menu sudah memiliki riwayat pesanan sehingga tidak bisa dihapus. Nonaktifkan saja.', 'danger');
            } else {
                error_log('Gagal menghapus menu: ' . $e->getMessage());
                Flasher::set('Menu gagal dihapus.', 'danger');
            }
        }

        $this->redirect('ownermenu');
    }

    public function aktif()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownermenu');

        $menuModel = $this->model('Menu_model');
        $id = (int) ($_POST['id'] ?? 0);
        $menu = $menuModel->getById($id);

        if (!$menu) {
            Flasher::set('Menu tidak ditemukan.', 'danger');
            $this->redirect('ownermenu');
        }

        $menuModel->setAktif($id, (int) $menu['aktif'] !== 1);
        Flasher::set('Status menu diperbarui.', 'success');
        $this->redirect('ownermenu');
    }

    private function ambilInput()
    {
        return [
            'nama'        => $this->input('nama'),
            'kategori_id' => $this->inputInt('kategori_id') ?? 0,
            'deskripsi'   => $this->input('deskripsi'),
            'harga'       => $this->inputInt('harga'),
            'stok'        => $this->inputInt('stok'),
            'aktif'       => isset($_POST['aktif']) ? 1 : 0,
        ];
    }

    private function validasi(array $input)
    {
        $error = [];
        $kategoriModel = $this->model('Kategori_model');

        if ($input['nama'] === '') {
            $error[] = 'Nama menu wajib diisi.';
        } elseif (mb_strlen($input['nama']) > 150) {
            $error[] = 'Nama menu maksimal 150 karakter.';
        }

        if ((int) $input['kategori_id'] <= 0 || !$kategoriModel->getById((int) $input['kategori_id'])) {
            $error[] = 'Pilih kategori yang valid.';
        }

        if ($input['harga'] === null || $input['harga'] <= 0) {
            $error[] = 'Harga harus angka lebih dari 0.';
        } elseif ($input['harga'] > 2147483647) {
            $error[] = 'Harga terlalu besar.';
        }

        if ($input['stok'] === null || $input['stok'] < 0) {
            $error[] = 'Stok tidak boleh negatif.';
        }

        if (mb_strlen($input['deskripsi']) > 1000) {
            $error[] = 'Deskripsi maksimal 1000 karakter.';
        }

        return $error;
    }
}
