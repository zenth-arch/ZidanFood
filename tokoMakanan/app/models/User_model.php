<?php

class User_model
{
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    public function getById($id)
    {
        return $this->db->query('SELECT * FROM users WHERE id = :id')
            ->bind(':id', (int) $id)
            ->single();
    }

    public function getByUsername($username)
    {
        return $this->db->query('SELECT * FROM users WHERE username = :username')
            ->bind(':username', $username)
            ->single();
    }

    public function usernameAda($username, $kecualiId = 0)
    {
        $sql = 'SELECT COUNT(*) AS total FROM users WHERE username = :username';

        if ($kecualiId > 0) {
            $sql .= ' AND id <> :id';
        }

        $this->db->query($sql)->bind(':username', $username);

        if ($kecualiId > 0) {
            $this->db->bind(':id', (int) $kecualiId);
        }

        $row = $this->db->single();
        return (int) ($row['total'] ?? 0) > 0;
    }

    public function tambah($username, $password, $nama, $noHp, $alamat = null)
    {
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $this->db->query(
            'INSERT INTO users (username, password, nama, no_hp, alamat, role)
             VALUES (:username, :password, :nama, :no_hp, :alamat, :role)'
        )
            ->bind(':username', $username)
            ->bind(':password', $hash)
            ->bind(':nama', $nama)
            ->bind(':no_hp', $noHp)
            ->bind(':alamat', $alamat)
            ->bind(':role', 'pelanggan');

        $this->db->execute();
        return $this->db->lastInsertId();
    }

    public function ubahProfil($id, $nama, $noHp, $alamat)
    {
        $this->db->query(
            'UPDATE users SET nama = :nama, no_hp = :no_hp, alamat = :alamat WHERE id = :id'
        )
            ->bind(':nama', $nama)
            ->bind(':no_hp', $noHp)
            ->bind(':alamat', $alamat)
            ->bind(':id', (int) $id);

        return $this->db->execute();
    }

    public function ubahPassword($id, $passwordBaru)
    {
        $hash = password_hash($passwordBaru, PASSWORD_BCRYPT);

        return $this->db->query('UPDATE users SET password = :password WHERE id = :id')
            ->bind(':password', $hash)
            ->bind(':id', (int) $id)
            ->execute();
    }

    /* ------------------------------------------------------------------ */
    /* Daftar pelanggan untuk panel owner                                 */
    /* ------------------------------------------------------------------ */

    private function filterPelanggan($keyword, $status, array &$params)
    {
        $where = ["u.role = 'pelanggan'"];
        $keyword = trim((string) $keyword);

        if ($keyword !== '') {
            $where[] = '(u.nama LIKE :cari_nama OR u.username LIKE :cari_username OR u.no_hp LIKE :cari_hp)';
            $params[':cari_nama'] = '%' . $keyword . '%';
            $params[':cari_username'] = '%' . $keyword . '%';
            $params[':cari_hp'] = '%' . $keyword . '%';
        }

        if ($status === 'aktif') {
            $where[] = 'u.aktif = 1';
        } elseif ($status === 'nonaktif') {
            $where[] = 'u.aktif = 0';
        }

        return implode(' AND ', $where);
    }

    public function hitungPelanggan($keyword = '', $status = '')
    {
        $params = [];
        $where = $this->filterPelanggan($keyword, $status, $params);

        $this->db->query("SELECT COUNT(*) AS total FROM users u WHERE $where");

        foreach ($params as $kunci => $nilai) {
            $this->db->bind($kunci, $nilai);
        }

        $row = $this->db->single();
        return (int) ($row['total'] ?? 0);
    }

    public function daftarPelanggan($keyword, $status, $limit, $offset)
    {
        $params = [];
        $where = $this->filterPelanggan($keyword, $status, $params);

        $sql = "SELECT u.*,
                (SELECT COUNT(*) FROM pesanan p WHERE p.user_id = u.id) AS jumlah_pesanan,
                (SELECT COALESCE(SUM(p.total), 0) FROM pesanan p
                    WHERE p.user_id = u.id AND p.status_bayar = 'lunas') AS total_belanja,
                (SELECT MAX(p.created_at) FROM pesanan p WHERE p.user_id = u.id) AS pesanan_terakhir
                FROM users u
                WHERE $where
                ORDER BY u.created_at DESC, u.id DESC
                LIMIT :limit OFFSET :offset";

        $this->db->query($sql);

        foreach ($params as $kunci => $nilai) {
            $this->db->bind($kunci, $nilai);
        }

        $this->db->bind(':limit', (int) $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', (int) $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    public function getPelanggan($id)
    {
        return $this->db->query("SELECT * FROM users WHERE id = :id AND role = 'pelanggan'")
            ->bind(':id', (int) $id)
            ->single();
    }

    public function setAktif($id, $aktif)
    {
        return $this->db->query("UPDATE users SET aktif = :aktif WHERE id = :id AND role = 'pelanggan'")
            ->bind(':aktif', (int) $aktif)
            ->bind(':id', (int) $id)
            ->execute();
    }

    public function hapusPelanggan($id)
    {
        return $this->db->query("DELETE FROM users WHERE id = :id AND role = 'pelanggan'")
            ->bind(':id', (int) $id)
            ->execute();
    }

    /**
     * Menghitung riwayat yang mengikat akun. Akun yang punya riwayat tidak
     * boleh dihapus permanen karena laporan dan bukti pesanan harus tetap ada.
     */
    public function jumlahRiwayat($id)
    {
        $row = $this->db->query(
            'SELECT
                (SELECT COUNT(*) FROM pesanan WHERE user_id = :pesanan_user) AS pesanan,
                (SELECT COUNT(*) FROM rating WHERE user_id = :rating_user) AS rating'
        )
            ->bind(':pesanan_user', (int) $id)
            ->bind(':rating_user', (int) $id)
            ->single();

        return [
            'pesanan' => (int) ($row['pesanan'] ?? 0),
            'rating'  => (int) ($row['rating'] ?? 0),
        ];
    }
}
