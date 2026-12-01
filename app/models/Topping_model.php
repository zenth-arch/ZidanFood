<?php

class Topping_model
{
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    public function aktif()
    {
        return $this->db->query('SELECT * FROM topping WHERE aktif = 1 ORDER BY nama')->resultSet();
    }

    public function semua()
    {
        return $this->db->query('SELECT * FROM topping ORDER BY nama')->resultSet();
    }

    public function getById($id)
    {
        return $this->db->query('SELECT * FROM topping WHERE id = :id')
            ->bind(':id', (int) $id)
            ->single();
    }

    public function tambah($data)
    {
        $this->db->query(
            'INSERT INTO topping (nama, harga, stok, aktif) VALUES (:nama, :harga, :stok, :aktif)'
        )
            ->bind(':nama', $data['nama'])
            ->bind(':harga', (int) $data['harga'])
            ->bind(':stok', (int) $data['stok'])
            ->bind(':aktif', (int) ($data['aktif'] ?? 1));

        $this->db->execute();
        return $this->db->lastInsertId();
    }

    public function ubah($id, $data)
    {
        return $this->db->query(
            'UPDATE topping SET nama = :nama, harga = :harga, stok = :stok, aktif = :aktif WHERE id = :id'
        )
            ->bind(':nama', $data['nama'])
            ->bind(':harga', (int) $data['harga'])
            ->bind(':stok', (int) $data['stok'])
            ->bind(':aktif', (int) ($data['aktif'] ?? 1))
            ->bind(':id', (int) $id)
            ->execute();
    }

    public function setAktif($id, $aktif)
    {
        return $this->db->query('UPDATE topping SET aktif = :aktif WHERE id = :id')
            ->bind(':aktif', $aktif ? 1 : 0)
            ->bind(':id', (int) $id)
            ->execute();
    }

    public function hapus($id)
    {
        return $this->db->query('DELETE FROM topping WHERE id = :id')
            ->bind(':id', (int) $id)
            ->execute();
    }

    public function ringkasan()
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS total, COALESCE(SUM(aktif = 1), 0) AS aktif FROM topping'
        )->single();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'aktif' => (int) ($row['aktif'] ?? 0),
        ];
    }
}
