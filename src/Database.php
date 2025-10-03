<?php
namespace Src;

use PDO;
use PDOException;

class Database {
    private $conn;
    private $dbPath;

    public function __construct() {
        $this->dbPath = __DIR__ . '/../data/bibliotech.sqlite';
        $this->connect();
        $this->initialize();
    }

    private function connect() {
        try {
            $this->conn = new PDO('sqlite:' . $this->dbPath);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }

    public function getConnection() {
        return $this->conn;
    }

    private function initialize() {
        $sqlFile = __DIR__ . '/../data/init.sql';
        if (file_exists($sqlFile)) {
            try {
                $sql = file_get_contents($sqlFile);
                $this->conn->exec($sql);
            } catch (PDOException $e) {
                die("Error al inicializar base de datos: " . $e->getMessage());
            }
        }
    }
}
?>