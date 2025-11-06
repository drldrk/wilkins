<?php
/**
 * Comprehensive Admin Login Fix Script
 * This will diagnose and fix all admin login issues
 * DELETE THIS FILE AFTER USE FOR SECURITY!
 */

require_once __DIR__ . '/includes/init.php';

// Simple security check
$fixKey = $_GET['key'] ?? '';
if ($fixKey !== 'fix2024') {
    die("Access denied. Use: fix_admin_login.php?key=fix2024");
}

$adminEmail = 'admin@bestdrive.com';
$newPassword = 'admin123';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Admin Login</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #1a1a1a; color: #fff; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #17a2b8; }
        .warning { color: #ffc107; }
        pre { background: #2a2a2a; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .test-box { background: #333; padding: 15px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🔧 Admin Login Fix Tool</h1>
    <pre>
<?php

echo "=== DIAGNOSTIC REPORT ===\n\n";

try {
    // Step 1: Check database connection
    echo "1. Checking database connection...\n";
    $test = Database::fetchOne("SELECT 1 as test");
    if ($test) {
        echo "<span class='success'>✓ Database connection OK</span>\n\n";
    } else {
        echo "<span class='error'>✗ Database connection FAILED</span>\n";
        die();
    }
    
    // Step 2: Check if users table exists
    echo "2. Checking users table...\n";
    $tableExists = Database::fetchOne("SHOW TABLES LIKE 'users'");
    if ($tableExists) {
        echo "<span class='success'>✓ Users table exists</span>\n\n";
    } else {
        echo "<span class='error'>✗ Users table NOT FOUND!</span>\n";
        echo "Please import schema.sql first!\n";
        die();
    }
    
    // Step 3: Check all users in database
    echo "3. Checking all users in database...\n";
    $allUsers = Database::fetchAll("SELECT id, name, email, role, LENGTH(password_hash) as hash_length FROM users");
    echo "Total users found: " . count($allUsers) . "\n";
    foreach ($allUsers as $u) {
        echo "  - ID: {$u['id']}, Name: {$u['name']}, Email: {$u['email']}, Role: {$u['role']}, Hash Length: {$u['hash_length']}\n";
    }
    echo "\n";
    
    // Step 4: Check for admin account (case-insensitive)
    echo "4. Searching for admin account...\n";
    $admin = Database::fetchOne(
        "SELECT id, name, email, password_hash, role, 
                LENGTH(password_hash) as hash_length,
                password_hash IS NULL as hash_null,
                password_hash = '' as hash_empty
         FROM users 
         WHERE LOWER(email) = ? OR email = ?",
        [strtolower($adminEmail), $adminEmail]
    );
    
    if (!$admin) {
        echo "<span class='error'>✗ Admin account NOT FOUND!</span>\n";
        echo "Creating admin account...\n\n";
        
        // Create admin account
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        Database::execute(
            "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'admin')",
            ['Admin User', $adminEmail, $passwordHash, '555-0100']
        );
        
        $adminId = Database::lastInsertId();
        echo "<span class='success'>✓ Admin account created!</span>\n";
        echo "Admin ID: {$adminId}\n";
        echo "Email: {$adminEmail}\n";
        echo "Password: {$newPassword}\n\n";
        
        // Re-fetch the created admin
        $admin = Database::fetchOne(
            "SELECT id, name, email, password_hash, role FROM users WHERE id = ?",
            [$adminId]
        );
    } else {
        echo "<span class='info'>ℹ Admin account found:</span>\n";
        echo "  ID: {$admin['id']}\n";
        echo "  Name: {$admin['name']}\n";
        echo "  Email: {$admin['email']}\n";
        echo "  Role: {$admin['role']}\n";
        echo "  Password Hash Length: {$admin['hash_length']}\n";
        echo "  Hash is NULL: " . ($admin['hash_null'] ? 'YES' : 'NO') . "\n";
        echo "  Hash is Empty: " . ($admin['hash_empty'] ? 'YES' : 'NO') . "\n\n";
        
        // Check if password hash is valid
        if (empty($admin['password_hash']) || $admin['hash_length'] < 50) {
            echo "<span class='error'>✗ Password hash is INVALID or EMPTY!</span>\n";
            echo "Resetting password hash...\n";
        } else {
            // Test current password
            echo "Testing current password hash...\n";
            $testResult = password_verify($newPassword, $admin['password_hash']);
            echo "  Password '{$newPassword}' verification: " . ($testResult ? "<span class='success'>✓ PASS</span>" : "<span class='error'>✗ FAIL</span>") . "\n";
            
            if (!$testResult) {
                echo "<span class='warning'>⚠ Current password hash doesn't match '{$newPassword}'</span>\n";
                echo "Resetting password...\n";
            } else {
                echo "<span class='success'>✓ Password hash is valid!</span>\n";
                echo "But login still failing? Checking other issues...\n\n";
            }
        }
    }
    
    // Step 5: Reset password
    echo "\n5. Resetting admin password...\n";
    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    Database::execute(
        "UPDATE users SET password_hash = ? WHERE id = ?",
        [$passwordHash, $admin['id']]
    );
    echo "<span class='success'>✓ Password updated</span>\n";
    echo "New password hash: " . substr($passwordHash, 0, 30) . "...\n\n";
    
    // Step 6: Verify the update
    echo "6. Verifying password reset...\n";
    $updated = Database::fetchOne(
        "SELECT password_hash FROM users WHERE id = ?",
        [$admin['id']]
    );
    
    if ($updated && password_verify($newPassword, $updated['password_hash'])) {
        echo "<span class='success'>✓ Password verification SUCCESSFUL!</span>\n\n";
    } else {
        echo "<span class='error'>✗ Password verification FAILED!</span>\n";
        echo "This is a critical error. Please check PHP password_hash function.\n";
    }
    
    // Step 7: Test login function
    echo "\n7. Testing Auth::login() function...\n";
    require_once __DIR__ . '/includes/auth.php';
    
    // Test with exact email from database
    $testEmail = $admin['email'];
    $testResult = Auth::login($testEmail, $newPassword);
    
    if ($testResult) {
        echo "<span class='success'>✓ Login function test PASSED!</span>\n";
        echo "You should now be able to login.\n\n";
    } else {
        echo "<span class='error'>✗ Login function test FAILED!</span>\n";
        echo "Email tested: {$testEmail}\n";
        echo "Password tested: {$newPassword}\n";
        echo "\nPossible issues:\n";
        echo "  - Session might not be starting correctly\n";
        echo "  - Check PHP error logs\n";
        echo "  - Try clearing browser cookies\n\n";
    }
    
    // Step 8: Final credentials
    echo "\n=== FINAL CREDENTIALS ===\n";
    echo "<span class='success'>Email: <strong>{$admin['email']}</strong></span>\n";
    echo "<span class='success'>Password: <strong>{$newPassword}</strong></span>\n";
    echo "\n<span class='warning'>⚠ IMPORTANT: Delete this file (fix_admin_login.php) after use!</span>\n";
    
    // Step 9: Check for email variations
    echo "\n=== CHECKING FOR EMAIL VARIATIONS ===\n";
    $emailVariations = [
        'admin@bestdrive.com',
        'Admin@bestdrive.com',
        'ADMIN@BESTDRIVE.COM',
        'admin@BestDrive.com',
        ' admin@bestdrive.com ',
        'admin@bestdrive.com   '
    ];
    
    foreach ($emailVariations as $testEmail) {
        $found = Database::fetchOne(
            "SELECT email FROM users WHERE LOWER(TRIM(email)) = ?",
            [strtolower(trim($testEmail))]
        );
        if ($found) {
            echo "Found: '{$testEmail}' → matches '{$found['email']}'\n";
        }
    }
    
} catch (Exception $e) {
    echo "<span class='error'>✗ CRITICAL ERROR: " . htmlspecialchars($e->getMessage()) . "</span>\n";
    echo "\nStack trace:\n";
    echo htmlspecialchars($e->getTraceAsString());
}

?>
    </pre>
    
    <div class="test-box">
        <h3>📝 Next Steps:</h3>
        <ol>
            <li>Try logging in with the credentials shown above</li>
            <li>If login still fails, check PHP error logs</li>
            <li>Clear your browser cookies and try again</li>
            <li>Try logging in with the EXACT email shown in the diagnostic</li>
            <li><strong>Delete this file after successful login!</strong></li>
        </ol>
    </div>
</body>
</html>

