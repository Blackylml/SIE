<?php
class Database {
    private $host = '127.0.0.1';
    private $db_name = 'inventario_mantenimiento';
    private $username = 'root';
    private $password = 'fami123.';
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            throw new Exception("Error de conexión: " . $e->getMessage());
        }

        return $this->conn;
    }
}

function getDBConnection() {
    $database = new Database();
    return $database->getConnection();
}
?>