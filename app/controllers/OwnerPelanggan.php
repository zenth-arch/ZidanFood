<?php

class OwnerPelanggan extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $keyword = $_GET['cari'] ?? '';
        $keyword = is_string($keyword) ? trim($keyword) : '';

        $status = $_GET['status'] ?? '';
        $status = in_array($status, ['aktif', 'nonaktif'], true) ? $status : '';

        $userModel = $this->model('User_model');
        $paginasi = $this->paginate($userModel->hitungPelanggan($keyword, $status), 12);

        $data = $paginasi + [
            'judul'   => 'Pelanggan',
            'daftar'  => $userModel->daftarPelanggan($keyword, $status, $paginasi['perHalaman'], $paginasi['offset']),
            'keyword' => $keyword,
            'status'  => $status,
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/pelanggan_index', $data);
        $this->view('templates/owner_footer');
    }

    public function detail($id = 0)
    {
        Auth::requireOwner();

        $userModel = $this->model('User_model');
        $pelanggan = $userModel->getPelanggan((int) $id);

        if (!$pelanggan) {
            $this->halaman404('Pelanggan Tidak Ditemukan');
        }

        $pesananModel = $this->model('Pesanan_model');
        $paginasi = $this->paginate($pesananModel->hitungRiwayat((int) $pelanggan['id']), 10);

        // Password baru hanya ditampilkan sekali setelah owner melakukan reset.
        $passwordBaru = null;

        if (isset($_SESSION['password_baru']) && is_array($_SESSION['password_baru'])) {
            if ((int) ($_SESSION['password_baru']['user_id'] ?? 0) === (int) $pelanggan['id']) {
                $passwordBaru = (string) ($_SESSION['password_baru']['password'] ?? '');
                unset($_SESSION['password_baru']);
            }
        }

        $data = $paginasi + [
            'judul'       => 'Detail Pelanggan',
            'pelanggan'   => $pelanggan,
            'statistik'   => $pesananModel->statistikPelanggan((int) $pelanggan['id']),
            'riwayat'     => $userModel->jumlahRiwayat((int) $pelanggan['id']),
            'daftar'      => $pesananModel->riwayat((int) $pelanggan['id'], $paginasi['perHalaman'], $paginasi['offset']),
            'passwordBaru' => $passwordBaru,
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/pelanggan_detail', $data);
        $this->view('templates/owner_footer');
    }

    public function resetPassword()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerpelanggan');

        $userModel = $this->model('User_model');
        $pelanggan = $userModel->getPelanggan((int) ($this->inputInt('id') ?? 0));

        if (!$pelanggan) {
            Flasher::set('Pelanggan tidak ditemukan.', 'danger');
            $this->redirect('ownerpelanggan');
        }

        $passwordBaru = $this->buatPassword();

        $userModel->ubahPassword((int) $pelanggan['id'], $passwordBaru);

        $_SESSION['password_baru'] = [
            'user_id'  => (int) $pelanggan['id'],
            'password' => $passwordBaru,
        ];

        Flasher::set('Password ' . $pelanggan['nama'] . ' berhasil direset.', 'success');
        $this->redirect('ownerpelanggan/detail/' . (int) $pelanggan['id']);
    }

    public function nonaktifkan()
    {
        $this->ubahStatus(0);
    }

    public function aktifkan()
    {
        $this->ubahStatus(1);
    }

    /**
     * Mengaktifkan atau menonaktifkan akun pelanggan.
     * Akun dengan pesanan yang masih berjalan tidak boleh dinonaktifkan.
     */
    private function ubahStatus($aktif)
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerpelanggan');

        $userModel = $this->model('User_model');
        $pelanggan = $userModel->getPelanggan((int) ($this->inputInt('id') ?? 0));

        if (!$pelanggan) {
            Flasher::set('Pelanggan tidak ditemukan.', 'danger');
            $this->redirect('ownerpelanggan');
        }

        if ($aktif === 0) {
            $pesananModel = $this->model('Pesanan_model');
            $statistik = $pesananModel->statistikPelanggan((int) $pelanggan['id']);

            if ($statistik['aktif'] > 0) {
                Flasher::set(
                    'Masih ada ' . $statistik['aktif'] . ' pesanan berjalan. Selesaikan dulu sebelum menonaktifkan akun.',
                    'warning'
                );
                $this->redirect('ownerpelanggan/detail/' . (int) $pelanggan['id']);
            }
        }

        $userModel->setAktif((int) $pelanggan['id'], $aktif);

        Flasher::set(
            $aktif === 1
                ? 'Akun ' . $pelanggan['nama'] . ' diaktifkan kembali.'
                : 'Akun ' . $pelanggan['nama'] . ' dinonaktifkan.',
            'success'
        );

        $this->redirect('ownerpelanggan/detail/' . (int) $pelanggan['id']);
    }

    public function hapus()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerpelanggan');

        $userModel = $this->model('User_model');
        $pelanggan = $userModel->getPelanggan((int) ($this->inputInt('id') ?? 0));

        if (!$pelanggan) {
            Flasher::set('Pelanggan tidak ditemukan.', 'danger');
            $this->redirect('ownerpelanggan');
        }

        $riwayat = $userModel->jumlahRiwayat((int) $pelanggan['id']);

        if ($riwayat['pesanan'] > 0 || $riwayat['rating'] > 0) {
            Flasher::set(
                'Akun tidak bisa dihapus permanen karena sudah punya riwayat pesanan atau rating. Nonaktifkan akun ini saja.',
                'warning'
            );
            $this->redirect('ownerpelanggan/detail/' . (int) $pelanggan['id']);
        }

        $userModel->hapusPelanggan((int) $pelanggan['id']);

        Flasher::set('Akun ' . $pelanggan['nama'] . ' dihapus permanen.', 'success');
        $this->redirect('ownerpelanggan');
    }

    /**
     * Membuat password sementara yang mudah dibaca (tanpa huruf/angka mirip).
     */
    private function buatPassword($panjang = 10)
    {
        $huruf = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maks = strlen($huruf) - 1;
        $hasil = '';

        for ($i = 0; $i < $panjang; $i++) {
            $hasil .= $huruf[random_int(0, $maks)];
        }

        return $hasil;
    }
}
