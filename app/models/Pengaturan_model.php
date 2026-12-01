<?php

class Pengaturan_model
{
    private $db;
    private static $cache = null;

    private static $default = [
        'nama_toko'             => 'Toko Makanan',
        'ongkir'                => '5000',
        'durasi_siap_menit'     => '2',
        'durasi_diantar_menit'  => '4',
        'qris_gambar'           => '',
        'ewallet_gopay'         => '',
        'ewallet_ovo'           => '',
        'ewallet_dana'          => '',
        'ewallet_shopeepay'     => '',
        'transfer_bank'         => '',
        'transfer_nomor'        => '',
        'transfer_atas_nama'    => '',
    ];

    public function __construct()
    {
        $this->db = new Database;
    }

    public function semua()
    {
        if (self::$cache === null) {
            $data = self::$default;
            $rows = $this->db->query('SELECT kunci, nilai FROM pengaturan')->resultSet();

            foreach ($rows as $row) {
                $data[$row['kunci']] = $row['nilai'];
            }

            self::$cache = $data;
        }

        return self::$cache;
    }

    public function get($kunci, $default = null)
    {
        $semua = $this->semua();
        return array_key_exists($kunci, $semua) ? $semua[$kunci] : $default;
    }

    public function simpan(array $data)
    {
        $pdo = $this->db->pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO pengaturan (kunci, nilai) VALUES (:kunci, :nilai)
             ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
        );

        foreach ($data as $kunci => $nilai) {
            $stmt->execute([
                ':kunci' => $kunci,
                ':nilai' => (string) $nilai,
            ]);
        }

        self::$cache = null;
        return true;
    }
}
