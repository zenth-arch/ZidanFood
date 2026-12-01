<?php

class Rating_model
{
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    public function tambah($pesananItemId, $userId, $menuId, $bintang, $komentar)
    {
        $this->db->query(
            'INSERT INTO rating (pesanan_item_id, user_id, menu_id, bintang, komentar)
             VALUES (:item, :user, :menu, :bintang, :komentar)'
        )
            ->bind(':item', (int) $pesananItemId)
            ->bind(':user', (int) $userId)
            ->bind(':menu', (int) $menuId)
            ->bind(':bintang', (int) $bintang)
            ->bind(':komentar', $komentar !== '' ? $komentar : null);

        $this->db->execute();
        return $this->db->lastInsertId();
    }

    public function sudahMenilai($pesananItemId)
    {
        $row = $this->db->query('SELECT COUNT(*) AS total FROM rating WHERE pesanan_item_id = :id')
            ->bind(':id', (int) $pesananItemId)
            ->single();

        return (int) ($row['total'] ?? 0) > 0;
    }

    public function petaItem(array $itemIds)
    {
        if (empty($itemIds)) {
            return [];
        }

        $ids = array_map('intval', $itemIds);
        $placeholder = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $this->db->pdo()->prepare(
            "SELECT * FROM rating WHERE pesanan_item_id IN ($placeholder)"
        );
        $stmt->execute($ids);

        $peta = [];

        foreach ($stmt->fetchAll() as $row) {
            $peta[(int) $row['pesanan_item_id']] = $row;
        }

        return $peta;
    }

    public function ulasanMenu($menuId, $limit, $offset)
    {
        return $this->db->query(
            'SELECT r.*, u.nama AS nama_pelanggan
             FROM rating r
             JOIN users u ON u.id = r.user_id
             WHERE r.menu_id = :menu
             ORDER BY r.created_at DESC
             LIMIT :limit OFFSET :offset'
        )
            ->bind(':menu', (int) $menuId)
            ->bind(':limit', (int) $limit, PDO::PARAM_INT)
            ->bind(':offset', (int) $offset, PDO::PARAM_INT)
            ->resultSet();
    }

    public function hitungUlasanMenu($menuId)
    {
        $row = $this->db->query('SELECT COUNT(*) AS total FROM rating WHERE menu_id = :menu')
            ->bind(':menu', (int) $menuId)
            ->single();

        return (int) ($row['total'] ?? 0);
    }

    public function semua($limit, $offset)
    {
        return $this->db->query(
            'SELECT r.*, u.nama AS nama_pelanggan, m.nama AS nama_menu
             FROM rating r
             JOIN users u ON u.id = r.user_id
             JOIN menu m ON m.id = r.menu_id
             ORDER BY r.created_at DESC
             LIMIT :limit OFFSET :offset'
        )
            ->bind(':limit', (int) $limit, PDO::PARAM_INT)
            ->bind(':offset', (int) $offset, PDO::PARAM_INT)
            ->resultSet();
    }

    public function hitungSemua()
    {
        $row = $this->db->query('SELECT COUNT(*) AS total FROM rating')->single();
        return (int) ($row['total'] ?? 0);
    }

    public function rekapMenu()
    {
        return $this->db->query(
            'SELECT m.id, m.nama, COUNT(r.id) AS jumlah, ROUND(AVG(r.bintang), 1) AS rata
             FROM menu m
             JOIN rating r ON r.menu_id = m.id
             GROUP BY m.id, m.nama
             ORDER BY rata DESC, jumlah DESC'
        )->resultSet();
    }

    public function terbaru($limit = 5)
    {
        return $this->db->query(
            'SELECT r.*, u.nama AS nama_pelanggan, m.nama AS nama_menu
             FROM rating r
             JOIN users u ON u.id = r.user_id
             JOIN menu m ON m.id = r.menu_id
             ORDER BY r.created_at DESC
             LIMIT :limit'
        )
            ->bind(':limit', (int) $limit, PDO::PARAM_INT)
            ->resultSet();
    }
}
