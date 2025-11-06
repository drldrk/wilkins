<?php
/**
 * Admin Orders Management
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAdmin();

$pageTitle = 'Orders Management';

$action = $_GET['action'] ?? 'list';
$orderId = (int)($_GET['id'] ?? 0);

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $status = sanitize($_POST['status'] ?? '');
    $orderId = (int)($_POST['order_id'] ?? 0);
    
    if ($orderId && in_array($status, ['pending', 'processing', 'shipped', 'completed', 'cancelled'])) {
        Database::execute("UPDATE orders SET status = ? WHERE id = ?", [$status, $orderId]);
        
        $order = Database::fetchOne("SELECT order_number FROM orders WHERE id = ?", [$orderId]);
        logAudit('order_status_changed', 'order', $orderId, "Order {$order['order_number']} status changed to $status");
        
        setFlashMessage('success', 'Order status updated');
        redirect('/admin/orders.php');
    }
}

// Get order list
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = ORDERS_PER_PAGE;
$statusFilter = sanitize($_GET['status'] ?? '');

$where = [];
$params = [];

if ($statusFilter) {
    $where[] = "o.status = ?";
    $params[] = $statusFilter;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$totalOrders = Database::fetchOne(
    "SELECT COUNT(*) as count FROM orders o $whereClause",
    $params
)['count'] ?? 0;

$totalPages = ceil($totalOrders / $perPage);
$offset = ($page - 1) * $perPage;

$orders = Database::fetchAll(
    "SELECT o.*, u.name as customer_name 
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id
     $whereClause
     ORDER BY o.created_at DESC
     LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $offset])
);

// Get order details if viewing
$order = null;
$orderItems = [];

if ($action === 'view' && $orderId) {
    $order = Database::fetchOne(
        "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
         FROM orders o
         LEFT JOIN users u ON o.user_id = u.id
         WHERE o.id = ?",
        [$orderId]
    );
    
    if ($order) {
        $orderItems = Database::fetchAll(
            "SELECT * FROM order_items WHERE order_id = ?",
            [$orderId]
        );
    }
}

include __DIR__ . '/header.php';
?>

<?php if ($action === 'view' && $order): ?>
    <h2>Order Details - <?php echo h($order['order_number']); ?></h2>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header">Customer Information</div>
                <div class="card-body">
                    <p><strong>Name:</strong> <?php echo h($order['customer_name'] ?? 'Guest'); ?></p>
                    <p><strong>Email:</strong> <?php echo h($order['customer_email'] ?? 'N/A'); ?></p>
                    <p><strong>Phone:</strong> <?php echo h($order['customer_phone'] ?? 'N/A'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header">Order Information</div>
                <div class="card-body">
                    <p><strong>Order Number:</strong> <?php echo h($order['order_number']); ?></p>
                    <p><strong>Date:</strong> <?php echo formatDateTime($order['created_at']); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="badge bg-<?php 
                            echo $order['status'] === 'completed' ? 'success' : 
                                 ($order['status'] === 'cancelled' ? 'danger' : 'warning'); 
                        ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </p>
                    <p><strong>Payment Method:</strong> <?php echo strtoupper($order['payment_method']); ?></p>
                    <p><strong>Payment Status:</strong> <?php echo ucfirst($order['payment_status']); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mb-3">
        <div class="card-header">Order Items</div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td><?php echo h($item['product_title']); ?></td>
                            <td><?php echo h($item['product_sku']); ?></td>
                            <td><?php echo $item['qty']; ?></td>
                            <td><?php echo formatCurrency($item['price']); ?></td>
                            <td><?php echo formatCurrency($item['subtotal']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Subtotal:</th>
                        <th><?php echo formatCurrency($order['subtotal']); ?></th>
                    </tr>
                    <tr>
                        <th colspan="4" class="text-end">Shipping:</th>
                        <th><?php echo formatCurrency($order['shipping']); ?></th>
                    </tr>
                    <tr class="table-active">
                        <th colspan="4" class="text-end">Total:</th>
                        <th><?php echo formatCurrency($order['total']); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    
    <div class="card mb-3">
        <div class="card-header">Addresses</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6>Shipping Address</h6>
                    <p><?php echo nl2br(h($order['shipping_address'])); ?></p>
                </div>
                <?php if ($order['billing_address']): ?>
                    <div class="col-md-6">
                        <h6>Billing Address</h6>
                        <p><?php echo nl2br(h($order['billing_address'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">Update Status</div>
        <div class="card-body">
            <form method="POST" action="/admin/orders.php">
                <?php echo CSRF::field(); ?>
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                <div class="row">
                    <div class="col-md-6">
                        <select name="status" class="form-select">
                            <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <button type="submit" class="btn btn-primary">Update Status</button>
                        <a href="/admin/orders.php" class="btn btn-secondary">Back to Orders</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Orders</h2>
        <div>
            <a href="/admin/orders.php?status=pending" class="btn btn-sm btn-warning">Pending</a>
            <a href="/admin/orders.php?status=processing" class="btn btn-sm btn-info">Processing</a>
            <a href="/admin/orders.php" class="btn btn-sm btn-secondary">All Orders</a>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?php echo h($order['order_number']); ?></td>
                                <td><?php echo h($order['customer_name'] ?? 'Guest'); ?></td>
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
                                    <a href="/admin/orders.php?action=view&id=<?php echo $order['id']; ?>" 
                                       class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <?php 
                $queryParams = [];
                if ($statusFilter) $queryParams['status'] = $statusFilter;
                echo paginate($page, $totalPages, '/admin/orders.php', $queryParams); 
                ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
