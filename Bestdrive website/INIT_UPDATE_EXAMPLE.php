<?php
/**
 * Example: Updated includes/init.php
 * Shows how to use the new MySQLi authentication system
 * 
 * DO NOT USE THIS FILE DIRECTLY - Update your includes/init.php instead
 */

// Load configuration
if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
} else {
    die('Configuration file not found. Please copy config.example.php to config.php and configure your database.');
}

// Option 1: Use NEW MySQLi database system
require_once __DIR__ . '/db_mysqli.php';
require_once __DIR__ . '/csrf.php';

// Option 2: Use NEW authentication system
require_once __DIR__ . '/auth_new.php';
Auth::startSession();

// Keep existing functions and cart
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/functions.php';

// Auto-load classes if using PHPMailer
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Load email service
require_once __DIR__ . '/email.php';

