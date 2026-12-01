<?php

class Database
{
    private static $pdo = null;

    private $dbh;
    private $stmt;

    public function __construct()
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

            $opsi = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $opsi);
            } catch (PDOException $e) {
                throw new RuntimeException('Koneksi database gagal.', 0, $e);
            }
        }

        $this->dbh = self::$pdo;
    }

    public function pdo()
    {
        return $this->dbh;
    }

    public function query($sql)
    {
        $this->stmt = $this->dbh->prepare($sql);
        return $this;
    }

    public function bind($param, $value, $tipe = null)
    {
        if ($tipe === null) {
            $tipe = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        }

        $this->stmt->bindValue($param, $value, $tipe);
        return $this;
    }

    public function execute()
    {
        return $this->stmt->execute();
    }

    public function resultSet()
    {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    public function single()
    {
        $this->execute();
        return $this->stmt->fetch();
    }

    public function rowCount()
    {
        return $this->stmt->rowCount();
    }

    public function lastInsertId()
    {
        return (int) $this->dbh->lastInsertId();
    }

    public function begin()
    {
        return $this->dbh->beginTransaction();
    }

    public function commit()
    {
        return $this->dbh->commit();
    }

    public function rollback()
    {
        if ($this->dbh->inTransaction()) {
            return $this->dbh->rollBack();
        }

        return false;
    }

    public function inTransaction()
    {
        return $this->dbh->inTransaction();
    }
}
