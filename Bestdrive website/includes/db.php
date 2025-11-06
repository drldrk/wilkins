<?php
/**
 * Database Connection Class using PDO
 * Handles all database connections and prepared statements
 */

class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            
            // Display more helpful error message for debugging
            $error = "Database connection failed. Please check your configuration.\n\n";
            $error .= "Details:\n";
            $error .= "- Host: " . DB_HOST . "\n";
            $error .= "- Database: " . DB_NAME . "\n";
            $error .= "- User: " . DB_USER . "\n";
            $error .= "- Error: " . $e->getMessage() . "\n\n";
            $error .= "Please check:\n";
            $error .= "1. MySQL/MariaDB is running\n";
            $error .= "2. Database exists in phpMyAdmin\n";
            $error .= "3. Username and password are correct\n";
            
            die("<pre>" . htmlspecialchars($error) . "</pre>");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Prevent unserialization
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Execute a prepared query and return results
     */
    public static function query($sql, $params = []) {
        $db = self::getInstance();
        $conn = $db->getConnection();
        
        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Database query error: " . $e->getMessage() . " | SQL: " . $sql);
            throw $e;
        }
    }
    
    /**
     * Fetch a single row
     */
    public static function fetchOne($sql, $params = []) {
        $stmt = self::query($sql, $params);
        return $stmt->fetch();
    }
    
    /**
     * Fetch all rows
     */
    public static function fetchAll($sql, $params = []) {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Execute INSERT/UPDATE/DELETE and return affected rows
     */
    public static function execute($sql, $params = []) {
        $stmt = self::query($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * Get last insert ID
     */
    public static function lastInsertId() {
        $db = self::getInstance();
        return $db->getConnection()->lastInsertId();
    }
    
    /**
     * Begin transaction
     */
    public static function beginTransaction() {
        $db = self::getInstance();
        return $db->getConnection()->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public static function commit() {
        $db = self::getInstance();
        return $db->getConnection()->commit();
    }
    
    /**
     * Rollback transaction
     */
    public static function rollback() {
        $db = self::getInstance();
        return $db->getConnection()->rollBack();
    }
}
