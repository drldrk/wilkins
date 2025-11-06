<?php
/**
 * Logout Page
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

Auth::logout();
setFlashMessage('success', 'You have been logged out successfully');
redirect('/');
