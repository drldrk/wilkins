<?php
/**
 * Login Page - Redirects to combined auth page
 */

require_once __DIR__ . '/includes/init.php';
redirect('auth.php?tab=login');

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        setFlashMessage('error', 'Please enter both email and password');
    } elseif (Auth::login($email, $password)) {
        $redirect = $_GET['redirect'] ?? '/';
        setFlashMessage('success', 'Welcome back!');
        redirect($redirect);
    } else {
        setFlashMessage('error', 'Invalid email or password');
    }
}

include __DIR__ . '/templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Login</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="/login.php">
                    <?php echo CSRF::field(); ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required autofocus>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
                
                <hr>
                
                <p class="text-center mb-0">
                    Don't have an account? <a href="<?php echo url('register.php'); ?>">Register here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
