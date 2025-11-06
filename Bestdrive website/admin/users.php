<?php
/**
 * Admin Users Management
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAdmin();

$pageTitle = 'Users Management';

$action = $_GET['action'] ?? 'list';
$userId = (int)($_GET['id'] ?? 0);

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_role') {
        $userId = (int)$_POST['user_id'];
        $role = sanitize($_POST['role'] ?? '');
        
        if ($userId && in_array($role, ['customer', 'admin', 'mechanic'])) {
            Database::execute("UPDATE users SET role = ? WHERE id = ?", [$role, $userId]);
            
            $user = Database::fetchOne("SELECT name FROM users WHERE id = ?", [$userId]);
            logAudit('user_role_changed', 'user', $userId, "User role changed to $role");
            
            setFlashMessage('success', 'User role updated');
            redirect('/admin/users.php');
        }
    }
}

// Get users
$roleFilter = sanitize($_GET['role'] ?? '');

$where = [];
$params = [];

if ($roleFilter) {
    $where[] = "u.role = ?";
    $params[] = $roleFilter;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$users = Database::fetchAll(
    "SELECT u.*, 
            (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as order_count,
            (SELECT COUNT(*) FROM appointments WHERE user_id = u.id) as appointment_count
     FROM users u
     $whereClause
     ORDER BY u.created_at DESC",
    $params
);

include __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Users</h2>
    <div>
        <a href="/admin/users.php?role=customer" class="btn btn-sm btn-info">Customers</a>
        <a href="/admin/users.php?role=admin" class="btn btn-sm btn-danger">Admins</a>
        <a href="/admin/users.php" class="btn btn-sm btn-secondary">All Users</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Orders</th>
                        <th>Appointments</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo h($user['name']); ?></td>
                            <td><?php echo h($user['email']); ?></td>
                            <td><?php echo h($user['phone'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $user['role'] === 'admin' ? 'danger' : 
                                         ($user['role'] === 'mechanic' ? 'info' : 'secondary'); 
                                ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo $user['order_count']; ?></td>
                            <td><?php echo $user['appointment_count']; ?></td>
                            <td><?php echo formatDate($user['created_at']); ?></td>
                            <td>
                                <form method="POST" action="/admin/users.php" class="d-inline">
                                    <?php echo CSRF::field(); ?>
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="role" class="form-select form-select-sm d-inline-block" 
                                            style="width: auto;" onchange="this.form.submit()">
                                        <option value="customer" <?php echo $user['role'] === 'customer' ? 'selected' : ''; ?>>Customer</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        <option value="mechanic" <?php echo $user['role'] === 'mechanic' ? 'selected' : ''; ?>>Mechanic</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
