<?php
// require_once 'config/database.php';

// Use absolute path to config file
$config_file = dirname(__DIR__) . '/config/database.php';

if (!file_exists($config_file)) {
    // Create a simple error message
    die(json_encode([
        'success' => false,
        'message' => 'Config file not found at: ' . $config_file . 
                    '. Please create config/database.php file.'
    ]));
}

require_once $config_file;

class Database {
    private $conn;
    private static $instance = null;
    
    private function __construct() {
        $this->connect();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function connect() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($this->conn->connect_error) {
            die(json_encode([
                'success' => false,
                'message' => 'Database connection failed: ' . $this->conn->connect_error
            ]));
        }
        
        $this->conn->set_charset("utf8mb4");
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function prepare($sql) {
        return $this->conn->prepare($sql);
    }
    
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }
    
    public function getLastInsertId() {
        return $this->conn->insert_id;
    }
}
?>