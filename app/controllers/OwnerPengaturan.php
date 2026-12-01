<?php

class OwnerPengaturan extends Controller
{
    public function index()
    {
        Auth::requireOwner();

        $pengaturan = $this->model('Pengaturan_model');

        $data = [
            'judul'      => 'Pengaturan Toko',
            'pengaturan' => $pengaturan->semua(),
        ];

        $this->view('templates/owner_header', $data);
        $this->view('owner/pengaturan', $data);
        $this->view('templates/owner_footer');
    }

    public function simpan()
    {
        Auth::requireOwner();
        $this->cekPost();
        $this->cekCsrf('ownerpengaturan');

        $pengaturan = $this->model('Pengaturan_model');

        $namaToko = $this->input('nama_toko');
        $ongkir = $this->inputInt('ongkir');
        $durasiSiap = $this->inputInt('durasi_siap_menit');
        $durasiAntar = $this->inputInt('durasi_diantar_menit');

        if ($namaToko === '') {
            Flasher::set('Nama toko wajib diisi.', 'danger');
            $this->redirect('ownerpengaturan');
        }

        if (mb_strlen($namaToko) > 100) {
            Flasher::set('Nama toko maksimal 100 karakter.', 'danger');
            $this->redirect('ownerpengaturan');
        }

        if ($ongkir === null || $ongkir < 0) {
            Flasher::set('Ongkir tidak boleh negatif.', 'danger');
            $this->redirect('ownerpengaturan');
        }

        if ($durasiSiap === null || $durasiSiap < 0 || $durasiAntar === null || $durasiAntar < 0) {
            Flasher::set('Durasi status harus angka 0 atau lebih.', 'danger');
            $this->redirect('ownerpengaturan');
        }

        $qrisLama = (string) $pengaturan->get('qris_gambar', '');
        $qrisBaru = null;
        $error = [];

        if (isset($_FILES['qris_gambar']) && ($_FILES['qris_gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $qrisBaru = Upload::gambar($_FILES['qris_gambar'], 'qris', $error);

            if ($qrisBaru === null) {
                Flasher::set($error[0] ?? 'Gambar QRIS gagal diunggah.', 'danger');
                $this->redirect('ownerpengaturan');
            }
        }

        $dataSimpan = [
            'nama_toko'            => $namaToko,
            'ongkir'               => (string) $ongkir,
            'durasi_siap_menit'    => (string) $durasiSiap,
            'durasi_diantar_menit' => (string) $durasiAntar,
            'qris_gambar'          => $qrisBaru !== null ? $qrisBaru : $qrisLama,
            'ewallet_gopay'        => $this->input('ewallet_gopay'),
            'ewallet_ovo'          => $this->input('ewallet_ovo'),
            'ewallet_dana'         => $this->input('ewallet_dana'),
            'ewallet_shopeepay'    => $this->input('ewallet_shopeepay'),
            'transfer_bank'        => $this->input('transfer_bank'),
            'transfer_nomor'       => $this->input('transfer_nomor'),
            'transfer_atas_nama'   => $this->input('transfer_atas_nama'),
        ];

        try {
            $pengaturan->simpan($dataSimpan);

            if ($qrisBaru !== null && $qrisLama !== '') {
                Upload::hapus('qris', $qrisLama);
            }

            Flasher::set('Pengaturan toko berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            if ($qrisBaru !== null) {
                Upload::hapus('qris', $qrisBaru);
            }

            error_log('Gagal menyimpan pengaturan: ' . $e->getMessage());
            Flasher::set('Pengaturan gagal disimpan.', 'danger');
        }

        $this->redirect('ownerpengaturan');
    }
}
