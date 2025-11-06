<?php
/**
 * Create New Admin Account
 * Simple script to create a new admin account
 * DELETE THIS FILE AFTER USE FOR SECURITY!
 */

$createKey = $_GET['key'] ?? '';
if ($createKey !== 'create2024') {
    die("Access denied. Use: create_admin.php?key=create2024");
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

// Handle form submission
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    
    // Validation
    if (empty($name)) {
        $error = 'Name is required';
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email is required';
    } elseif (empty($password)) {
        $error = 'Password is required';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } else {
        // Check if email already exists
        $existing = Database::fetchOne(
            "SELECT id, email, role FROM users WHERE LOWER(email) = ?",
            [$email]
        );
        
        if ($existing) {
            $error = "Email '{$existing['email']}' already exists. Current role: '{$existing['role']}'";
        } else {
            // Create admin account
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            try {
                Database::query(
                    "INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'admin')",
                    [$name, $email, $passwordHash, $phone ?: null]
                );
                
                $newAdminId = Database::lastInsertId();
                
                if ($newAdminId) {
                    $message = "Admin account created successfully! ID: {$newAdminId}";
                } else {
                    $error = "Failed to create admin account";
                }
            } catch (Exception $e) {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Create Admin Account</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            padding: 40px; 
            background: #1a1a1a; 
            color: #fff; 
            max-width: 600px;
            margin: 0 auto;
        }
        .success { 
            color: #28a745; 
            background: #d4edda; 
            padding: 15px; 
            border-radius: 6px; 
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .error { 
            color: #dc3545; 
            background: #f8d7da; 
            padding: 15px; 
            border-radius: 6px; 
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #fff;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="tel"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #444;
            border-radius: 6px;
            background: #2a2a2a;
            color: #fff;
            font-size: 14px;
            box-sizing: border-box;
        }
        input:focus {
            outline: none;
            border-color: #FF8C00;
            box-shadow: 0 0 0 3px rgba(255, 140, 0, 0.1);
        }
        button {
            background: linear-gradient(135deg, #FF8C00 0%, #E67E00 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            width: 100%;
            margin-top: 10px;
        }
        button:hover {
            background: linear-gradient(135deg, #E67E00 0%, #CC6F00 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 140, 0, 0.3);
        }
        .info-box {
            background: #2a2a2a;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #FF8C00;
        }
        .warning-box {
            background: #dc3545;
            padding: 15px;
            border-radius: 8px;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <h1>👤 Create New Admin Account</h1>
    
    <div class="info-box">
        <strong>📝 Instructions:</strong>
        <ol>
            <li>Fill in all required fields below</li>
            <li>Password must be at least 6 characters</li>
            <li>Email must be unique (not already registered)</li>
            <li>Click "Create Admin Account" to create the account</li>
        </ol>
    </div>
    
    <?php if ($message): ?>
        <div class="success">
            <strong>✓ Success!</strong><br>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="error">
            <strong>✗ Error:</strong><br>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Full Name *</label>
            <input type="text" 
                   id="name" 
                   name="name" 
                   placeholder="Enter admin's full name" 
                   required
                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" 
                   id="email" 
                   name="email" 
                   placeholder="Enter admin's email address" 
                   required
                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" 
                   id="phone" 
                   name="phone" 
                   placeholder="Enter phone number (optional)"
                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" 
                   id="password" 
                   name="password" 
                   placeholder="Enter password (min 6 characters)" 
                   required
                   minlength="6">
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password *</label>
            <input type="password" 
                   id="confirm_password" 
                   name="confirm_password" 
                   placeholder="Confirm password" 
                   required
                   minlength="6">
        </div>
        
        <button type="submit">Create Admin Account</button>
    </form>
    
    <div class="warning-box">
        <strong>🔒 SECURITY WARNING:</strong><br>
        Delete this file (create_admin.php) immediately after creating admin accounts!
    </div>
    
    <div style="margin-top: 30px; padding: 15px; background: #2a2a2a; border-radius: 8px;">
        <h3>📋 Current Admin Accounts</h3>
        <?php
        try {
            $admins = Database::fetchAll(
                "SELECT id, name, email, phone, created_at 
                 FROM users 
                 WHERE role = 'admin' 
                 ORDER BY created_at DESC"
            );
            
            if (empty($admins)) {
                echo "<p>No admin accounts found.</p>";
            } else {
                echo "<ul>";
                foreach ($admins as $admin) {
                    echo "<li>";
                    echo "<strong>{$admin['name']}</strong> - {$admin['email']}";
                    if ($admin['phone']) {
                        echo " ({$admin['phone']})";
                    }
                    echo " - Created: " . date('M d, Y', strtotime($admin['created_at']));
                    echo "</li>";
                }
                echo "</ul>";
            }
        } catch (Exception $e) {
            echo "<p style='color: #dc3545;'>Error loading admin list: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        ?>
    </div>
</body>
</html>

