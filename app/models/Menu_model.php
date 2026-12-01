<?php

class Menu_model
{
    private $db;

    private $selectDasar = "SELECT m.*, k.nama AS kategori,
        (SELECT ROUND(AVG(r.bintang), 1) FROM rating r WHERE r.menu_id = m.id) AS rating_rata,
        (SELECT COUNT(*) FROM rating r WHERE r.menu_id = m.id) AS rating_jumlah
        FROM menu m
        JOIN kategori k ON k.id = m.kategori_id";

    public function __construct()
    {
        $this->db = new Database;
    }

    private function filterPublik($keyword, $kategoriId, array &$params)
    {
        $where = ['m.aktif = 1'];

        if ($keyword !== '') {
            $where[] = 'm.nama LIKE :cari';
            $params[':cari'] = '%' . $keyword . '%';
        }

        if ($kategoriId > 0) {
            $where[] = 'm.kategori_id = :kategori';
            $params[':kategori'] = $kategoriId;
        }

        return implode(' AND ', $where);
    }

    public function hitungPublik($keyword = '', $kategoriId = 0)
    {
        $params = [];
        $where = $this->filterPublik($keyword, $kategoriId, $params);

        $this->db->query("SELECT COUNT(*) AS total FROM menu m WHERE $where");

        foreach ($params as $kunci => $nilai) {
            $this->db->bind($kunci, $nilai);
        }

        $row = $this->db->single();
        return (int) ($row['total'] ?? 0);
    }

    public function publik($limit, $offset, $keyword = '', $kategoriId = 0)
    {
        $params = [];
        $where = $this->filterPublik($keyword, $kategoriId, $params);
        $sql = $this->selectDasar . " WHERE $where ORDER BY m.id DESC LIMIT :limit OFFSET :offset";

        $this->db->query($sql);

        foreach ($params as $kunci => $nilai) {
            $this->db->bind($kunci, $nilai);
        }

        $this->db->bind(':limit', (int) $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', (int) $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    public function getPublikById($id)
    {
        return $this->db->query($this->selectDasar . ' WHERE m.id = :id AND m.aktif = 1')
            ->bind(':id', (int) $id)
            ->single();
    }

    public function getById($id)
    {
        return $this->db->query($this->selectDasar . ' WHERE m.id = :id')
            ->bind(':id', (int) $id)
            ->single();
    }

    private function filterOwner($keyword, $kategoriId, $status, array &$params)
    {
        $where = ['1 = 1'];

        if ($keyword !== '') {
            $where[] = 'm.nama LIKE :cari';
            $params[':cari'] = '%' . $keyword . '%';
        }

        if ($kategoriId > 0) {
            $where[] = 'm.kategori_id = :kategori';
            $params[':kategori'] = $kategoriId;
        }

        if ($status === 'aktif') {
            $where[] = 'm.aktif = 1';
        } elseif ($status === 'nonaktif') {
            $where[] = 'm.aktif = 0';
        } elseif ($status === 'habis') {
            $where[] = 'm.stok = 0';
        }

        return implode(' AND ', $where);
    }

    public function hitungOwner($keyword = '', $kategoriId = 0, $status = '')
    {
        $params = [];
        $where = $this->filterOwner($keyword, $kategoriId, $status, $params);

        $this->db->query("SELECT COUNT(*) AS total FROM menu m WHERE $where");

        foreach ($params as $kunci => $nilai) {
            $this->db->bind($kunci, $nilai);
        }

        $row = $this->db->single();
        return (int) ($row['total'] ?? 0);
    }

    public function daftarOwner($limit, $offset, $keyword = '', $kategoriId = 0, $status = '')
    {
        $params = [];
        $where = $this->filterOwner($keyword, $kategoriId, $status, $params);
        $sql = $this->selectDasar . " WHERE $where ORDER BY m.id DESC LIMIT :limit OFFSET :offset";

        $this->db->query($sql);

        foreach ($params as $kunci => $nilai) {
            $this->db->bind($kunci, $nilai);
        }

        $this->db->bind(':limit', (int) $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', (int) $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    public function tambah($data)
    {
        $this->db->query(
            'INSERT INTO menu (kategori_id, nama, deskripsi, harga, stok, foto, aktif)
             VALUES (:kategori_id, :nama, :deskripsi, :harga, :stok, :foto, :aktif)'
        )
            ->bind(':kategori_id', (int) $data['kategori_id'])
            ->bind(':nama', $data['nama'])
            ->bind(':deskripsi', $data['deskripsi'] ?? null)
            ->bind(':harga', (int) $data['harga'])
            ->bind(':stok', (int) $data['stok'])
            ->bind(':foto', $data['foto'] ?? null)
            ->bind(':aktif', (int) ($data['aktif'] ?? 1));

        $this->db->execute();
        return $this->db->lastInsertId();
    }

    public function ubah($id, $data)
    {
        $this->db->query(
            'UPDATE menu SET kategori_id = :kategori_id, nama = :nama, deskripsi = :deskripsi,
             harga = :harga, stok = :stok, foto = :foto, aktif = :aktif WHERE id = :id'
        )
            ->bind(':kategori_id', (int) $data['kategori_id'])
            ->bind(':nama', $data['nama'])
            ->bind(':deskripsi', $data['deskripsi'] ?? null)
            ->bind(':harga', (int) $data['harga'])
            ->bind(':stok', (int) $data['stok'])
            ->bind(':foto', $data['foto'] ?? null)
            ->bind(':aktif', (int) ($data['aktif'] ?? 1))
            ->bind(':id', (int) $id);

        return $this->db->execute();
    }

    public function setAktif($id, $aktif)
    {
        return $this->db->query('UPDATE menu SET aktif = :aktif WHERE id = :id')
            ->bind(':aktif', $aktif ? 1 : 0)
            ->bind(':id', (int) $id)
            ->execute();
    }

    public function hapus($id)
    {
        return $this->db->query('DELETE FROM menu WHERE id = :id')
            ->bind(':id', (int) $id)
            ->execute();
    }

    public function ringkasan()
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(aktif = 1), 0) AS aktif,
                    COALESCE(SUM(stok = 0), 0) AS habis
             FROM menu'
        )->single();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'aktif' => (int) ($row['aktif'] ?? 0),
            'habis' => (int) ($row['habis'] ?? 0),
        ];
    }
}
