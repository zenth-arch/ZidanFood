<?php

require_once __DIR__ . '/../models/Menu_model.php';
require_once __DIR__ . '/../models/Topping_model.php';

class KeranjangService
{
    private function isi()
    {
        if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }

        return $_SESSION['keranjang'];
    }

    private function simpan(array $isi)
    {
        $_SESSION['keranjang'] = $isi;
    }

    public function jumlahBaris()
    {
        return count($this->isi());
    }

    public function kosong()
    {
        unset($_SESSION['keranjang']);
    }

    private function kunci($menuId, $catatan, array $topping)
    {
        ksort($topping);
        return md5($menuId . '|' . $catatan . '|' . json_encode($topping));
    }

    /**
     * Memvalidasi menu, jumlah, catatan, dan topping sebelum disimpan.
     * Dipakai oleh tambah() dan ubahKonfigurasi().
     */
    private function siapkanItem($menuId, $qty, $catatan, array $topping)
    {
        $menuModel = new Menu_model;
        $toppingModel = new Topping_model;
        $menu = $menuModel->getById((int) $menuId);

        if (!$menu || (int) $menu['aktif'] !== 1) {
            throw new RuntimeException('Menu tidak tersedia.');
        }

        $qty = (int) $qty;

        if ($qty < 1) {
            throw new RuntimeException('Jumlah pesanan minimal 1.');
        }

        if ($qty > (int) $menu['stok']) {
            throw new RuntimeException('Stok "' . $menu['nama'] . '" hanya ' . (int) $menu['stok'] . '.');
        }

        $catatan = trim((string) $catatan);

        if (mb_strlen($catatan) > 255) {
            throw new RuntimeException('Catatan maksimal 255 karakter.');
        }

        $toppingBersih = [];

        foreach ($topping as $toppingId => $toppingQty) {
            $toppingId = (int) $toppingId;
            $toppingQty = (int) $toppingQty;

            if ($toppingId <= 0 || $toppingQty <= 0) {
                continue;
            }

            $dataTopping = $toppingModel->getById($toppingId);

            if (!$dataTopping || (int) $dataTopping['aktif'] !== 1) {
                throw new RuntimeException('Topping tidak tersedia.');
            }

            if ($toppingQty > (int) $dataTopping['stok']) {
                throw new RuntimeException('Stok topping "' . $dataTopping['nama'] . '" tidak cukup.');
            }

            $toppingBersih[$toppingId] = $toppingQty;
        }

        ksort($toppingBersih);

        return [$menu, $qty, $catatan, $toppingBersih];
    }

    public function tambah($menuId, $qty, $catatan, array $topping)
    {
        list($menu, $qty, $catatan, $toppingBersih) = $this->siapkanItem($menuId, $qty, $catatan, $topping);

        $kunci = $this->kunci((int) $menuId, $catatan, $toppingBersih);
        $isi = $this->isi();

        if (isset($isi[$kunci])) {
            $qtyBaru = (int) $isi[$kunci]['qty'] + $qty;

            if ($qtyBaru > (int) $menu['stok']) {
                throw new RuntimeException('Total jumlah di keranjang melebihi stok yang tersedia.');
            }

            $toppingGabung = $isi[$kunci]['topping'];
            $toppingModel = new Topping_model;

            foreach ($toppingBersih as $toppingId => $toppingQty) {
                $totalTopping = (int) ($toppingGabung[$toppingId] ?? 0) + $toppingQty;
                $dataTopping = $toppingModel->getById($toppingId);

                if ($totalTopping > (int) $dataTopping['stok']) {
                    throw new RuntimeException('Total topping melebihi stok yang tersedia.');
                }

                $toppingGabung[$toppingId] = $totalTopping;
            }

            $isi[$kunci]['qty'] = $qtyBaru;
            $isi[$kunci]['topping'] = $toppingGabung;
        } else {
            $isi[$kunci] = [
                'menu_id' => (int) $menuId,
                'qty'     => $qty,
                'catatan' => $catatan,
                'topping' => $toppingBersih,
            ];
        }

        $this->simpan($isi);
    }

    /**
     * Mengganti topping/catatan/jumlah satu baris keranjang. Bila konfigurasi
     * baru sama dengan baris lain, keduanya digabung dan stok tetap dicek.
     */
    public function ubahKonfigurasi($kunciLama, $qty, $catatan, array $topping)
    {
        $isi = $this->isi();

        if (!isset($isi[$kunciLama])) {
            throw new RuntimeException('Item keranjang tidak ditemukan.');
        }

        $menuId = (int) $isi[$kunciLama]['menu_id'];
        list($menu, $qty, $catatan, $toppingBersih) = $this->siapkanItem($menuId, $qty, $catatan, $topping);

        $kunciBaru = $this->kunci($menuId, $catatan, $toppingBersih);

        if ($kunciBaru === $kunciLama) {
            $isi[$kunciLama]['qty'] = $qty;
            $this->simpan($isi);
            return;
        }

        $qtyGabung = $qty;

        if (isset($isi[$kunciBaru])) {
            $qtyGabung += (int) $isi[$kunciBaru]['qty'];

            if ($qtyGabung > (int) $menu['stok']) {
                throw new RuntimeException('Total jumlah di keranjang melebihi stok yang tersedia.');
            }

            $toppingModel = new Topping_model;

            foreach ($toppingBersih as $toppingId => $toppingQty) {
                $totalTopping = (int) ($isi[$kunciBaru]['topping'][$toppingId] ?? 0) + $toppingQty;
                $dataTopping = $toppingModel->getById($toppingId);

                if ($totalTopping > (int) $dataTopping['stok']) {
                    throw new RuntimeException('Total topping melebihi stok yang tersedia.');
                }

                $toppingBersih[$toppingId] = $totalTopping;
            }
        }

        unset($isi[$kunciLama]);
        $isi[$kunciBaru] = [
            'menu_id' => $menuId,
            'qty'     => $qtyGabung,
            'catatan' => $catatan,
            'topping' => $toppingBersih,
        ];

        $this->simpan($isi);
    }

    /**
     * Satu baris keranjang yang sudah dihitung lengkap (menu, topping, subtotal).
     */
    public function baris($kunci)
    {
        foreach ($this->rangkum()['baris'] as $line) {
            if ($line['kunci'] === (string) $kunci) {
                return $line;
            }
        }

        return null;
    }

    public function hapus($kunci)
    {
        $isi = $this->isi();
        unset($isi[$kunci]);
        $this->simpan($isi);
    }

    public function rangkum()
    {
        $isi = $this->isi();
        $menuModel = new Menu_model;
        $toppingModel = new Topping_model;

        $baris = [];
        $subtotal = 0;
        $jumlahItem = 0;
        $dihapus = 0;

        foreach ($isi as $kunci => $line) {
            $menu = $menuModel->getById((int) ($line['menu_id'] ?? 0));

            if (!$menu || (int) $menu['aktif'] !== 1) {
                unset($isi[$kunci]);
                $dihapus++;
                continue;
            }

            $qty = (int) ($line['qty'] ?? 0);

            if ($qty < 1) {
                unset($isi[$kunci]);
                continue;
            }

            $toppingBaris = [];
            $hargaTopping = 0;

            foreach (($line['topping'] ?? []) as $toppingId => $toppingQty) {
                $dataTopping = $toppingModel->getById((int) $toppingId);

                if (!$dataTopping || (int) $dataTopping['aktif'] !== 1) {
                    unset($isi[$kunci]['topping'][$toppingId]);
                    continue;
                }

                $toppingQty = (int) $toppingQty;

                if ($toppingQty < 1) {
                    continue;
                }

                $subtotalTopping = (int) $dataTopping['harga'] * $toppingQty;
                $hargaTopping += $subtotalTopping;

                $toppingBaris[] = [
                    'id'       => (int) $dataTopping['id'],
                    'nama'     => $dataTopping['nama'],
                    'harga'    => (int) $dataTopping['harga'],
                    'qty'      => $toppingQty,
                    'subtotal' => $subtotalTopping,
                ];
            }

            $subtotalBaris = ((int) $menu['harga'] * $qty) + $hargaTopping;

            $baris[] = [
                'kunci'   => $kunci,
                'menu'    => $menu,
                'qty'     => $qty,
                'catatan' => (string) ($line['catatan'] ?? ''),
                'topping' => $toppingBaris,
                'subtotal' => $subtotalBaris,
            ];

            $subtotal += $subtotalBaris;
            $jumlahItem += $qty;
        }

        $this->simpan($isi);

        return [
            'baris'      => $baris,
            'subtotal'   => $subtotal,
            'jumlah_item' => $jumlahItem,
            'dihapus'    => $dihapus,
        ];
    }

    public function barisUntukCheckout()
    {
        $baris = [];

        foreach ($this->rangkum()['baris'] as $line) {
            $topping = [];

            foreach ($line['topping'] as $t) {
                $topping[(int) $t['id']] = (int) $t['qty'];
            }

            $baris[] = [
                'menu_id' => (int) $line['menu']['id'],
                'qty'     => (int) $line['qty'],
                'catatan' => $line['catatan'],
                'topping' => $topping,
            ];
        }

        return $baris;
    }
}
