<?php
/**
 * Admin Dashboard
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAdmin();

$pageTitle = 'Admin Dashboard';

// Get dashboard stats
$todayStart = date('Y-m-d 00:00:00');
$todayEnd = date('Y-m-d 23:59:59');

$stats = [
    'today_sales' => Database::fetchOne(
        "SELECT COALESCE(SUM(total), 0) as total FROM orders 
         WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'"
    )['total'] ?? 0,
    'pending_orders' => Database::fetchOne(
        "SELECT COUNT(*) as count FROM orders WHERE status IN ('pending', 'processing')"
    )['count'] ?? 0,
    'upcoming_appointments' => Database::fetchOne(
        "SELECT COUNT(*) as count FROM appointments 
         WHERE date >= CURDATE() AND status IN ('pending', 'approved')"
    )['count'] ?? 0,
    'total_products' => Database::fetchOne("SELECT COUNT(*) as count FROM products WHERE status = 'active'")['count'] ?? 0,
    'total_customers' => Database::fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")['count'] ?? 0,
    'low_stock' => Database::fetchOne("SELECT COUNT(*) as count FROM products WHERE stock < 10 AND status = 'active'")['count'] ?? 0
];

// Get recent orders
$recentOrders = Database::fetchAll(
    "SELECT o.*, u.name as customer_name 
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id
     ORDER BY o.created_at DESC
     LIMIT 10"
);

// Get upcoming appointments
$upcomingAppointments = Database::fetchAll(
    "SELECT a.*, u.name as customer_name, m.name as mechanic_name 
     FROM appointments a
     JOIN users u ON a.user_id = u.id
     LEFT JOIN mechanics m ON a.mechanic_id = m.id
     WHERE a.date >= CURDATE() AND a.status IN ('pending', 'approved')
     ORDER BY a.date ASC, a.start_time ASC
     LIMIT 10"
);

include __DIR__ . '/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2>Dashboard</h2>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Today's Sales</h5>
                <h3><?php echo formatCurrency($stats['today_sales']); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title">Pending Orders</h5>
                <h3><?php echo $stats['pending_orders']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Upcoming Appointments</h5>
                <h3><?php echo $stats['upcoming_appointments']; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <h5 class="card-title">Low Stock Items</h5>
                <h3><?php echo $stats['low_stock']; ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Orders -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Recent Orders</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recentOrders)): ?>
                    <p class="text-muted">No recent orders</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td>
                                            <a href="/admin/orders.php?action=view&id=<?php echo $order['id']; ?>">
                                                <?php echo h($order['order_number']); ?>
                                            </a>
                                        </td>
                                        <td><?php echo h($order['customer_name'] ?? 'Guest'); ?></td>
                                        <td><?php echo formatCurrency($order['total']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $order['status'] === 'completed' ? 'success' : 
                                                     ($order['status'] === 'cancelled' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($order['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <a href="/admin/orders.php" class="btn btn-sm btn-outline-primary">View All Orders</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Upcoming Appointments -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Upcoming Appointments</h5>
            </div>
            <div class="card-body">
                <?php if (empty($upcomingAppointments)): ?>
                    <p class="text-muted">No upcoming appointments</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Service</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingAppointments as $apt): ?>
                                    <tr>
                                        <td><?php echo h($apt['customer_name']); ?></td>
                                        <td><?php echo h($apt['service_type']); ?></td>
                                        <td><?php echo formatDate($apt['date']); ?></td>
                                        <td><?php echo date('g:i A', strtotime($apt['start_time'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $apt['status'] === 'approved' ? 'info' : 'warning'; 
                                            ?>">
                                                <?php echo ucfirst($apt['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <a href="/admin/appointments.php" class="btn btn-sm btn-outline-info">View All Appointments</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
