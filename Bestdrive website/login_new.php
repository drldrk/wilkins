<?php
/**
 * Modern Login and Registration Page
 * Combined login/register with Bootstrap 5 UI
 * 
 * @author BestDrive Development Team
 * @version 2.0
 */

require_once __DIR__ . '/includes/init.php';

// Load new auth system (MySQLi version)
require_once __DIR__ . '/includes/auth_new.php';
require_once __DIR__ . '/includes/csrf.php';

$pageTitle = 'Login / Register';

// If already logged in, redirect
if (Auth::isLoggedIn()) {
    $redirect = $_GET['next'] ?? $_GET['redirect'] ?? '/';
    redirect($redirect);
}

$activeTab = $_GET['tab'] ?? 'login';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';
    
    // Verify CSRF token
    if (!CSRF::verify()) {
        setFlashMessage('error', 'Security token invalid. Please refresh the page and try again.');
        $activeTab = $formType === 'register' ? 'register' : 'login';
    } else {
        if ($formType === 'login') {
            // Handle login
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($email) || empty($password)) {
                setFlashMessage('error', 'Please enter both email and password');
                $activeTab = 'login';
            } elseif (Auth::login($email, $password)) {
                $redirect = $_GET['next'] ?? $_GET['redirect'] ?? '/';
                setFlashMessage('success', 'Welcome back! You have been logged in successfully.');
                redirect($redirect);
            } else {
                setFlashMessage('error', 'Invalid email or password. Please check your credentials and try again.');
                $activeTab = 'login';
            }
            
        } elseif ($formType === 'register') {
            // Handle registration
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $phone = trim($_POST['phone'] ?? '');
            
            // Validation
            if (empty($name)) {
                setFlashMessage('error', 'Name is required');
            } elseif (empty($email)) {
                setFlashMessage('error', 'Email is required');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                setFlashMessage('error', 'Please enter a valid email address');
            } elseif (empty($password)) {
                setFlashMessage('error', 'Password is required');
            } elseif (strlen($password) < 6) {
                setFlashMessage('error', 'Password must be at least 6 characters');
            } elseif ($password !== $confirmPassword) {
                setFlashMessage('error', 'Passwords do not match');
            } else {
                // Attempt registration
                $result = Auth::register($name, $email, $password, $phone);
                
                if ($result['success']) {
                    setFlashMessage('success', $result['message']);
                    // Auto-login after registration
                    if (Auth::login($email, $password)) {
                        $redirect = $_GET['next'] ?? $_GET['redirect'] ?? '/';
                        redirect($redirect);
                    } else {
                        $activeTab = 'login';
                    }
                } else {
                    setFlashMessage('error', $result['message']);
                    $activeTab = 'register';
                }
            }
        }
    }
}

// Get flash message
$flashMessage = getFlashMessage();

include __DIR__ . '/templates/header.php';
?>

<style>
    .auth-container {
        min-height: calc(100vh - 200px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem 0;
    }
    
    .auth-card {
        max-width: 450px;
        width: 100%;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        border-radius: 12px;
        overflow: hidden;
    }
    
    .auth-header {
        background: linear-gradient(135deg, #FF8C00 0%, #E67E00 100%);
        color: white;
        padding: 2rem;
        text-align: center;
    }
    
    .auth-header h2 {
        margin: 0;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    
    .auth-tabs {
        display: flex;
        border-bottom: 2px solid #e9ecef;
    }
    
    .auth-tab {
        flex: 1;
        padding: 1rem;
        text-align: center;
        background: #f8f9fa;
        border: none;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s ease;
        color: #6c757d;
    }
    
    .auth-tab.active {
        background: white;
        color: #FF8C00;
        border-bottom: 3px solid #FF8C00;
    }
    
    .auth-tab:hover {
        background: #e9ecef;
    }
    
    .auth-tab-content {
        display: none;
        padding: 2rem;
    }
    
    .auth-tab-content.active {
        display: block;
    }
    
    .form-label {
        font-weight: 600;
        color: #333;
        margin-bottom: 0.5rem;
    }
    
    .form-control:focus {
        border-color: #FF8C00;
        box-shadow: 0 0 0 0.2rem rgba(255, 140, 0, 0.25);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #FF8C00 0%, #E67E00 100%);
        border: none;
        font-weight: 600;
        padding: 0.75rem 2rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .btn-primary:hover {
        background: linear-gradient(135deg, #E67E00 0%, #CC6F00 100%);
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(255, 140, 0, 0.3);
    }
    
    .social-login {
        margin-top: 1.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #e9ecef;
    }
    
    .social-btn {
        width: 100%;
        padding: 0.75rem;
        margin-bottom: 0.75rem;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .social-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    }
    
    .btn-google {
        background: white;
        color: #4285F4;
    }
    
    .btn-google:hover {
        background: #f8f9fa;
        color: #3367D6;
    }
    
    .btn-facebook {
        background: #1877F2;
        color: white;
        border-color: #1877F2;
    }
    
    .btn-facebook:hover {
        background: #166FE5;
        border-color: #166FE5;
    }
    
    .alert {
        border-radius: 8px;
        border: none;
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
    }
    
    .password-help {
        font-size: 0.875rem;
        color: #6c757d;
        margin-top: 0.25rem;
    }
</style>

<div class="auth-container">
    <div class="auth-card">
        <!-- Header -->
        <div class="auth-header">
            <h2><i class="bi bi-shield-lock"></i> BestDrive</h2>
            <p class="mb-0 mt-2">Auto Care Service</p>
        </div>
        
        <!-- Flash Messages -->
        <?php if ($flashMessage): ?>
            <div class="alert alert-<?php echo $flashMessage['type'] === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $flashMessage['type'] === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo h($flashMessage['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <div class="auth-tabs">
            <button class="auth-tab <?php echo $activeTab === 'login' ? 'active' : ''; ?>" 
                    onclick="switchTab('login')" 
                    id="tab-login">
                <i class="bi bi-box-arrow-in-right"></i> Login
            </button>
            <button class="auth-tab <?php echo $activeTab === 'register' ? 'active' : ''; ?>" 
                    onclick="switchTab('register')" 
                    id="tab-register">
                <i class="bi bi-person-plus"></i> Register
            </button>
        </div>
        
        <!-- Login Tab Content -->
        <div class="auth-tab-content <?php echo $activeTab === 'login' ? 'active' : ''; ?>" id="content-login">
            <form method="POST" action="<?php echo url('login_new.php'); ?>" id="loginForm">
                <?php echo CSRF::field(); ?>
                <input type="hidden" name="form_type" value="login">
                
                <div class="mb-3">
                    <label for="login_email" class="form-label">Email Address</label>
                    <input type="email" 
                           class="form-control form-control-lg" 
                           id="login_email" 
                           name="email" 
                           placeholder="Enter your email" 
                           required 
                           autocomplete="email"
                           value="<?php echo h($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="mb-3">
                    <label for="login_password" class="form-label">Password</label>
                    <input type="password" 
                           class="form-control form-control-lg" 
                           id="login_password" 
                           name="password" 
                           placeholder="Enter your password" 
                           required 
                           autocomplete="current-password">
                    <div class="text-end mt-2">
                        <a href="#" class="text-decoration-none small">Forgot password?</a>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </button>
            </form>
            
            <!-- Social Login -->
            <div class="social-login">
                <p class="text-center text-muted small mb-3">Or login with</p>
                <button type="button" class="btn social-btn btn-google" disabled>
                    <i class="bi bi-google"></i> Continue with Google
                </button>
                <button type="button" class="btn social-btn btn-facebook" disabled>
                    <i class="bi bi-facebook"></i> Continue with Facebook
                </button>
            </div>
        </div>
        
        <!-- Register Tab Content -->
        <div class="auth-tab-content <?php echo $activeTab === 'register' ? 'active' : ''; ?>" id="content-register">
            <form method="POST" action="<?php echo url('login_new.php'); ?>" id="registerForm">
                <?php echo CSRF::field(); ?>
                <input type="hidden" name="form_type" value="register">
                
                <div class="mb-3">
                    <label for="register_name" class="form-label">Full Name</label>
                    <input type="text" 
                           class="form-control form-control-lg" 
                           id="register_name" 
                           name="name" 
                           placeholder="Enter your full name" 
                           required 
                           autocomplete="name"
                           value="<?php echo h($_POST['name'] ?? ''); ?>">
                </div>
                
                <div class="mb-3">
                    <label for="register_email" class="form-label">Email Address</label>
                    <input type="email" 
                           class="form-control form-control-lg" 
                           id="register_email" 
                           name="email" 
                           placeholder="Enter your email" 
                           required 
                           autocomplete="email"
                           value="<?php echo h($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="mb-3">
                    <label for="register_phone" class="form-label">Phone Number <small class="text-muted">(Optional)</small></label>
                    <input type="tel" 
                           class="form-control form-control-lg" 
                           id="register_phone" 
                           name="phone" 
                           placeholder="Enter your phone number" 
                           autocomplete="tel"
                           value="<?php echo h($_POST['phone'] ?? ''); ?>">
                </div>
                
                <div class="mb-3">
                    <label for="register_password" class="form-label">Password</label>
                    <input type="password" 
                           class="form-control form-control-lg" 
                           id="register_password" 
                           name="password" 
                           placeholder="Create a password" 
                           required 
                           autocomplete="new-password"
                           minlength="6">
                    <div class="password-help">
                        <i class="bi bi-info-circle"></i> Password must be at least 6 characters
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="register_confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" 
                           class="form-control form-control-lg" 
                           id="register_confirm_password" 
                           name="confirm_password" 
                           placeholder="Confirm your password" 
                           required 
                           autocomplete="new-password"
                           minlength="6">
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="bi bi-person-plus"></i> Create Account
                </button>
            </form>
            
            <!-- Social Register -->
            <div class="social-login">
                <p class="text-center text-muted small mb-3">Or register with</p>
                <button type="button" class="btn social-btn btn-google" disabled>
                    <i class="bi bi-google"></i> Continue with Google
                </button>
                <button type="button" class="btn social-btn btn-facebook" disabled>
                    <i class="bi bi-facebook"></i> Continue with Facebook
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Tab switching functionality
function switchTab(tab) {
    // Remove active class from all tabs and contents
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.auth-tab-content').forEach(c => c.classList.remove('active'));
    
    // Add active class to selected tab and content
    document.getElementById('tab-' + tab).classList.add('active');
    document.getElementById('content-' + tab).classList.add('active');
    
    // Update URL without reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);
    window.history.pushState({}, '', url);
}

// Form validation
document.getElementById('registerForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('register_password').value;
    const confirmPassword = document.getElementById('register_confirm_password').value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match!');
        return false;
    }
    
    if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters!');
        return false;
    }
});

// Auto-dismiss alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>

