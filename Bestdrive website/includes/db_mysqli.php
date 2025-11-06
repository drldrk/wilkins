<?php
/**
 * Database Connection Class using MySQLi
 * Secure, production-ready database handler
 * 
 * @author BestDrive Development Team
 * @version 1.0
 */

class Database {
    private static $instance = null;
    private $conn;
    
    /**
     * Private constructor - prevents direct instantiation
     */
    private function __construct() {
        // Create MySQLi connection
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Check connection
        if ($this->conn->connect_error) {
            error_log("Database connection failed: " . $this->conn->connect_error);
            
            $error = "Database connection failed. Please check your configuration.\n\n";
            $error .= "Details:\n";
            $error .= "- Host: " . DB_HOST . "\n";
            $error .= "- Database: " . DB_NAME . "\n";
            $error .= "- User: " . DB_USER . "\n";
            $error .= "- Error: " . $this->conn->connect_error . "\n\n";
            $error .= "Please check:\n";
            $error .= "1. MySQL/MariaDB is running\n";
            $error .= "2. Database exists in phpMyAdmin\n";
            $error .= "3. Username and password are correct\n";
            
            die("<pre>" . htmlspecialchars($error) . "</pre>");
        }
        
        // Set charset to UTF-8
        $this->conn->set_charset("utf8mb4");
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get database connection
     */
    public function getConnection() {
        return $this->conn;
    }
    
    /**
     * Execute prepared query and return statement
     */
    public static function query($sql, $params = []) {
        $db = self::getInstance();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            error_log("Database prepare error: " . $conn->error . " | SQL: " . $sql);
            throw new Exception("Database query preparation failed: " . $conn->error);
        }
        
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            error_log("Database execute error: " . $stmt->error . " | SQL: " . $sql);
            $stmt->close();
            throw new Exception("Database query execution failed: " . $stmt->error);
        }
        
        return $stmt;
    }
    
    /**
     * Fetch a single row
     */
    public static function fetchOne($sql, $params = []) {
        $stmt = self::query($sql, $params);
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }
    
    /**
     * Fetch all rows
     */
    public static function fetchAll($sql, $params = []) {
        $stmt = self::query($sql, $params);
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }
    
    /**
     * Execute INSERT/UPDATE/DELETE and return affected rows
     */
    public static function execute($sql, $params = []) {
        $stmt = self::query($sql, $params);
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }
    
    /**
     * Get last insert ID
     */
    public static function lastInsertId() {
        $db = self::getInstance();
        return $db->getConnection()->insert_id;
    }
    
    /**
     * Begin transaction
     */
    public static function beginTransaction() {
        $db = self::getInstance();
        return $db->getConnection()->begin_transaction();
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
        return $db->getConnection()->rollback();
    }
    
    /**
     * Escape string for safe SQL queries
     */
    public static function escape($string) {
        $db = self::getInstance();
        return $db->getConnection()->real_escape_string($string);
    }
    
    // Prevent cloning
    private function __clone() {}
    
    // Prevent unserialization
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
    
    /**
     * Close connection on destruction
     */
    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}

