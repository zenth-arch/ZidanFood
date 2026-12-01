<?php

class Akun extends Controller
{
    public function login()
    {
        if (Auth::check()) {
            $this->redirect(Auth::isOwner() ? 'owner' : '');
        }

        $data = [
            'judul' => 'Masuk',
            'error' => [],
            'old'   => ['username' => ''],
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->cekCsrf('akun/login');

            $userModel = $this->model('User_model');
            $username = $this->input('username');
            $password = $_POST['password'] ?? '';
            $password = is_string($password) ? $password : '';

            $data['old']['username'] = $username;

            if ($username === '') {
                $data['error'][] = 'Username wajib diisi.';
            } elseif (mb_strlen($username) > 50) {
                $data['error'][] = 'Username maksimal 50 karakter.';
            }

            if ($password === '') {
                $data['error'][] = 'Password wajib diisi.';
            }

            if (empty($data['error'])) {
                $user = $userModel->getByUsername($username);

                if ($user && password_verify($password, $user['password'])) {
                    if ((int) ($user['aktif'] ?? 1) !== 1) {
                        $data['error'][] = 'Akun ini dinonaktifkan. Hubungi owner toko untuk mengaktifkan kembali.';
                    } else {
                        Auth::login($user);
                        Flasher::set('Selamat datang, ' . $user['nama'] . '.', 'success');
                        $this->redirect($user['role'] === 'owner' ? 'owner' : '');
                    }
                } else {
                    $data['error'][] = 'Username atau password salah.';
                }
            }
        }

        $this->view('templates/header', $data);
        $this->view('akun/login', $data);
        $this->view('templates/footer');
    }

    public function register()
    {
        if (Auth::check()) {
            $this->redirect(Auth::isOwner() ? 'owner' : '');
        }

        $data = [
            'judul' => 'Daftar',
            'error' => [],
            'old'   => [
                'username' => '',
                'nama'     => '',
                'no_hp'    => '',
                'alamat'   => '',
            ],
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->cekCsrf('akun/register');

            $userModel = $this->model('User_model');

            $data['old'] = [
                'username' => $this->input('username'),
                'nama'     => $this->input('nama'),
                'no_hp'    => $this->input('no_hp'),
                'alamat'   => $this->input('alamat'),
            ];

            $password = $_POST['password'] ?? '';
            $konfirmasi = $_POST['password_konfirmasi'] ?? '';
            $password = is_string($password) ? $password : '';
            $konfirmasi = is_string($konfirmasi) ? $konfirmasi : '';

            if (!preg_match('/^[A-Za-z0-9._]{3,50}$/', $data['old']['username'])) {
                $data['error'][] = 'Username 3–50 karakter, hanya huruf, angka, titik, dan garis bawah.';
            }

            if (strlen($password) < 8) {
                $data['error'][] = 'Password minimal 8 karakter.';
            }

            if ($password !== $konfirmasi) {
                $data['error'][] = 'Konfirmasi password tidak sama.';
            }

            if ($data['old']['nama'] === '') {
                $data['error'][] = 'Nama wajib diisi.';
            } elseif (mb_strlen($data['old']['nama']) > 100) {
                $data['error'][] = 'Nama maksimal 100 karakter.';
            }

            if (!preg_match('/^[0-9]{10,20}$/', $data['old']['no_hp'])) {
                $data['error'][] = 'Nomor HP harus 10–20 digit angka.';
            }

            if (mb_strlen($data['old']['alamat']) > 500) {
                $data['error'][] = 'Alamat maksimal 500 karakter.';
            }

            if (empty($data['error']) && $userModel->usernameAda($data['old']['username'])) {
                $data['error'][] = 'Username sudah dipakai. Silakan pilih yang lain.';
            }

            if (empty($data['error'])) {
                try {
                    $id = $userModel->tambah(
                        $data['old']['username'],
                        $password,
                        $data['old']['nama'],
                        $data['old']['no_hp'],
                        $data['old']['alamat'] !== '' ? $data['old']['alamat'] : null
                    );

                    $user = $userModel->getById($id);

                    if ($user) {
                        Auth::login($user);
                        Flasher::set('Akun berhasil dibuat. Selamat berbelanja!', 'success');
                        $this->redirect('');
                    }
                } catch (PDOException $e) {
                    error_log('Registrasi gagal: ' . $e->getMessage());
                    $data['error'][] = 'Akun gagal dibuat. Silakan coba lagi.';
                }
            }
        }

        $this->view('templates/header', $data);
        $this->view('akun/register', $data);
        $this->view('templates/footer');
    }

    public function logout()
    {
        $this->cekPost();
        $this->cekCsrf('');

        Auth::logout();
        Flasher::set('Anda telah logout.', 'success');
        $this->redirect('akun/login');
    }

    public function profil()
    {
        Auth::requireLogin();

        $userModel = $this->model('User_model');
        $user = $userModel->getById((int) Auth::user()['id']);

        if (!$user) {
            $this->redirect('akun/login');
        }

        $data = [
            'judul' => 'Profil Saya',
            'error' => [],
            'user'  => $user,
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->cekCsrf('akun/profil');

            $nama = $this->input('nama');
            $noHp = $this->input('no_hp');
            $alamat = $this->input('alamat');
            $passwordBaru = $_POST['password_baru'] ?? '';
            $passwordKonfirmasi = $_POST['password_konfirmasi'] ?? '';
            $passwordBaru = is_string($passwordBaru) ? $passwordBaru : '';
            $passwordKonfirmasi = is_string($passwordKonfirmasi) ? $passwordKonfirmasi : '';

            if ($nama === '') {
                $data['error'][] = 'Nama wajib diisi.';
            } elseif (mb_strlen($nama) > 100) {
                $data['error'][] = 'Nama maksimal 100 karakter.';
            }

            if (!preg_match('/^[0-9]{10,20}$/', $noHp)) {
                $data['error'][] = 'Nomor HP harus 10–20 digit angka.';
            }

            if (mb_strlen($alamat) > 500) {
                $data['error'][] = 'Alamat maksimal 500 karakter.';
            }

            if ($passwordBaru !== '') {
                if (strlen($passwordBaru) < 8) {
                    $data['error'][] = 'Password baru minimal 8 karakter.';
                }

                if ($passwordBaru !== $passwordKonfirmasi) {
                    $data['error'][] = 'Konfirmasi password baru tidak sama.';
                }
            }

            if (empty($data['error'])) {
                $userModel->ubahProfil((int) $user['id'], $nama, $noHp, $alamat !== '' ? $alamat : null);

                if ($passwordBaru !== '') {
                    $userModel->ubahPassword((int) $user['id'], $passwordBaru);
                }

                $_SESSION['user']['nama'] = $nama;

                Flasher::set('Profil berhasil diperbarui.', 'success');
                $this->redirect('akun/profil');
            }

            $data['user'] = array_merge($user, [
                'nama'   => $nama,
                'no_hp'  => $noHp,
                'alamat' => $alamat,
            ]);
        }

        $this->view('templates/header', $data);
        $this->view('akun/profil', $data);
        $this->view('templates/footer');
    }
}
