<?php
/**
 * Database Configuration - config.php
 * Smart Hospital Bed & Referral Management System
 * 
 * Implements Singleton Pattern for Database Connection (DIP Principle)
 */

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hospital_beds');

/**
 * DatabaseConnection Class - Singleton Pattern
 * Ensures only one database connection instance exists
 */
class DatabaseConnection {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($this->connection->connect_error) {
            die("Connection failed: " . $this->connection->connect_error);
        }
        
        $this->connection->set_charset("utf8mb4");
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new DatabaseConnection();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Prevent cloning of instance
    private function __clone() {}
    
    // Prevent unserialization of instance
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

/**
 * Helper function to get database connection
 * Follows Dependency Inversion Principle (DIP)
 */
function getDBConnection() {
    return DatabaseConnection::getInstance()->getConnection();
}

// Start session for user authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>