<?php
// Load environment configuration (reads from .env file)
require_once __DIR__ . '/production.php';

// Database configuration - uses .env or falls back to defaults
class Database {
    // MySQL credentials - loaded from .env via production.php
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $charset;
    public $conn;

    public function __construct() {
        // Load from .env (via production.php) or use defaults for local development
        $this->host = defined('DB_HOST') ? DB_HOST : 'localhost';
        $this->db_name = defined('DB_NAME') ? DB_NAME : 'alugsert';
        $this->username = defined('DB_USER') ? DB_USER : 'root';
        $this->password = defined('DB_PASS') ? DB_PASS : '';
        $this->charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';
    }

    // Get database connection
    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch(PDOException $exception) {
            // Log error to PHP error log instead of displaying
            error_log("Database Connection Error: " . $exception->getMessage());
            error_log("Trying to connect to: " . $this->host . "/" . $this->db_name . " as " . $this->username);
            // Return null so calling code can handle the error properly
            return null;
        }

        return $this->conn;
    }
}
?>
