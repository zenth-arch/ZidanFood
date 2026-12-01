<?php

class OwnerTopping extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $toppingModel = $this->model('Topping_model');
        $edit = null;

        if (isset($_GET['ubah']) && is_numeric($_GET['ubah'])) {
            $edit = $toppingModel->getById((int) $_GET['ubah']);

            if (!$edit) {
                Flasher::set('Topping tidak ditemukan.', 'danger');
                $this->redirect('ownertopping');
            }
        }

        $data = [
            'judul'  => 'Kelola Topping',
            'daftar' => $toppingModel->semua(),
            'edit'   => $edit,
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/topping', $data);
        $this->view('templates/owner_footer');
    }

    public function simpan()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownertopping');

        $toppingModel = $this->model('Topping_model');
        $id = $this->inputInt('id') ?? 0;
        $nama = $this->input('nama');
        $harga = $this->inputInt('harga');
        $stok = $this->inputInt('stok');
        $aktif = isset($_POST['aktif']) ? 1 : 0;
        $kembali = 'ownertopping' . ($id > 0 ? '?ubah=' . $id : '');

        if ($nama === '') {
            Flasher::set('Nama topping wajib diisi.', 'danger');
            $this->redirect($kembali);
        }

        if (mb_strlen($nama) > 100) {
            Flasher::set('Nama topping maksimal 100 karakter.', 'danger');
            $this->redirect($kembali);
        }

        if ($harga === null || $harga < 0) {
            Flasher::set('Harga topping tidak boleh negatif.', 'danger');
            $this->redirect($kembali);
        }

        if ($stok === null || $stok < 0) {
            Flasher::set('Stok topping tidak boleh negatif.', 'danger');
            $this->redirect($kembali);
        }

        $data = [
            'nama'  => $nama,
            'harga' => $harga,
            'stok'  => $stok,
            'aktif' => $aktif,
        ];

        try {
            if ($id > 0) {
                if (!$toppingModel->getById($id)) {
                    Flasher::set('Topping tidak ditemukan.', 'danger');
                    $this->redirect('ownertopping');
                }

                $toppingModel->ubah($id, $data);
                Flasher::set('Topping berhasil diperbarui.', 'success');
            } else {
                $toppingModel->tambah($data);
                Flasher::set('Topping berhasil ditambahkan.', 'success');
            }
        } catch (PDOException $e) {
            error_log('Gagal menyimpan topping: ' . $e->getMessage());
            Flasher::set('Topping gagal disimpan.', 'danger');
        }

        $this->redirect('ownertopping');
    }

    public function hapus()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownertopping');

        $toppingModel = $this->model('Topping_model');
        $id = (int) ($_POST['id'] ?? 0);

        if (!$toppingModel->getById($id)) {
            Flasher::set('Topping tidak ditemukan.', 'danger');
            $this->redirect('ownertopping');
        }

        try {
            $toppingModel->hapus($id);
            Flasher::set('Topping berhasil dihapus. Riwayat pesanan lama tetap tersimpan.', 'success');
        } catch (PDOException $e) {
            error_log('Gagal menghapus topping: ' . $e->getMessage());
            Flasher::set('Topping gagal dihapus.', 'danger');
        }

        $this->redirect('ownertopping');
    }

    public function aktif()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownertopping');

        $toppingModel = $this->model('Topping_model');
        $id = (int) ($_POST['id'] ?? 0);
        $topping = $toppingModel->getById($id);

        if (!$topping) {
            Flasher::set('Topping tidak ditemukan.', 'danger');
            $this->redirect('ownertopping');
        }

        $toppingModel->setAktif($id, (int) $topping['aktif'] !== 1);
        Flasher::set('Status topping diperbarui.', 'success');
        $this->redirect('ownertopping');
    }
}
