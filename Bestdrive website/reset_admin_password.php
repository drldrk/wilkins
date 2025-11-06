<?php
/**
 * Admin Password Reset Script
 * Use this to reset the admin password if login is not working
 * DELETE THIS FILE AFTER USE FOR SECURITY!
 */

require_once __DIR__ . '/includes/init.php';

// Simple security check
$resetKey = $_GET['key'] ?? '';
if ($resetKey !== 'reset2024') {
    die("Access denied. Use: reset_admin_password.php?key=reset2024");
}

$adminEmail = 'admin@bestdrive.com';
$newPassword = 'admin123'; // Change this to your desired password

?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Admin Password</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #1a1a1a; color: #fff; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { color: #17a2b8; }
        pre { background: #2a2a2a; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Admin Password Reset</h1>
    <pre>
<?php

echo "Checking admin account...\n\n";

try {
    // Check if admin exists
    $admin = Database::fetchOne(
        "SELECT id, name, email, password_hash, role FROM users WHERE email = ?",
        [$adminEmail]
    );
    
    if (!$admin) {
        echo "<span class='error'>✗ Admin account not found!</span>\n";
        echo "Creating admin account...\n\n";
        
        // Create admin account
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        Database::execute(
            "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'admin')",
            ['Admin User', $adminEmail, $passwordHash, '555-0100']
        );
        
        echo "<span class='success'>✓ Admin account created!</span>\n";
        echo "Email: <strong>{$adminEmail}</strong>\n";
        echo "Password: <strong>{$newPassword}</strong>\n";
    } else {
        echo "<span class='info'>ℹ Admin account found:</span>\n";
        echo "ID: {$admin['id']}\n";
        echo "Name: {$admin['name']}\n";
        echo "Email: {$admin['email']}\n";
        echo "Role: {$admin['role']}\n";
        echo "Current Password Hash: " . substr($admin['password_hash'], 0, 20) . "...\n\n";
        
        // Test current password
        echo "Testing current password hash...\n";
        if (empty($admin['password_hash'])) {
            echo "<span class='error'>✗ Password hash is empty!</span>\n";
        } else {
            $testResult = password_verify($newPassword, $admin['password_hash']);
            echo "Password verification test: " . ($testResult ? "<span class='success'>✓ PASS</span>" : "<span class='error'>✗ FAIL</span>") . "\n\n";
        }
        
        // Reset password
        echo "Resetting password...\n";
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        Database::execute(
            "UPDATE users SET password_hash = ? WHERE email = ?",
            [$passwordHash, $adminEmail]
        );
        
        // Verify the update
        $updated = Database::fetchOne(
            "SELECT password_hash FROM users WHERE email = ?",
            [$adminEmail]
        );
        
        if ($updated && password_verify($newPassword, $updated['password_hash'])) {
            echo "<span class='success'>✓ Password reset successful!</span>\n\n";
            echo "<span class='info'>New Admin Credentials:</span>\n";
            echo "Email: <strong>{$adminEmail}</strong>\n";
            echo "Password: <strong>{$newPassword}</strong>\n\n";
            echo "<span class='success'>✓ You can now login with these credentials.</span>\n";
        } else {
            echo "<span class='error'>✗ Password reset failed!</span>\n";
        }
    }
    
    echo "\n";
    echo "<span class='error'>⚠ IMPORTANT: Delete this file (reset_admin_password.php) for security!</span>\n";
    
} catch (Exception $e) {
    echo "<span class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</span>\n";
    echo "\nStack trace:\n";
    echo htmlspecialchars($e->getTraceAsString());
}

?>
    </pre>
</body>
</html>

