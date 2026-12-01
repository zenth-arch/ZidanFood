<?php

class OwnerKategori extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $kategoriModel = $this->model('Kategori_model');
        $edit = null;

        if (isset($_GET['ubah']) && is_numeric($_GET['ubah'])) {
            $edit = $kategoriModel->getById((int) $_GET['ubah']);

            if (!$edit) {
                Flasher::set('Kategori tidak ditemukan.', 'danger');
                $this->redirect('ownerkategori');
            }
        }

        $data = [
            'judul'    => 'Kelola Kategori',
            'daftar'   => $kategoriModel->semua(),
            'edit'     => $edit,
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/kategori', $data);
        $this->view('templates/owner_footer');
    }

    public function simpan()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerkategori');

        $kategoriModel = $this->model('Kategori_model');
        $id = $this->inputInt('id') ?? 0;
        $nama = $this->input('nama');

        if ($nama === '') {
            Flasher::set('Nama kategori wajib diisi.', 'danger');
            $this->redirect('ownerkategori' . ($id > 0 ? '?ubah=' . $id : ''));
        }

        if (mb_strlen($nama) > 50) {
            Flasher::set('Nama kategori maksimal 50 karakter.', 'danger');
            $this->redirect('ownerkategori' . ($id > 0 ? '?ubah=' . $id : ''));
        }

        try {
            if ($id > 0) {
                if (!$kategoriModel->getById($id)) {
                    Flasher::set('Kategori tidak ditemukan.', 'danger');
                    $this->redirect('ownerkategori');
                }

                $kategoriModel->ubah($id, $nama);
                Flasher::set('Kategori berhasil diperbarui.', 'success');
            } else {
                $kategoriModel->tambah($nama);
                Flasher::set('Kategori berhasil ditambahkan.', 'success');
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Flasher::set('Nama kategori sudah dipakai.', 'danger');
            } else {
                error_log('Gagal menyimpan kategori: ' . $e->getMessage());
                Flasher::set('Kategori gagal disimpan.', 'danger');
            }
        }

        $this->redirect('ownerkategori');
    }

    public function hapus()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerkategori');

        $kategoriModel = $this->model('Kategori_model');
        $id = (int) ($_POST['id'] ?? 0);
        $kategori = $kategoriModel->getById($id);

        if (!$kategori) {
            Flasher::set('Kategori tidak ditemukan.', 'danger');
            $this->redirect('ownerkategori');
        }

        if ($kategoriModel->jumlahMenu($id) > 0) {
            Flasher::set('Kategori masih dipakai menu sehingga tidak bisa dihapus.', 'danger');
            $this->redirect('ownerkategori');
        }

        try {
            $kategoriModel->hapus($id);
            Flasher::set('Kategori berhasil dihapus.', 'success');
        } catch (PDOException $e) {
            error_log('Gagal menghapus kategori: ' . $e->getMessage());
            Flasher::set('Kategori gagal dihapus.', 'danger');
        }

        $this->redirect('ownerkategori');
    }
}
