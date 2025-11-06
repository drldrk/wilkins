<?php
/**
 * Admin Account Reset Script
 * Use this to reset or create the admin account
 * DELETE THIS FILE AFTER USE FOR SECURITY!
 */

// Security key - change this or use URL parameter
$resetKey = $_GET['key'] ?? '';
if ($resetKey !== 'admin2024') {
    die("Access denied. Use: reset_admin.php?key=admin2024");
}

// Load configuration
require_once __DIR__ . '/config.php';

// Try new MySQLi system first, fallback to old PDO
if (file_exists(__DIR__ . '/includes/db_mysqli.php')) {
    require_once __DIR__ . '/includes/db_mysqli.php';
    $useMysqli = true;
} else {
    require_once __DIR__ . '/includes/db.php';
    $useMysqli = false;
}

$adminEmail = 'admin@bestdrive.com';
$adminPassword = 'admin123'; // Change this to your desired password
$adminName = 'Admin User';
$adminPhone = '555-0100';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Admin Account</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            padding: 40px; 
            background: #1a1a1a; 
            color: #fff; 
            max-width: 800px;
            margin: 0 auto;
        }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #17a2b8; }
        .warning { color: #ffc107; }
        pre { 
            background: #2a2a2a; 
            padding: 20px; 
            border-radius: 8px; 
            border: 1px solid #444;
            overflow-x: auto;
        }
        .credentials-box {
            background: #2a2a2a;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border: 2px solid #28a745;
        }
        .credentials-box h3 {
            margin-top: 0;
            color: #28a745;
        }
        .credentials-box strong {
            font-size: 1.2em;
            color: #fff;
        }
        button {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
        }
        button:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <h1>🔐 Admin Account Reset Tool</h1>
    <pre>
<?php

echo "=== ADMIN ACCOUNT RESET ===\n\n";

try {
    // Step 1: Check database connection
    echo "1. Checking database connection...\n";
    
    if ($useMysqli) {
        $test = Database::fetchOne("SELECT 1 as test");
        echo "<span class='success'>✓ Database connected (MySQLi)</span>\n\n";
    } else {
        $test = Database::fetchOne("SELECT 1 as test");
        echo "<span class='success'>✓ Database connected (PDO)</span>\n\n";
    }
    
    // Step 2: Check if admin account exists
    echo "2. Checking for admin account...\n";
    
    $admin = Database::fetchOne(
        "SELECT id, name, email, role, LENGTH(password_hash) as hash_length 
         FROM users 
         WHERE LOWER(email) = ?",
        [strtolower($adminEmail)]
    );
    
    if ($admin) {
        echo "<span class='info'>ℹ Admin account found:</span>\n";
        echo "  ID: {$admin['id']}\n";
        echo "  Name: {$admin['name']}\n";
        echo "  Email: {$admin['email']}\n";
        echo "  Role: {$admin['role']}\n";
        echo "  Password Hash Length: {$admin['hash_length']} characters\n\n";
        
        // Check if role is admin
        if ($admin['role'] !== 'admin') {
            echo "<span class='warning'>⚠ Warning: User exists but role is '{$admin['role']}'</span>\n";
            echo "Updating role to 'admin'...\n";
            Database::query(
                "UPDATE users SET role = 'admin' WHERE id = ?",
                [$admin['id']]
            );
            echo "<span class='success'>✓ Role updated to 'admin'</span>\n\n";
        }
        
        $adminId = $admin['id'];
    } else {
        echo "<span class='error'>✗ Admin account NOT FOUND!</span>\n";
        echo "Creating new admin account...\n\n";
        $adminId = null;
    }
    
    // Step 3: Generate new password hash
    echo "3. Generating password hash...\n";
    $passwordHash = password_hash($adminPassword, PASSWORD_DEFAULT);
    
    if (!$passwordHash) {
        echo "<span class='error'>✗ Failed to generate password hash!</span>\n";
        die("Cannot continue without password hash.\n");
    }
    
    echo "<span class='success'>✓ Password hash generated</span>\n";
    echo "  Hash (first 30 chars): " . substr($passwordHash, 0, 30) . "...\n\n";
    
    // Step 4: Update or create admin account
    echo "4. Updating admin account...\n";
    
    if ($adminId) {
        // Update existing admin
        $result = Database::query(
            "UPDATE users SET password_hash = ?, name = ?, phone = ?, role = 'admin' WHERE id = ?",
            [$passwordHash, $adminName, $adminPhone, $adminId]
        );
        
        if ($useMysqli) {
            $affected = $result->affected_rows;
            $result->close();
        } else {
            $affected = $result;
        }
        
        if ($affected > 0) {
            echo "<span class='success'>✓ Admin account updated successfully!</span>\n\n";
        } else {
            echo "<span class='warning'>⚠ No rows updated (may already be correct)</span>\n\n";
        }
    } else {
        // Create new admin
        $result = Database::query(
            "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'admin')",
            [$adminName, $adminEmail, $passwordHash, $adminPhone]
        );
        
        if ($useMysqli) {
            $adminId = Database::lastInsertId();
            $result->close();
        } else {
            $adminId = Database::lastInsertId();
        }
        
        if ($adminId) {
            echo "<span class='success'>✓ Admin account created successfully!</span>\n";
            echo "  New Admin ID: {$adminId}\n\n";
        } else {
            echo "<span class='error'>✗ Failed to create admin account!</span>\n";
            die();
        }
    }
    
    // Step 5: Verify the update
    echo "5. Verifying admin account...\n";
    $verified = Database::fetchOne(
        "SELECT id, email, role, password_hash FROM users WHERE id = ?",
        [$adminId]
    );
    
    if ($verified) {
        $verifyPassword = password_verify($adminPassword, $verified['password_hash']);
        
        echo "  Email: {$verified['email']}\n";
        echo "  Role: {$verified['role']}\n";
        echo "  Password Verification: " . ($verifyPassword ? "<span class='success'>PASS</span>" : "<span class='error'>FAIL</span>") . "\n\n";
        
        if ($verifyPassword && $verified['role'] === 'admin') {
            echo "<span class='success'>✓ Admin account verified and ready to use!</span>\n\n";
        } else {
            echo "<span class='error'>✗ Verification failed!</span>\n";
        }
    }
    
    // Step 6: Display credentials
    echo "\n";
    echo "=== ADMIN CREDENTIALS ===\n";
    
} catch (Exception $e) {
    echo "<span class='error'>✗ ERROR: " . htmlspecialchars($e->getMessage()) . "</span>\n";
    echo "\nStack trace:\n";
    echo htmlspecialchars($e->getTraceAsString());
}

?>
    </pre>
    
    <div class="credentials-box">
        <h3>📋 Admin Login Credentials</h3>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($adminEmail); ?></p>
        <p><strong>Password:</strong> <?php echo htmlspecialchars($adminPassword); ?></p>
        <p class="warning">⚠ Please change this password after first login!</p>
    </div>
    
    <div style="background: #2a2a2a; padding: 20px; border-radius: 8px; margin-top: 20px;">
        <h3>📝 Next Steps:</h3>
        <ol>
            <li>Login at: <a href="<?php echo url('auth.php?tab=login'); ?>" style="color: #17a2b8;">Login Page</a></li>
            <li>Use the credentials shown above</li>
            <li>After login, change your password in Account Settings</li>
            <li><strong style="color: #dc3545;">DELETE this file (reset_admin.php) for security!</strong></li>
        </ol>
    </div>
    
    <div style="margin-top: 30px; padding: 15px; background: #dc3545; border-radius: 8px;">
        <strong>🔒 SECURITY WARNING:</strong><br>
        This file contains sensitive operations. Delete it immediately after use!
    </div>
</body>
</html>

