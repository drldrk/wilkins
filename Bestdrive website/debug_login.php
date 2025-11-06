<?php
/**
 * Deep Login Debug Tool
 * This will show exactly what's happening during login
 * DELETE THIS FILE AFTER USE FOR SECURITY!
 */

require_once __DIR__ . '/includes/init.php';

$debugKey = $_GET['key'] ?? '';
if ($debugKey !== 'debug2024') {
    die("Access denied. Use: debug_login.php?key=debug2024");
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Login Debug Tool</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a1a; color: #fff; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { color: #17a2b8; }
        .warning { color: #ffc107; }
        pre { background: #2a2a2a; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .test-box { background: #333; padding: 15px; margin: 10px 0; border-radius: 5px; }
        input, button { padding: 10px; margin: 5px; }
        form { margin: 20px 0; }
    </style>
</head>
<body>
    <h1>🔍 Deep Login Debug Tool</h1>
    
    <?php
    $testEmail = 'admin@bestdrive.com';
    $testPassword = 'admin123';
    
    echo "<pre>";
    echo "=== DIAGNOSTIC REPORT ===\n\n";
    
    // Step 1: Check database connection
    echo "1. Database Connection:\n";
    try {
        $test = Database::fetchOne("SELECT 1 as test");
        echo "<span class='success'>✓ Database connected</span>\n\n";
    } catch (Exception $e) {
        echo "<span class='error'>✗ Database error: " . $e->getMessage() . "</span>\n";
        die();
    }
    
    // Step 2: Check admin account
    echo "2. Admin Account Check:\n";
    $admin = Database::fetchOne(
        "SELECT id, name, email, password_hash, role, 
                LENGTH(password_hash) as hash_length,
                CHAR_LENGTH(password_hash) as hash_chars
         FROM users 
         WHERE LOWER(email) = ?",
        [strtolower($testEmail)]
    );
    
    if (!$admin) {
        echo "<span class='error'>✗ Admin account NOT FOUND!</span>\n";
        echo "Email searched: " . strtolower($testEmail) . "\n\n";
        
        // Show all users
        $allUsers = Database::fetchAll("SELECT id, email, role FROM users");
        echo "All users in database:\n";
        foreach ($allUsers as $u) {
            echo "  - ID: {$u['id']}, Email: {$u['email']}, Role: {$u['role']}\n";
        }
        die();
    }
    
    echo "<span class='success'>✓ Admin account found</span>\n";
    echo "  ID: {$admin['id']}\n";
    echo "  Name: {$admin['name']}\n";
    echo "  Email: {$admin['email']}\n";
    echo "  Role: {$admin['role']}\n";
    echo "  Password Hash Length: {$admin['hash_length']} bytes\n";
    echo "  Password Hash Chars: {$admin['hash_chars']} characters\n";
    echo "  Password Hash (first 30 chars): " . substr($admin['password_hash'], 0, 30) . "...\n\n";
    
    // Step 3: Test password verification
    echo "3. Password Verification Test:\n";
    echo "  Testing password: '{$testPassword}'\n";
    echo "  Password length: " . strlen($testPassword) . " characters\n";
    echo "  Password bytes: " . strlen(utf8_encode($testPassword)) . " bytes\n\n";
    
    if (empty($admin['password_hash'])) {
        echo "<span class='error'>✗ Password hash is EMPTY!</span>\n";
        die();
    }
    
    // Test password_verify
    $verifyResult = password_verify($testPassword, $admin['password_hash']);
    echo "  password_verify() result: " . ($verifyResult ? "<span class='success'>TRUE (PASS)</span>" : "<span class='error'>FALSE (FAIL)</span>") . "\n\n";
    
    if (!$verifyResult) {
        echo "<span class='error'>✗ PASSWORD VERIFICATION FAILED!</span>\n\n";
        echo "  Possible causes:\n";
        echo "  1. Password hash in database is incorrect\n";
        echo "  2. Password hash was created with different algorithm\n";
        echo "  3. Password hash is corrupted\n";
        echo "  4. Password you're testing doesn't match\n\n";
        
        // Try to create a new hash and verify it
        echo "  Testing if password_hash() works:\n";
        $newHash = password_hash($testPassword, PASSWORD_DEFAULT);
        $testNewHash = password_verify($testPassword, $newHash);
        echo "  New hash created: " . substr($newHash, 0, 30) . "...\n";
        echo "  New hash verification: " . ($testNewHash ? "<span class='success'>PASS</span>" : "<span class='error'>FAIL</span>") . "\n\n";
        
        echo "  === RESETTING PASSWORD ===\n";
        Database::execute(
            "UPDATE users SET password_hash = ? WHERE id = ?",
            [$newHash, $admin['id']]
        );
        echo "  <span class='success'>✓ Password reset with new hash</span>\n\n";
        
        // Verify again
        $updated = Database::fetchOne(
            "SELECT password_hash FROM users WHERE id = ?",
            [$admin['id']]
        );
        $verifyAfterReset = password_verify($testPassword, $updated['password_hash']);
        echo "  Verification after reset: " . ($verifyAfterReset ? "<span class='success'>PASS</span>" : "<span class='error'>FAIL</span>") . "\n\n";
    } else {
        echo "<span class='success'>✓ Password verification PASSED!</span>\n\n";
    }
    
    // Step 4: Test Auth::login() function
    echo "4. Testing Auth::login() function:\n";
    require_once __DIR__ . '/includes/auth.php';
    
    // Clear any existing session
    session_start();
    session_destroy();
    
    // Test login
    $loginResult = Auth::login($testEmail, $testPassword);
    echo "  Auth::login() result: " . ($loginResult ? "<span class='success'>TRUE (PASS)</span>" : "<span class='error'>FALSE (FAIL)</span>") . "\n\n";
    
    if ($loginResult) {
        echo "  Session data after login:\n";
        Auth::startSession();
        echo "    user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
        echo "    user_name: " . ($_SESSION['user_name'] ?? 'NOT SET') . "\n";
        echo "    user_email: " . ($_SESSION['user_email'] ?? 'NOT SET') . "\n";
        echo "    user_role: " . ($_SESSION['user_role'] ?? 'NOT SET') . "\n\n";
        
        echo "  Auth::isLoggedIn(): " . (Auth::isLoggedIn() ? "<span class='success'>TRUE</span>" : "<span class='error'>FALSE</span>") . "\n";
        echo "  Auth::isAdmin(): " . (Auth::isAdmin() ? "<span class='success'>TRUE</span>" : "<span class='error'>FALSE</span>") . "\n\n";
    }
    
    // Step 5: Test CSRF
    echo "5. CSRF Token Test:\n";
    $csrfToken = CSRF::token();
    echo "  CSRF Token generated: " . substr($csrfToken, 0, 20) . "...\n";
    echo "  CSRF Token length: " . strlen($csrfToken) . "\n";
    $csrfVerify = CSRF::verify();
    echo "  CSRF::verify() (no token): " . ($csrfVerify ? "<span class='success'>TRUE</span>" : "<span class='error'>FALSE</span>") . "\n\n";
    
    // Step 6: Test email matching
    echo "6. Email Matching Test:\n";
    $emailVariations = [
        'admin@bestdrive.com',
        'Admin@bestdrive.com',
        'ADMIN@BESTDRIVE.COM',
        'admin@BestDrive.com',
        ' admin@bestdrive.com ',
        strtolower($testEmail),
        trim($testEmail)
    ];
    
    foreach ($emailVariations as $test) {
        $found = Database::fetchOne(
            "SELECT email FROM users WHERE LOWER(email) = ?",
            [strtolower(trim($test))]
        );
        echo "  '{$test}' → " . ($found ? "<span class='success'>FOUND ({$found['email']})</span>" : "<span class='error'>NOT FOUND</span>") . "\n";
    }
    echo "\n";
    
    // Step 7: Final credentials
    echo "=== FINAL CREDENTIALS ===\n";
    echo "<span class='success'>Email: <strong>{$admin['email']}</strong></span>\n";
    echo "<span class='success'>Password: <strong>{$testPassword}</strong></span>\n";
    echo "\n";
    
    echo "</pre>";
    ?>
    
    <div class="test-box">
        <h3>🧪 Test Login Form</h3>
        <form method="POST" action="<?php echo url('auth.php?tab=login'); ?>" target="_blank">
            <?php echo CSRF::field(); ?>
            <input type="hidden" name="form_type" value="login">
            <div>
                <label>Email:</label><br>
                <input type="email" name="email" value="<?php echo htmlspecialchars($admin['email'] ?? $testEmail); ?>" style="width: 300px;">
            </div>
            <div>
                <label>Password:</label><br>
                <input type="password" name="password" value="<?php echo htmlspecialchars($testPassword); ?>" style="width: 300px;">
            </div>
            <button type="submit" style="background: #28a745; color: white; border: none; padding: 10px 20px; cursor: pointer;">
                Test Login
            </button>
        </form>
    </div>
    
    <div class="test-box">
        <h3>📝 Next Steps:</h3>
        <ol>
            <li>Check the diagnostic report above</li>
            <li>If password verification failed, password was reset automatically</li>
            <li>Try the test login form above (opens in new tab)</li>
            <li>Check PHP error logs if login still fails</li>
            <li><strong>Delete this file after use!</strong></li>
        </ol>
    </div>
</body>
</html>

