<?php
/**
 * Combined Login/Register Page with Tabs (Fixed Version)
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Login / Register';

// Redirect if already logged in
if (Auth::isLoggedIn()) {
    redirect('/');
}

$activeTab = $_GET['tab'] ?? 'login';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type'])) {
    if ($_POST['form_type'] === 'login') {
        if (!CSRF::verify()) {
            setFlashMessage('error', 'Security token invalid. Please refresh the page.');
        } else {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($email) || empty($password)) {
                setFlashMessage('error', 'Please enter both email and password.');
            } elseif (Auth::login($email, $password)) {
                setFlashMessage('success', 'Welcome back!');
                redirect($_GET['redirect'] ?? '/');
            } else {
                setFlashMessage('error', 'Invalid email or password.');
            }
        }
        $activeTab = 'login';
    } elseif ($_POST['form_type'] === 'register') {
        if (!CSRF::verify()) {
            setFlashMessage('error', 'Security token invalid. Please refresh the page.');
        } else {
            $name = sanitize($_POST['name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $phone = sanitize($_POST['phone'] ?? '');

            $errors = [];
            if (empty($name)) $errors[] = 'Name is required.';
            if (empty($email) || !isValidEmail($email)) $errors[] = 'Valid email is required.';
            if (empty($password) || strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

            if (empty($errors)) {
                $result = Auth::register($name, $email, $password, $phone);
                if ($result['success']) {
                    setFlashMessage('success', $result['message']);
                    redirect('/login.php?tab=login');
                } else {
                    setFlashMessage('error', $result['message']);
                }
            } else {
                setFlashMessage('error', implode('<br>', $errors));
            }
        }
        $activeTab = 'register';
    }
}

include __DIR__ . '/templates/header.php';
?>

<style>
:root {
    --bestdrive-primary: #ff8c00;
    --bestdrive-primary-dark: #e07a00;
    --bestdrive-input-bg: #fff;
    --bestdrive-text-dark: #333;
}

.auth-container {
    min-height: calc(100vh - 200px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 3rem 0;
}

.auth-card {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    overflow: hidden;
    max-width: 500px;
    width: 100%;
}

.auth-tabs {
    display: flex;
    border-bottom: 2px solid #f0f0f0;
}

.auth-tab {
    flex: 1;
    padding: 1rem;
    text-align: center;
    cursor: pointer;
    background: white;
    border: none;
    font-weight: 600;
    color: #999;
    transition: all 0.3s ease;
    border-radius: 15px 15px 0 0;
}

.auth-tab.active {
    background: var(--bestdrive-primary);
    color: white;
}

.auth-tab-content {
    display: none;
    padding: 2rem;
}

.auth-tab-content.active {
    display: block;
}

.auth-form-group {
    margin-bottom: 1.5rem;
}

.auth-form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--bestdrive-text-dark);
    font-size: 0.95rem;
}

.auth-input-wrapper {
    position: relative;
}

.auth-input-wrapper i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
    font-size: 1.1rem;
}

.auth-input-wrapper input {
    width: 100%;
    padding: 0.875rem 1rem 0.875rem 3rem;
    border: 2px solid rgba(255, 140, 0, 0.2);
    border-radius: 8px;
    background: var(--bestdrive-input-bg);
    font-size: 1rem;
    color: #333;
}

.auth-input-wrapper input:focus {
    outline: none;
    border-color: var(--bestdrive-primary);
    box-shadow: 0 0 0 3px rgba(255, 140, 0, 0.1);
}

.auth-btn {
    width: 100%;
    padding: 1rem;
    background: var(--bestdrive-primary);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    font-size: 1.1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.auth-btn:hover {
    background: var(--bestdrive-primary-dark);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255, 140, 0, 0.4);
}

.forgot-password {
    text-align: right;
    margin-top: 0.5rem;
    margin-bottom: 1.5rem;
}

.forgot-password a {
    color: #999;
    text-decoration: none;
    font-size: 0.9rem;
}

.account-switch {
    text-align: center;
    margin-top: 1.5rem;
    color: #999;
    font-size: 0.9rem;
}

.account-switch a {
    color: var(--bestdrive-primary);
    text-decoration: none;
    font-weight: 600;
}

.social-login {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 2px solid #f0f0f0;
}

.social-btn {
    width: 100%;
    padding: 0.875rem;
    margin-bottom: 0.75rem;
    background: white;
    border: 2px solid rgba(255, 140, 0, 0.3);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 600;
    color: #666;
}

.social-btn:hover {
    border-color: var(--bestdrive-primary);
    background: rgba(255, 140, 0, 0.05);
}

.social-btn i {
    font-size: 1.3rem;
}
</style>

<div class="auth-container">
    <div class="auth-card">
        <!-- Tabs -->
        <div class="auth-tabs">
            <button class="auth-tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" onclick="switchTab(event, 'login')">Login</button>
            <button class="auth-tab <?php echo $activeTab === 'register' ? 'active' : ''; ?>" onclick="switchTab(event, 'register')">Sign-up</button>
        </div>

        <!-- Login Form -->
        <div class="auth-tab-content <?php echo $activeTab === 'login' ? 'active' : ''; ?>" id="login-tab">
            <form method="POST" action="">
                <?php echo CSRF::field(); ?>
                <input type="hidden" name="form_type" value="login">

                <div class="auth-form-group">
                    <label>Email</label>
                    <div class="auth-input-wrapper">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name="email" placeholder="Enter your email" required>
                    </div>
                </div>

                <div class="auth-form-group">
                    <label>Password</label>
                    <div class="auth-input-wrapper">
                        <i class="bi bi-lock"></i>
                        <input type="password" name="password" placeholder="Enter your password" required>
                    </div>
                </div>

                <div class="forgot-password">
                    <a href="#">Forgot Password?</a>
                </div>

                <button type="submit" class="auth-btn">Login</button>

                <div class="account-switch">
                    Don’t have an account? <a href="#" onclick="switchTab(event, 'register'); return false;">Sign-up</a>
                </div>
            </form>
        </div>

        <!-- Register Form -->
        <div class="auth-tab-content <?php echo $activeTab === 'register' ? 'active' : ''; ?>" id="register-tab">
            <form method="POST" action="">
                <?php echo CSRF::field(); ?>
                <input type="hidden" name="form_type" value="register">

                <div class="auth-form-group">
                    <label>Full Name</label>
                    <div class="auth-input-wrapper">
                        <i class="bi bi-person"></i>
                        <input type="text" name="name" placeholder="Enter your full name" required>
                    </div>
                </div>

                <div class="auth-form-group">
                    <label>Email</label>
                    <div class="auth-input-wrapper">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name="email" placeholder="Enter your email" required>
                    </div>
                </div>

                <div class="auth-form-group">
                    <label>Password</label>
                    <div class="auth-input-wrapper">
                        <i class="bi bi-lock"></i>
                        <input type="password" name="password" placeholder="Enter your password" required minlength="6">
                    </div>
                </div>

                <div class="auth-form-group">
                    <label>Phone Number</label>
                    <div class="auth-input-wrapper">
                        <i class="bi bi-telephone"></i>
                        <input type="tel" name="phone" placeholder="Enter your phone number">
                    </div>
                </div>

                <button type="submit" class="auth-btn">Sign-up</button>

                <div class="account-switch">
                    Already have an account? <a href="#" onclick="switchTab(event, 'login'); return false;">Login</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function switchTab(event, tab) {
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.auth-tab-content').forEach(c => c.classList.remove('active'));

    // Activate new tab
    event.currentTarget.classList.add('active');
    document.getElementById(tab + '-tab').classList.add('active');

    // Update URL without reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);
    window.history.pushState({}, '', url);
}
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
