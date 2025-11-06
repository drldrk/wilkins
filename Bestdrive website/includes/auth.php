<?php
/**
 * Authentication and Authorization Class
 * Handles user login, logout, and permission checks
 */

require_once __DIR__ . '/db.php';

class Auth {
    /**
     * Start session if not started
     */
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        self::startSession();
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Check if user is admin
     */
    public static function isAdmin() {
        self::startSession();
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }
    
    /**
     * Check if user is customer
     */
    public static function isCustomer() {
        self::startSession();
        return isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'customer' || $_SESSION['user_role'] === 'admin');
    }
    
    /**
     * Get current user ID
     */
    public static function getUserId() {
        self::startSession();
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user data
     */
    public static function getUser() {
        if (!self::isLoggedIn()) {
            return null;
        }
        
        $userId = self::getUserId();
        return Database::fetchOne(
            "SELECT id, name, email, phone, role FROM users WHERE id = ?",
            [$userId]
        );
    }
    
    /**
     * Login user
     */
    public static function login($email, $password) {
        // Trim and lowercase email for consistent matching
        $email = trim(strtolower($email));
        $password = trim($password);
        
        // Check if email or password is empty
        if (empty($email) || empty($password)) {
            error_log("Login attempt with empty email or password");
            return false;
        }
        
        // Find user by email (case-insensitive)
        $user = Database::fetchOne(
            "SELECT id, name, email, password_hash, role FROM users WHERE LOWER(email) = ?",
            [$email]
        );
        
        if (!$user) {
            error_log("Login attempt failed: User not found for email: " . $email);
            return false;
        }
        
        // Check if password hash exists
        if (empty($user['password_hash'])) {
            error_log("Login attempt failed: Password hash is empty for user: " . $user['email']);
            return false;
        }
        
        // Verify password
        // password_verify() handles UTF-8 strings correctly, no encoding needed
        if (!password_verify($password, $user['password_hash'])) {
            error_log("Login attempt failed: Password verification failed for user: " . $user['email']);
            error_log("Password hash in DB: " . substr($user['password_hash'], 0, 30) . "...");
            error_log("Password length: " . strlen($password));
            return false;
        }
        
        // Login successful
        self::startSession();
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        
        return true;
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        self::startSession();
        $_SESSION = [];
        
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        session_destroy();
    }
    
    /**
     * Register new user
     */
    public static function register($name, $email, $password, $phone = null) {
        // Check if email already exists
        $existing = Database::fetchOne(
            "SELECT id FROM users WHERE email = ?",
            [$email]
        );
        
        if ($existing) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            Database::execute(
                "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'customer')",
                [$name, $email, $passwordHash, $phone]
            );
            
            return ['success' => true, 'message' => 'Registration successful'];
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }
    
    /**
     * Require login (redirect if not logged in)
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            $baseUrl = defined('SITE_URL') ? SITE_URL : 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
            header('Location: ' . rtrim($baseUrl, '/') . '/login.php');
            exit;
        }
    }
    
    /**
     * Require admin (redirect if not admin)
     */
    public static function requireAdmin() {
        if (!self::isAdmin()) {
            $baseUrl = defined('SITE_URL') ? SITE_URL : 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
            header('Location: ' . rtrim($baseUrl, '/') . '/403.php');
            exit;
        }
    }
    
    /**
     * Require customer (redirect if not customer or admin)
     */
    public static function requireCustomer() {
        if (!self::isCustomer()) {
            $baseUrl = defined('SITE_URL') ? SITE_URL : 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
            header('Location: ' . rtrim($baseUrl, '/') . '/login.php');
            exit;
        }
    }
}
