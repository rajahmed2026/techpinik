<?php
// =============================================
// ADMIN DATABASE CONNECTION
// =============================================

if (defined('ADMIN_DATABASE_LOADED')) {
    return;
}
define('ADMIN_DATABASE_LOADED', true);

require_once __DIR__ . '/config.php';

class AdminDatabase {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->conn->connect_error) {
            die("Database connection failed: " . $this->conn->connect_error);
        }
        $this->conn->set_charset("utf8mb4");
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new AdminDatabase();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function query($sql) {
        return $this->conn->query($sql);
    }
    
    public function escape($str) {
        return $this->conn->real_escape_string($str);
    }
    
    public function lastInsertId() {
        return $this->conn->insert_id;
    }
    
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }
}

function getDB() {
    return AdminDatabase::getInstance()->getConnection();
}

function escape($str) {
    return AdminDatabase::getInstance()->escape($str);
}
?>