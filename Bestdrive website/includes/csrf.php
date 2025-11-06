<?php
/**
 * CSRF Token Management
 * Generates and validates CSRF tokens for form security
 */

class CSRF {
    /**
     * Start session if needed
     */
    private static function ensureSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Generate CSRF token
     */
    public static function generateToken() {
        self::ensureSession();
        
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * Get current token
     */
    public static function getToken() {
        self::ensureSession();
        return $_SESSION[CSRF_TOKEN_NAME] ?? self::generateToken();
    }
    
    /**
     * Validate CSRF token
     */
    public static function validateToken($token) {
        self::ensureSession();
        
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            return false;
        }
        
        return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
    
    /**
     * Generate hidden input field HTML
     */
    public static function field() {
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . htmlspecialchars(self::getToken()) . '">';
    }
    
    /**
     * Verify token from POST request
     */
    public static function verify() {
        $token = $_POST[CSRF_TOKEN_NAME] ?? '';
        return self::validateToken($token);
    }
}
