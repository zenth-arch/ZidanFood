<?php

class Kategori_model
{
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    public function semua()
    {
        return $this->db->query(
            'SELECT k.id, k.nama, COUNT(m.id) AS jumlah_menu
             FROM kategori k
             LEFT JOIN menu m ON m.kategori_id = k.id
             GROUP BY k.id, k.nama
             ORDER BY k.nama'
        )->resultSet();
    }

    public function semuaSederhana()
    {
        return $this->db->query('SELECT id, nama FROM kategori ORDER BY nama')->resultSet();
    }

    public function getById($id)
    {
        return $this->db->query('SELECT * FROM kategori WHERE id = :id')
            ->bind(':id', (int) $id)
            ->single();
    }

    public function jumlahMenu($id)
    {
        $row = $this->db->query('SELECT COUNT(*) AS total FROM menu WHERE kategori_id = :id')
            ->bind(':id', (int) $id)
            ->single();

        return (int) ($row['total'] ?? 0);
    }

    public function tambah($nama)
    {
        $this->db->query('INSERT INTO kategori (nama) VALUES (:nama)')
            ->bind(':nama', $nama);

        $this->db->execute();
        return $this->db->lastInsertId();
    }

    public function ubah($id, $nama)
    {
        return $this->db->query('UPDATE kategori SET nama = :nama WHERE id = :id')
            ->bind(':nama', $nama)
            ->bind(':id', (int) $id)
            ->execute();
    }

    public function hapus($id)
    {
        return $this->db->query('DELETE FROM kategori WHERE id = :id')
            ->bind(':id', (int) $id)
            ->execute();
    }
}
