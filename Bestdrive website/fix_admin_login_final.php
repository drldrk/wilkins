<?php
/**
 * Comprehensive Admin Login Fix
 * This will diagnose and fix ALL login issues
 * DELETE THIS FILE AFTER USE FOR SECURITY!
 */

$fixKey = $_GET['key'] ?? '';
if ($fixKey !== 'fix2024') {
    die("Access denied. Use: fix_admin_login_final.php?key=fix2024");
}

// Load configuration
require_once __DIR__ . '/config.php';

// Try both database systems
$useMysqli = false;
if (file_exists(__DIR__ . '/includes/db_mysqli.php')) {
    require_once __DIR__ . '/includes/db_mysqli.php';
    $useMysqli = true;
} else {
    require_once __DIR__ . '/includes/db.php';
}

// Load CSRF
require_once __DIR__ . '/includes/csrf.php';

// Try both auth systems
$authFile = file_exists(__DIR__ . '/includes/auth_new.php') ? 'auth_new.php' : 'auth.php';
require_once __DIR__ . '/includes/' . $authFile;

$adminEmail = 'admin@bestdrive.com';
$adminPassword = 'admin123';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Admin Login - Complete Diagnostic</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a1a; color: #fff; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #17a2b8; }
        .warning { color: #ffc107; }
        pre { background: #2a2a2a; padding: 20px; border-radius: 8px; margin: 10px 0; border: 1px solid #444; }
        .test-box { background: #333; padding: 20px; margin: 20px 0; border-radius: 8px; border: 2px solid #28a745; }
        input, button { padding: 10px; margin: 5px; font-size: 14px; }
        button { background: #28a745; color: white; border: none; border-radius: 6px; cursor: pointer; }
        button:hover { background: #218838; }
    </style>
</head>
<body>
    <h1>🔧 Complete Admin Login Fix</h1>
    <pre>
<?php

echo "=== COMPREHENSIVE DIAGNOSTIC ===\n\n";

try {
    // Step 1: Database Connection
    echo "1. DATABASE CONNECTION:\n";
    $test = Database::fetchOne("SELECT 1 as test, NOW() as time");
    if ($test) {
        echo "<span class='success'>✓ Database connected</span>\n";
        echo "  System: " . ($useMysqli ? "MySQLi" : "PDO") . "\n";
        echo "  Current time: {$test['time']}\n\n";
    } else {
        echo "<span class='error'>✗ Database connection FAILED!</span>\n";
        die();
    }
    
    // Step 2: Find ALL admin accounts
    echo "2. SEARCHING FOR ADMIN ACCOUNTS:\n";
    $allAdmins = Database::fetchAll(
        "SELECT id, name, email, role, LENGTH(password_hash) as hash_len, 
                password_hash IS NULL as hash_null,
                password_hash = '' as hash_empty,
                created_at
         FROM users 
         WHERE role = 'admin' OR LOWER(email) LIKE '%admin%'"
    );
    
    echo "Found " . count($allAdmins) . " admin-related accounts:\n";
    foreach ($allAdmins as $admin) {
        echo "  - ID: {$admin['id']}, Email: '{$admin['email']}', Role: '{$admin['role']}'\n";
        echo "    Hash Length: {$admin['hash_len']}, Hash NULL: " . ($admin['hash_null'] ? 'YES' : 'NO') . "\n";
    }
    echo "\n";
    
    // Step 3: Find exact email match
    echo "3. SEARCHING FOR EXACT EMAIL: '{$adminEmail}'\n";
    $exactMatch = Database::fetchOne(
        "SELECT id, name, email, role, password_hash, LENGTH(password_hash) as hash_len 
         FROM users 
         WHERE email = ?",
        [$adminEmail]
    );
    
    if (!$exactMatch) {
        echo "<span class='error'>✗ No exact match for '{$adminEmail}'</span>\n";
        echo "Trying case-insensitive search...\n";
        $exactMatch = Database::fetchOne(
            "SELECT id, name, email, role, password_hash, LENGTH(password_hash) as hash_len 
             FROM users 
             WHERE LOWER(email) = ?",
            [strtolower($adminEmail)]
        );
    }
    
    if ($exactMatch) {
        echo "<span class='success'>✓ Found account:</span>\n";
        echo "  ID: {$exactMatch['id']}\n";
        echo "  Name: '{$exactMatch['name']}'\n";
        echo "  Email in DB: '{$exactMatch['email']}'\n";
        echo "  Role: '{$exactMatch['role']}'\n";
        echo "  Hash Length: {$exactMatch['hash_len']}\n";
        echo "  Hash (first 30): " . substr($exactMatch['password_hash'], 0, 30) . "...\n\n";
        
        $adminId = $exactMatch['id'];
        $dbEmail = $exactMatch['email'];
        $dbRole = $exactMatch['role'];
    } else {
        echo "<span class='error'>✗ Account NOT FOUND!</span>\n";
        echo "Creating new admin account...\n\n";
        $adminId = null;
        $dbEmail = $adminEmail;
        $dbRole = 'admin';
    }
    
    // Step 4: Test password verification
    echo "4. TESTING PASSWORD VERIFICATION:\n";
    echo "  Testing password: '{$adminPassword}'\n";
    echo "  Password length: " . strlen($adminPassword) . " chars\n";
    echo "  Password bytes: " . strlen($adminPassword) . " bytes\n\n";
    
    if ($adminId) {
        $currentHash = $exactMatch['password_hash'];
        if (empty($currentHash)) {
            echo "<span class='error'>✗ Password hash is EMPTY!</span>\n";
            $needsReset = true;
        } else {
            $verifyResult = password_verify($adminPassword, $currentHash);
            echo "  Current hash verification: " . ($verifyResult ? "<span class='success'>PASS</span>" : "<span class='error'>FAIL</span>") . "\n\n";
            $needsReset = !$verifyResult;
        }
    } else {
        $needsReset = true;
    }
    
    // Step 5: Reset password
    if ($needsReset) {
        echo "5. RESETTING PASSWORD:\n";
        $newHash = password_hash($adminPassword, PASSWORD_DEFAULT);
        
        if (!$newHash) {
            echo "<span class='error'>✗ Failed to generate password hash!</span>\n";
            die();
        }
        
        echo "  New hash generated: " . substr($newHash, 0, 30) . "...\n";
        
        if ($adminId) {
            // Update existing account
            echo "  Updating existing account (ID: {$adminId})...\n";
            Database::query(
                "UPDATE users SET password_hash = ?, role = 'admin', name = ?, phone = ? WHERE id = ?",
                [$newHash, 'Admin User', '555-0100', $adminId]
            );
            echo "<span class='success'>✓ Account updated</span>\n\n";
        } else {
            // Create new account
            echo "  Creating new admin account...\n";
            Database::query(
                "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'admin')",
                ['Admin User', $adminEmail, $newHash, '555-0100']
            );
            $adminId = Database::lastInsertId();
            echo "<span class='success'>✓ Account created (ID: {$adminId})</span>\n\n";
        }
        
        // Verify the reset
        $verifyAccount = Database::fetchOne(
            "SELECT password_hash FROM users WHERE id = ?",
            [$adminId]
        );
        
        if ($verifyAccount && password_verify($adminPassword, $verifyAccount['password_hash'])) {
            echo "<span class='success'>✓ Password reset verified!</span>\n\n";
        } else {
            echo "<span class='error'>✗ Password reset verification FAILED!</span>\n\n";
        }
    } else {
        echo "5. PASSWORD VERIFICATION:\n";
        echo "<span class='success'>✓ Current password is correct, no reset needed</span>\n\n";
    }
    
    // Step 6: Ensure role is admin
    echo "6. CHECKING ROLE:\n";
    $roleCheck = Database::fetchOne(
        "SELECT role FROM users WHERE id = ?",
        [$adminId]
    );
    
    if ($roleCheck['role'] !== 'admin') {
        echo "<span class='warning'>⚠ Role is '{$roleCheck['role']}', updating to 'admin'...</span>\n";
        Database::query(
            "UPDATE users SET role = 'admin' WHERE id = ?",
            [$adminId]
        );
        echo "<span class='success'>✓ Role updated to 'admin'</span>\n\n";
    } else {
        echo "<span class='success'>✓ Role is 'admin'</span>\n\n";
    }
    
    // Step 7: Test Auth::login() function
    echo "7. TESTING Auth::login() FUNCTION:\n";
    
    // Get final account data
    $finalAccount = Database::fetchOne(
        "SELECT id, name, email, password_hash, role FROM users WHERE id = ?",
        [$adminId]
    );
    
    echo "  Email in database: '{$finalAccount['email']}'\n";
    echo "  Testing login with: '{$adminEmail}'\n";
    echo "  Testing password: '{$adminPassword}'\n\n";
    
    // Clear any existing session
    if (session_status() !== PHP_SESSION_NONE) {
        session_destroy();
    }
    
    // Test login with exact email from database
    $testLogin = Auth::login($finalAccount['email'], $adminPassword);
    
    if ($testLogin) {
        echo "<span class='success'>✓ Auth::login() test PASSED!</span>\n";
        echo "  Session created successfully\n";
        
        // Check session
        Auth::startSession();
        echo "  Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
        echo "  Session user_email: " . ($_SESSION['user_email'] ?? 'NOT SET') . "\n";
        echo "  Session user_role: " . ($_SESSION['user_role'] ?? 'NOT SET') . "\n";
        echo "  Auth::isLoggedIn(): " . (Auth::isLoggedIn() ? 'TRUE' : 'FALSE') . "\n";
        echo "  Auth::isAdmin(): " . (Auth::isAdmin() ? 'TRUE' : 'FALSE') . "\n\n";
    } else {
        echo "<span class='error'>✗ Auth::login() test FAILED!</span>\n";
        echo "  This indicates a problem with the login function\n\n";
    }
    
    // Step 8: Test with different email variations
    echo "8. TESTING EMAIL VARIATIONS:\n";
    $emailVariations = [
        $adminEmail,
        strtolower($adminEmail),
        strtoupper($adminEmail),
        trim($adminEmail),
        $finalAccount['email'],
    ];
    
    foreach ($emailVariations as $testEmail) {
        $testResult = password_verify($adminPassword, $finalAccount['password_hash']);
        $found = Database::fetchOne(
            "SELECT email FROM users WHERE LOWER(email) = ?",
            [strtolower($testEmail)]
        );
        echo "  '{$testEmail}' → " . ($found ? "<span class='success'>FOUND ({$found['email']})</span>" : "<span class='error'>NOT FOUND</span>") . "\n";
    }
    echo "\n";
    
    // Final summary
    echo "=== FINAL CREDENTIALS ===\n";
    echo "<span class='success'>Use EXACTLY these credentials:</span>\n";
    echo "Email: <strong>{$finalAccount['email']}</strong>\n";
    echo "Password: <strong>{$adminPassword}</strong>\n";
    echo "\n";
    echo "<span class='warning'>⚠ IMPORTANT: Copy the email EXACTLY as shown above!</span>\n";
    echo "The email in your database might have different capitalization or spaces.\n";
    
} catch (Exception $e) {
    echo "<span class='error'>✗ CRITICAL ERROR: " . htmlspecialchars($e->getMessage()) . "</span>\n";
    echo "\nStack trace:\n";
    echo htmlspecialchars($e->getTraceAsString());
}

?>
    </pre>
    
    <div class="test-box">
        <h3>🧪 Test Login Form</h3>
        <p><strong>Use the EXACT email shown above in the diagnostic!</strong></p>
        <form method="POST" action="<?php echo url('auth.php?tab=login'); ?>" target="_blank">
            <?php echo CSRF::field(); ?>
            <input type="hidden" name="form_type" value="login">
            <div>
                <label>Email (use EXACT email from diagnostic above):</label><br>
                <input type="email" name="email" id="test_email" value="<?php echo htmlspecialchars($finalAccount['email'] ?? $adminEmail); ?>" style="width: 400px; padding: 8px;">
            </div>
            <div>
                <label>Password:</label><br>
                <input type="password" name="password" value="<?php echo htmlspecialchars($adminPassword); ?>" style="width: 400px; padding: 8px;">
            </div>
            <button type="submit">Test Login (Opens in New Tab)</button>
        </form>
        <p style="margin-top: 15px;">
            <strong>If login still fails:</strong><br>
            1. Check PHP error logs<br>
            2. Clear browser cookies<br>
            3. Try incognito/private browsing mode<br>
            4. Check if CSRF token is working
        </p>
    </div>
    
    <div style="background: #dc3545; padding: 15px; border-radius: 8px; margin-top: 20px;">
        <strong>🔒 DELETE THIS FILE AFTER USE!</strong>
    </div>
</body>
</html>

