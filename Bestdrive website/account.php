<?php
/**
 * Account Page
 * View profile, orders, and appointments
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();

$pageTitle = 'My Account';

$user = Auth::getUser();
$tab = sanitize($_GET['tab'] ?? 'profile');

// Get orders
$orders = [];
if ($tab === 'orders') {
    $orders = Database::fetchAll(
        "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 20",
        [Auth::getUserId()]
    );
}

// Get appointments
$appointments = [];
if ($tab === 'appointments') {
    $appointments = Database::fetchAll(
        "SELECT a.*, m.name as mechanic_name 
         FROM appointments a
         LEFT JOIN mechanics m ON a.mechanic_id = m.id
         WHERE a.user_id = ?
         ORDER BY a.date DESC, a.start_time DESC
         LIMIT 20",
        [Auth::getUserId()]
    );
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    if (isset($_POST['update_profile'])) {
        $name = sanitize($_POST['name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        
        Database::execute(
            "UPDATE users SET name = ?, phone = ? WHERE id = ?",
            [$name, $phone, Auth::getUserId()]
        );
        
        setFlashMessage('success', 'Profile updated successfully');
        redirect('account.php?tab=profile');
    }
    
    if (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Verify current password
        $userCheck = Database::fetchOne(
            "SELECT password_hash FROM users WHERE id = ?",
            [Auth::getUserId()]
        );
        
        if (!password_verify($currentPassword, $userCheck['password_hash'])) {
            setFlashMessage('error', 'Current password is incorrect');
        } elseif ($newPassword !== $confirmPassword) {
            setFlashMessage('error', 'New passwords do not match');
        } elseif (strlen($newPassword) < 6) {
            setFlashMessage('error', 'Password must be at least 6 characters');
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            Database::execute(
                "UPDATE users SET password_hash = ? WHERE id = ?",
                [$newHash, Auth::getUserId()]
            );
            setFlashMessage('success', 'Password changed successfully');
        }
        redirect('account.php?tab=profile');
    }
}

include __DIR__ . '/templates/header.php';
?>

<style>
.account-page {
    background: #ffffff;
    min-height: calc(100vh - 200px);
    padding: 2rem 0;
}

.account-sidebar {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.account-sidebar .nav-pills .nav-link {
    color: #333333;
    background: transparent;
    border: none;
    padding: 0.75rem 1rem;
    margin-bottom: 0.5rem;
    border-radius: 6px;
    font-weight: 500;
}

.account-sidebar .nav-pills .nav-link:hover {
    background: rgba(255, 140, 0, 0.1);
    color: var(--bestdrive-primary);
}

.account-sidebar .nav-pills .nav-link.active {
    background: var(--bestdrive-primary);
    color: #ffffff;
}

.account-content {
    background: #ffffff;
}
</style>

<div class="account-page">
    <div class="container">
        <div class="row">
            <div class="col-md-3">
                <div class="account-sidebar">
                    <ul class="nav nav-pills flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $tab === 'profile' ? 'active' : ''; ?>" href="<?php echo url('account.php?tab=profile'); ?>">
                                Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $tab === 'orders' ? 'active' : ''; ?>" href="<?php echo url('account.php?tab=orders'); ?>">
                                Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $tab === 'appointments' ? 'active' : ''; ?>" href="<?php echo url('account.php?tab=appointments'); ?>">
                                Appointments
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
    
    <div class="col-md-9">
        <?php if ($tab === 'profile'): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Profile Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="<?php echo url('account.php?tab=profile'); ?>">
                        <?php echo CSRF::field(); ?>
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" value="<?php echo h($user['name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?php echo h($user['email']); ?>" disabled>
                            <small class="text-muted">Email cannot be changed</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo h($user['phone'] ?? ''); ?>">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </form>
                    
                    <hr>
                    
                    <h6>Change Password</h6>
                    <form method="POST" action="<?php echo url('account.php?tab=profile'); ?>">
                        <?php echo CSRF::field(); ?>
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required minlength="6">
                        </div>
                        
                        <button type="submit" class="btn btn-warning">Change Password</button>
                    </form>
                </div>
            </div>
        <?php elseif ($tab === 'orders'): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Order History</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($orders)): ?>
                        <p class="text-muted">No orders found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Order Number</th>
                                        <th>Date</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><?php echo h($order['order_number']); ?></td>
                                            <td><?php echo formatDate($order['created_at']); ?></td>
                                            <td><?php echo formatCurrency($order['total']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $order['status'] === 'completed' ? 'success' : 
                                                         ($order['status'] === 'cancelled' ? 'danger' : 'warning'); 
                                                ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo strtoupper($order['payment_method']); ?></td>
                                            <td>
                                                <a href="<?php echo url('order-details.php?id=' . $order['id']); ?>" class="btn btn-sm btn-outline-primary">
                                                    View Details
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($tab === 'appointments'): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">My Appointments</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($appointments)): ?>
                        <p class="text-muted">No appointments found.</p>
                        <a href="<?php echo url('appointments.php'); ?>" class="btn btn-primary">Book Appointment</a>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th>Vehicle</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Mechanic</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $apt): ?>
                                        <tr>
                                            <td><?php echo h($apt['service_type']); ?></td>
                                            <td><?php echo h($apt['vehicle_make']); ?> <?php echo h($apt['vehicle_model']); ?></td>
                                            <td><?php echo formatDate($apt['date']); ?></td>
                                            <td><?php echo date('g:i A', strtotime($apt['start_time'])); ?></td>
                                            <td><?php echo h($apt['mechanic_name'] ?? 'TBA'); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $apt['status'] === 'completed' ? 'success' : 
                                                         ($apt['status'] === 'cancelled' ? 'danger' : 
                                                         ($apt['status'] === 'approved' ? 'info' : 'warning')); 
                                                ?>">
                                                    <?php echo ucfirst($apt['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="<?php echo url('appointment-details.php?id=' . $apt['id']); ?>" class="btn btn-sm btn-outline-primary">
                                                    View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
