<?php
/**
 * Application Initialization
 * Include this file at the top of every page
 */

// Load configuration
if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
} else {
    die('Configuration file not found. Please copy config.example.php to config.php and configure your database.');
}

// Include core files first
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';

// Then authentication (requires db.php)
require_once __DIR__ . '/auth.php';
Auth::startSession();

// Then cart and functions
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/functions.php';

// Auto-load classes if using PHPMailer
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Load email service
require_once __DIR__ . '/email.php';
