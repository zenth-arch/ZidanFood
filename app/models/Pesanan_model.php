<?php

require_once __DIR__ . '/Pengaturan_model.php';

class Pesanan_model
{
    private $db;
    private $pengaturan;

    public function __construct()
    {
        $this->db = new Database;
        $this->pengaturan = new Pengaturan_model;
    }

    public function kodeAda($kode)
    {
        $row = $this->db->query('SELECT COUNT(*) AS total FROM pesanan WHERE kode = :kode')
            ->bind(':kode', $kode)
            ->single();

        return (int) ($row['total'] ?? 0) > 0;
    }

    public function kodeBaru()
    {
        $awalan = 'TM-' . date('Ymd') . '-';

        do {
            $kode = $awalan . strtoupper(bin2hex(random_bytes(2)));
        } while ($this->kodeAda($kode));

        return $kode;
    }

    /**
     * Membuat pesanan beserta item, topping, dan pengurangan stok dalam satu transaksi.
     *
     * $baris: [ ['menu_id' => int, 'qty' => int, 'catatan' => string, 'topping' => [id => qty]], ... ]
     */
    public function buat($userId, $alamat, $catatan, $metode, $penyedia, array $baris, $ongkir)
    {
        $pdo = $this->db->pdo();

        try {
            $pdo->beginTransaction();

            if (empty($baris)) {
                throw new RuntimeException('Keranjang masih kosong.');
            }

            $itemSiap = [];
            $subtotal = 0;

            foreach ($baris as $b) {
                $menuId = (int) ($b['menu_id'] ?? 0);
                $qty = (int) ($b['qty'] ?? 0);
                $catatanItem = trim((string) ($b['catatan'] ?? ''));

                if ($menuId <= 0 || $qty <= 0) {
                    throw new RuntimeException('Item keranjang tidak valid.');
                }

                $stmt = $pdo->prepare('SELECT * FROM menu WHERE id = :id AND aktif = 1 FOR UPDATE');
                $stmt->execute([':id' => $menuId]);
                $menu = $stmt->fetch();

                if (!$menu) {
                    throw new RuntimeException('Ada menu yang sudah tidak tersedia. Silakan muat ulang keranjang.');
                }

                if ($qty > (int) $menu['stok']) {
                    throw new RuntimeException('Stok "' . $menu['nama'] . '" tidak cukup. Tersisa ' . (int) $menu['stok'] . '.');
                }

                $subtotalItem = (int) $menu['harga'] * $qty;
                $toppingSiap = [];

                foreach (($b['topping'] ?? []) as $toppingId => $toppingQty) {
                    $toppingId = (int) $toppingId;
                    $toppingQty = (int) $toppingQty;

                    if ($toppingId <= 0 || $toppingQty <= 0) {
                        continue;
                    }

                    $stmt = $pdo->prepare('SELECT * FROM topping WHERE id = :id AND aktif = 1 FOR UPDATE');
                    $stmt->execute([':id' => $toppingId]);
                    $topping = $stmt->fetch();

                    if (!$topping) {
                        throw new RuntimeException('Ada topping yang sudah tidak tersedia.');
                    }

                    if ($toppingQty > (int) $topping['stok']) {
                        throw new RuntimeException('Stok topping "' . $topping['nama'] . '" tidak cukup.');
                    }

                    $subtotalTopping = (int) $topping['harga'] * $toppingQty;
                    $subtotalItem += $subtotalTopping;

                    $toppingSiap[] = [
                        'id'       => $toppingId,
                        'nama'     => $topping['nama'],
                        'harga'    => (int) $topping['harga'],
                        'qty'      => $toppingQty,
                        'subtotal' => $subtotalTopping,
                    ];
                }

                $itemSiap[] = [
                    'menu_id'  => $menuId,
                    'nama'     => $menu['nama'],
                    'harga'    => (int) $menu['harga'],
                    'qty'      => $qty,
                    'catatan'  => $catatanItem,
                    'subtotal' => $subtotalItem,
                    'topping'  => $toppingSiap,
                ];

                $subtotal += $subtotalItem;
            }

            $ongkir = max(0, (int) $ongkir);
            $total = $subtotal + $ongkir;
            $kode = $this->kodeBaru();

            $stmt = $pdo->prepare(
                'INSERT INTO pesanan (kode, user_id, alamat, catatan, subtotal, ongkir, total, metode_bayar, penyedia_bayar)
                 VALUES (:kode, :user, :alamat, :catatan, :subtotal, :ongkir, :total, :metode, :penyedia)'
            );
            $stmt->execute([
                ':kode'     => $kode,
                ':user'     => (int) $userId,
                ':alamat'   => $alamat,
                ':catatan'  => $catatan !== '' ? $catatan : null,
                ':subtotal' => $subtotal,
                ':ongkir'   => $ongkir,
                ':total'    => $total,
                ':metode'   => $metode,
                ':penyedia' => $penyedia !== '' ? $penyedia : null,
            ]);

            $pesananId = (int) $pdo->lastInsertId();

            $stmtItem = $pdo->prepare(
                'INSERT INTO pesanan_item (pesanan_id, menu_id, nama_menu, harga_menu, qty, catatan, subtotal)
                 VALUES (:pesanan, :menu, :nama, :harga, :qty, :catatan, :subtotal)'
            );
            $stmtTopping = $pdo->prepare(
                'INSERT INTO pesanan_item_topping (pesanan_item_id, topping_id, nama_topping, harga_topping, qty, subtotal)
                 VALUES (:item, :topping, :nama, :harga, :qty, :subtotal)'
            );
            $stmtStokMenu = $pdo->prepare('UPDATE menu SET stok = stok - :qty WHERE id = :id');
            $stmtStokTopping = $pdo->prepare('UPDATE topping SET stok = stok - :qty WHERE id = :id');

            foreach ($itemSiap as $item) {
                $stmtItem->execute([
                    ':pesanan'  => $pesananId,
                    ':menu'     => $item['menu_id'],
                    ':nama'     => $item['nama'],
                    ':harga'    => $item['harga'],
                    ':qty'      => $item['qty'],
                    ':catatan'  => $item['catatan'] !== '' ? $item['catatan'] : null,
                    ':subtotal' => $item['subtotal'],
                ]);

                $itemId = (int) $pdo->lastInsertId();
                $stmtStokMenu->execute([':qty' => $item['qty'], ':id' => $item['menu_id']]);

                foreach ($item['topping'] as $topping) {
                    $stmtTopping->execute([
                        ':item'     => $itemId,
                        ':topping'  => $topping['id'],
                        ':nama'     => $topping['nama'],
                        ':harga'    => $topping['harga'],
                        ':qty'      => $topping['qty'],
                        ':subtotal' => $topping['subtotal'],
                    ]);

                    $stmtStokTopping->execute([':qty' => $topping['qty'], ':id' => $topping['id']]);
                }
            }

            $pdo->commit();

            return ['id' => $pesananId, 'kode' => $kode, 'total' => $total];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e instanceof RuntimeException) {
                throw $e;
            }

            error_log('Gagal membuat pesanan: ' . $e->getMessage());
            throw new RuntimeException('Pesanan gagal disimpan. Silakan coba lagi.');
        }
    }

    public function getById($id)
    {
        return $this->db->query(
            'SELECT p.*, u.nama AS nama_pelanggan, u.username AS username_pelanggan,
                    u.no_hp AS no_hp_pelanggan, u.alamat AS alamat_pelanggan
             FROM pesanan p
             JOIN users u ON u.id = p.user_id
             WHERE p.id = :id'
        )
            ->bind(':id', (int) $id)
            ->single();
    }

    public function getByKode($kode)
    {
        return $this->db->query(
            'SELECT p.*, u.nama AS nama_pelanggan, u.username AS username_pelanggan,
                    u.no_hp AS no_hp_pelanggan, u.alamat AS alamat_pelanggan
             FROM pesanan p
             JOIN users u ON u.id = p.user_id
             WHERE p.kode = :kode'
        )
            ->bind(':kode', $kode)
            ->single();
    }

    public function getMilik($kode, $userId)
    {
        return $this->db->query(
            'SELECT p.*, u.nama AS nama_pelanggan, u.no_hp AS no_hp_pelanggan,
                    u.username AS username_pelanggan
             FROM pesanan p
             JOIN users u ON u.id = p.user_id
             WHERE p.kode = :kode AND p.user_id = :user'
        )
            ->bind(':kode', $kode)
            ->bind(':user', (int) $userId)
            ->single();
    }

    public function items($pesananId)
    {
        $items = $this->db->query('SELECT * FROM pesanan_item WHERE pesanan_id = :id ORDER BY id')
            ->bind(':id', (int) $pesananId)
            ->resultSet();

        if (empty($items)) {
            return [];
        }

        $ids = array_map(static function ($item) {
            return (int) $item['id'];
        }, $items);
        $placeholder = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $this->db->pdo()->prepare(
            "SELECT * FROM pesanan_item_topping WHERE pesanan_item_id IN ($placeholder) ORDER BY id"
        );
        $stmt->execute($ids);

        $peta = [];

        foreach ($stmt->fetchAll() as $topping) {
            $peta[(int) $topping['pesanan_item_id']][] = $topping;
        }

        foreach ($items as &$item) {
            $item['topping'] = $peta[(int) $item['id']] ?? [];
        }

        return $items;
    }

    public function hitungRiwayat($userId)
    {
        $row = $this->db->query('SELECT COUNT(*) AS total FROM pesanan WHERE user_id = :user')
            ->bind(':user', (int) $userId)
            ->single();

        return (int) ($row['total'] ?? 0);
    }

    public function riwayat($userId, $limit, $offset)
    {
        return $this->db->query(
            'SELECT * FROM pesanan WHERE user_id = :user
             ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset'
        )
            ->bind(':user', (int) $userId)
            ->bind(':limit', (int) $limit, PDO::PARAM_INT)
            ->bind(':offset', (int) $offset, PDO::PARAM_INT)
            ->resultSet();
    }

    /**
     * Ringkasan belanja satu pelanggan untuk halaman detail di panel owner.
     */
    public function statistikPelanggan($userId)
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS jumlah,
                    COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN total ELSE 0 END), 0) AS total_lunas,
                    COALESCE(SUM(CASE WHEN status IN ('menunggu_konfirmasi', 'dimasak', 'siap', 'diantar')
                        THEN 1 ELSE 0 END), 0) AS aktif,
                    MAX(created_at) AS terakhir
             FROM pesanan WHERE user_id = :user"
        )
            ->bind(':user', (int) $userId)
            ->single();

        return [
            'jumlah'      => (int) ($row['jumlah'] ?? 0),
            'total_lunas' => (int) ($row['total_lunas'] ?? 0),
            'aktif'       => (int) ($row['aktif'] ?? 0),
            'terakhir'    => $row['terakhir'] ?? null,
        ];
    }

    /**
     * Memajukan status otomatis berdasarkan waktu diterima owner.
     */
    public function segarkanStatus($pesanan)
    {
        if (!is_array($pesanan) || empty($pesanan['id'])) {
            return $pesanan;
        }

        $status = $pesanan['status'] ?? '';

        if ($status !== 'dimasak' && $status !== 'siap') {
            return $pesanan;
        }

        $acuan = $pesanan['diterima_pada'] ?: ($pesanan['status_diperbarui'] ?: ($pesanan['created_at'] ?? ''));

        if (empty($acuan)) {
            return $pesanan;
        }

        $mulai = strtotime($acuan);

        if ($mulai === false) {
            return $pesanan;
        }

        $menitSiap = max(0, (int) $this->pengaturan->get('durasi_siap_menit', 2));
        $menitAntar = max($menitSiap, (int) $this->pengaturan->get('durasi_diantar_menit', 4));
        $selisih = time() - $mulai;

        $target = $status;

        if ($selisih >= $menitAntar * 60) {
            $target = 'diantar';
        } elseif ($selisih >= $menitSiap * 60) {
            $target = 'siap';
        }

        if ($target === $status) {
            return $pesanan;
        }

        $this->db->query(
            'UPDATE pesanan SET status = :status, status_diperbarui = NOW() WHERE id = :id AND status = :lama'
        )
            ->bind(':status', $target)
            ->bind(':id', (int) $pesanan['id'])
            ->bind(':lama', $status)
            ->execute();

        if ($this->db->rowCount() > 0) {
            $pesanan['status'] = $target;
            $pesanan['status_diperbarui'] = date('Y-m-d H:i:s');
        }

        return $pesanan;
    }

    public function terima($id)
    {
        $pesanan = $this->getById($id);

        if (!$pesanan) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        if ($pesanan['status'] !== 'menunggu_konfirmasi') {
            throw new RuntimeException('Pesanan tidak bisa diterima pada status ini.');
        }

        if ($pesanan['metode_bayar'] !== 'cod' && $pesanan['status_bayar'] !== 'lunas') {
            throw new RuntimeException('Pembayaran pelanggan belum lunas. Verifikasi pembayaran terlebih dahulu.');
        }

        $this->db->query(
            "UPDATE pesanan SET status = 'dimasak', diterima_pada = NOW(), status_diperbarui = NOW()
             WHERE id = :id AND status = 'menunggu_konfirmasi'"
        )
            ->bind(':id', (int) $id)
            ->execute();

        if ($this->db->rowCount() < 1) {
            throw new RuntimeException('Pesanan sudah diproses oleh permintaan lain.');
        }

        return true;
    }

    public function tolak($id, $alasan)
    {
        $pesanan = $this->getById($id);

        if (!$pesanan) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        if ($pesanan['status'] !== 'menunggu_konfirmasi') {
            throw new RuntimeException('Pesanan tidak bisa ditolak pada status ini.');
        }

        $this->db->begin();

        try {
            $this->db->query(
                "UPDATE pesanan SET status = 'ditolak', alasan_tolak = :alasan, status_diperbarui = NOW()
                 WHERE id = :id AND status = 'menunggu_konfirmasi'"
            )
                ->bind(':alasan', $alasan)
                ->bind(':id', (int) $id)
                ->execute();

            if ($this->db->rowCount() < 1) {
                throw new RuntimeException('Pesanan sudah diproses oleh permintaan lain.');
            }

            $this->kembalikanStok($id);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();

            if ($e instanceof RuntimeException) {
                throw $e;
            }

            throw new RuntimeException('Pesanan gagal ditolak.');
        }

        return true;
    }

    public function batalkan($id, $userId)
    {
        $pesanan = $this->getById($id);

        if (!$pesanan || (int) $pesanan['user_id'] !== (int) $userId) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        if ($pesanan['status'] !== 'menunggu_konfirmasi') {
            throw new RuntimeException('Pesanan hanya bisa dibatalkan sebelum diterima owner.');
        }

        $this->db->begin();

        try {
            $this->db->query(
                "UPDATE pesanan SET status = 'dibatalkan', status_diperbarui = NOW()
                 WHERE id = :id AND status = 'menunggu_konfirmasi'"
            )
                ->bind(':id', (int) $id)
                ->execute();

            if ($this->db->rowCount() < 1) {
                throw new RuntimeException('Pesanan sudah diproses oleh permintaan lain.');
            }

            $this->kembalikanStok($id);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();

            if ($e instanceof RuntimeException) {
                throw $e;
            }

            throw new RuntimeException('Pesanan gagal dibatalkan.');
        }

        return true;
    }

    public function terimaPelanggan($id, $userId)
    {
        $pesanan = $this->getById($id);

        if (!$pesanan || (int) $pesanan['user_id'] !== (int) $userId) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        if ($pesanan['status'] !== 'diantar') {
            throw new RuntimeException('Pesanan belum berstatus diantar.');
        }

        if ($pesanan['metode_bayar'] === 'cod') {
            $this->db->query(
                "UPDATE pesanan SET status = 'diterima', diterima_pelanggan_pada = NOW(),
                        status_diperbarui = NOW(), status_bayar = 'lunas'
                 WHERE id = :id AND status = 'diantar'"
            )
                ->bind(':id', (int) $id)
                ->execute();
        } else {
            $this->db->query(
                "UPDATE pesanan SET status = 'diterima', diterima_pelanggan_pada = NOW(), status_diperbarui = NOW()
                 WHERE id = :id AND status = 'diantar'"
            )
                ->bind(':id', (int) $id)
                ->execute();
        }

        if ($this->db->rowCount() < 1) {
            throw new RuntimeException('Status pesanan sudah berubah.');
        }

        return true;
    }

    public function setBukti($id, $namaFile)
    {
        $this->db->query(
            "UPDATE pesanan SET bukti_bayar = :file, status_bayar = 'menunggu_verifikasi', alasan_tolak = NULL
             WHERE id = :id AND metode_bayar <> 'cod' AND status_bayar IN ('belum_bayar', 'ditolak')"
        )
            ->bind(':file', $namaFile)
            ->bind(':id', (int) $id)
            ->execute();

        if ($this->db->rowCount() < 1) {
            throw new RuntimeException('Bukti pembayaran tidak bisa diunggah pada status ini.');
        }

        return true;
    }

    public function verifikasiBayar($id)
    {
        $this->db->query(
            "UPDATE pesanan SET status_bayar = 'lunas'
             WHERE id = :id AND status_bayar = 'menunggu_verifikasi'"
        )
            ->bind(':id', (int) $id)
            ->execute();

        if ($this->db->rowCount() < 1) {
            throw new RuntimeException('Tidak ada bukti pembayaran yang menunggu verifikasi.');
        }

        return true;
    }

    public function tolakBayar($id, $alasan)
    {
        $this->db->query(
            "UPDATE pesanan SET status_bayar = 'ditolak', alasan_tolak = :alasan
             WHERE id = :id AND status_bayar = 'menunggu_verifikasi'"
        )
            ->bind(':alasan', $alasan)
            ->bind(':id', (int) $id)
            ->execute();

        if ($this->db->rowCount() < 1) {
            throw new RuntimeException('Tidak ada bukti pembayaran yang menunggu verifikasi.');
        }

        return true;
    }

    private function kembalikanStok($pesananId)
    {
        $items = $this->items($pesananId);

        foreach ($items as $item) {
            $this->db->query('UPDATE menu SET stok = stok + :qty WHERE id = :id')
                ->bind(':qty', (int) $item['qty'])
                ->bind(':id', (int) $item['menu_id'])
                ->execute();

            foreach ($item['topping'] as $topping) {
                if (empty($topping['topping_id'])) {
                    continue;
                }

                $this->db->query('UPDATE topping SET stok = stok + :qty WHERE id = :id')
                    ->bind(':qty', (int) $topping['qty'])
                    ->bind(':id', (int) $topping['topping_id'])
                    ->execute();
            }
        }
    }

    private function filterOwner(array $filter, array &$params)
    {
        $where = ['1 = 1'];

        $status = $filter['status'] ?? '';

        if (in_array($status, ['menunggu_konfirmasi', 'dimasak', 'siap', 'diantar', 'diterima', 'dibatalkan', 'ditolak'], true)) {
            $where[] = 'p.status = :status';
            $params[':status'] = $status;
        }

        $bayar = $filter['bayar'] ?? '';

        if (in_array($bayar, ['belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak'], true)) {
            $where[] = 'p.status_bayar = :bayar';
            $params[':bayar'] = $bayar;
        }

        $dari = $filter['dari'] ?? '';

        if ($dari !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
            $where[] = 'p.created_at >= :dari';
            $params[':dari'] = $dari . ' 00:00:00';
        }

        $sampai = $filter['sampai'] ?? '';

        if ($sampai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
            $where[] = 'p.created_at <= :sampai';
            $params[':sampai'] = $sampai . ' 23:59:59';
        }

        $cari = trim((string) ($filter['cari'] ?? ''));

        if ($cari !== '') {
            $where[] = '(p.kode LIKE :cari1 OR u.nama LIKE :cari2)';
            $params[':cari1'] = '%' . $cari . '%';
            $params[':cari2'] = '%' . $cari . '%';
        }

        return implode(' AND ', $where);
    }

    public function hitungOwner(array $filter)
    {
        $params = [];
        $where = $this->filterOwner($filter, $params);

        $this->db->query(
            "SELECT COUNT(*) AS total FROM pesanan p JOIN users u ON u.id = p.user_id WHERE $where"
        );

        foreach ($params as $kunci => $nilai) {
            $this->db->bind($kunci, $nilai);
        }

        $row = $this->db->single();
        return (int) ($row['total'] ?? 0);
    }

    public function daftarOwner(array $filter, $limit, $offset)
    {
        $params = [];
        $where = $this->filterOwner($filter, $params);

        $this->db->query(
            "SELECT p.*, u.nama AS nama_pelanggan
             FROM pesanan p
             JOIN users u ON u.id = p.user_id
             WHERE $where
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $kunci => $nilai) {
            $this->db->bind($kunci, $nilai);
        }

        $this->db->bind(':limit', (int) $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', (int) $offset, PDO::PARAM_INT);

        return $this->db->resultSet();
    }

    public function terbaru($limit = 5)
    {
        return $this->db->query(
            'SELECT p.*, u.nama AS nama_pelanggan
             FROM pesanan p JOIN users u ON u.id = p.user_id
             ORDER BY p.created_at DESC, p.id DESC LIMIT :limit'
        )
            ->bind(':limit', (int) $limit, PDO::PARAM_INT)
            ->resultSet();
    }

    public function statistikHariIni()
    {
        $mulai = date('Y-m-d 00:00:00');
        $selesai = date('Y-m-d 23:59:59');

        $total = $this->db->query(
            'SELECT COUNT(*) AS total FROM pesanan WHERE created_at BETWEEN :awal AND :akhir'
        )
            ->bind(':awal', $mulai)
            ->bind(':akhir', $selesai)
            ->single();

        $pendapatan = $this->db->query(
            "SELECT COALESCE(SUM(total), 0) AS total FROM pesanan
             WHERE status_bayar = 'lunas' AND status NOT IN ('dibatalkan', 'ditolak')
               AND created_at BETWEEN :awal AND :akhir"
        )
            ->bind(':awal', $mulai)
            ->bind(':akhir', $selesai)
            ->single();

        $menunggu = $this->db->query(
            "SELECT COUNT(*) AS total FROM pesanan WHERE status = 'menunggu_konfirmasi'"
        )->single();

        $verifikasi = $this->db->query(
            "SELECT COUNT(*) AS total FROM pesanan WHERE status_bayar = 'menunggu_verifikasi'"
        )->single();

        return [
            'pesanan_hari_ini'    => (int) ($total['total'] ?? 0),
            'pendapatan_hari_ini' => (int) ($pendapatan['total'] ?? 0),
            'menunggu_konfirmasi' => (int) ($menunggu['total'] ?? 0),
            'menunggu_verifikasi' => (int) ($verifikasi['total'] ?? 0),
        ];
    }

    public function hitungRentang($dari, $sampai)
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS total FROM pesanan WHERE created_at BETWEEN :awal AND :akhir'
        )
            ->bind(':awal', $dari . ' 00:00:00')
            ->bind(':akhir', $sampai . ' 23:59:59')
            ->single();

        return (int) ($row['total'] ?? 0);
    }

    public function rekapRentang($dari, $sampai)
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS jumlah,
                    COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN total ELSE 0 END), 0) AS pendapatan,
                    COALESCE(SUM(status = 'diterima'), 0) AS selesai,
                    COALESCE(SUM(status IN ('dibatalkan', 'ditolak')), 0) AS batal
             FROM pesanan
             WHERE created_at BETWEEN :awal AND :akhir"
        )
            ->bind(':awal', $dari . ' 00:00:00')
            ->bind(':akhir', $sampai . ' 23:59:59')
            ->single();

        return [
            'jumlah'     => (int) ($row['jumlah'] ?? 0),
            'pendapatan' => (int) ($row['pendapatan'] ?? 0),
            'selesai'    => (int) ($row['selesai'] ?? 0),
            'batal'      => (int) ($row['batal'] ?? 0),
        ];
    }

    public function rentang($dari, $sampai, $limit, $offset)
    {
        return $this->db->query(
            'SELECT p.*, u.nama AS nama_pelanggan
             FROM pesanan p JOIN users u ON u.id = p.user_id
             WHERE p.created_at BETWEEN :awal AND :akhir
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT :limit OFFSET :offset'
        )
            ->bind(':awal', $dari . ' 00:00:00')
            ->bind(':akhir', $sampai . ' 23:59:59')
            ->bind(':limit', (int) $limit, PDO::PARAM_INT)
            ->bind(':offset', (int) $offset, PDO::PARAM_INT)
            ->resultSet();
    }
}
