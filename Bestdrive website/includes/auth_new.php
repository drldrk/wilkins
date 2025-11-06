<?php
/**
 * Authentication and Authorization System
 * Complete rewrite using MySQLi and best practices
 * 
 * @author BestDrive Development Team
 * @version 2.0
 */

// Require database connection
require_once __DIR__ . '/db_mysqli.php';

class Auth {
    /**
     * Start secure session if not started
     */
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            // Configure secure session settings
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
            ini_set('session.cookie_samesite', 'Strict');
            
            session_start();
            
            // Regenerate session ID periodically to prevent fixation attacks
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } elseif (time() - $_SESSION['created'] > 1800) { // 30 minutes
                session_regenerate_id(true);
                $_SESSION['created'] = time();
            }
        }
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        self::startSession();
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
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
            "SELECT id, name, email, phone, role, created_at FROM users WHERE id = ?",
            [$userId]
        );
    }
    
    /**
     * Register new user
     * 
     * @param string $name User's full name
     * @param string $email User's email address
     * @param string $password User's password (will be hashed)
     * @param string|null $phone User's phone number (optional)
     * @return array Result array with 'success' and 'message' keys
     */
    public static function register($name, $email, $password, $phone = null) {
        // Validate input
        $name = trim($name);
        $email = trim(strtolower($email));
        $password = trim($password);
        $phone = $phone ? trim($phone) : null;
        
        // Validation
        if (empty($name) || strlen($name) < 2) {
            return ['success' => false, 'message' => 'Name must be at least 2 characters'];
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid email address'];
        }
        
        if (empty($password) || strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }
        
        // Check if email already exists
        $existing = Database::fetchOne(
            "SELECT id FROM users WHERE LOWER(email) = ?",
            [$email]
        );
        
        if ($existing) {
            return ['success' => false, 'message' => 'This email is already registered'];
        }
        
        // Hash password securely
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        if (!$passwordHash) {
            error_log("Password hashing failed for email: " . $email);
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
        
        // Insert new user
        try {
            $sql = "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'customer')";
            $stmt = Database::query($sql, [$name, $email, $passwordHash, $phone]);
            
            if ($stmt->affected_rows > 0) {
                $stmt->close();
                return ['success' => true, 'message' => 'Registration successful! You can now login.'];
            } else {
                $stmt->close();
                return ['success' => false, 'message' => 'Registration failed. Please try again.'];
            }
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }
    
    /**
     * Login user
     * 
     * @param string $email User's email address
     * @param string $password User's password
     * @return bool True on success, false on failure
     */
    public static function login($email, $password) {
        // Sanitize and validate input
        $email = trim(strtolower($email));
        $password = trim($password);
        
        // Basic validation
        if (empty($email) || empty($password)) {
            error_log("Login attempt with empty email or password");
            return false;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            error_log("Login attempt with invalid email: " . $email);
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
        if (!password_verify($password, $user['password_hash'])) {
            error_log("Login attempt failed: Password verification failed for user: " . $user['email']);
            return false;
        }
        
        // Check if password needs rehashing (for older algorithms)
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            Database::query(
                "UPDATE users SET password_hash = ? WHERE id = ?",
                [$newHash, $user['id']]
            );
        }
        
        // Login successful - create session
        self::startSession();
        session_regenerate_id(true); // Prevent session fixation
        
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        self::startSession();
        
        // Clear all session data
        $_SESSION = [];
        
        // Delete session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        // Destroy session
        session_destroy();
    }
    
    /**
     * Require login (redirect if not logged in)
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            $redirectUrl = url('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
            header("Location: " . $redirectUrl);
            exit;
        }
    }
    
    /**
     * Require admin (redirect if not admin)
     */
    public static function requireAdmin() {
        if (!self::isAdmin()) {
            header("Location: " . url('403.php'));
            exit;
        }
    }
    
    /**
     * Require customer (redirect if not customer or admin)
     */
    public static function requireCustomer() {
        if (!self::isCustomer()) {
            $redirectUrl = url('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
            header("Location: " . $redirectUrl);
            exit;
        }
    }
}

