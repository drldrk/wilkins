<?php
/**
 * Order Details Page (for customers)
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();

$pageTitle = 'Order Details';

$orderId = (int)($_GET['id'] ?? 0);

if (!$orderId) {
    redirect('account.php?tab=orders');
}

// Get order - ensure it belongs to current user or user is admin
$order = Database::fetchOne(
    "SELECT o.*, u.name as customer_name
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id
     WHERE o.id = ? AND (o.user_id = ? OR ? = 1)",
    [$orderId, Auth::getUserId(), Auth::isAdmin() ? 1 : 0]
);

if (!$order) {
    setFlashMessage('error', 'Order not found');
    redirect('account.php?tab=orders');
}

// Get order items
$orderItems = Database::fetchAll(
    "SELECT * FROM order_items WHERE order_id = ?",
    [$orderId]
);

include __DIR__ . '/templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Order Details</h2>
            <a href="<?php echo url('account.php?tab=orders'); ?>" class="btn btn-secondary">Back to Orders</a>
        </div>
        
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Order #<?php echo h($order['order_number']); ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Order Date:</strong> <?php echo formatDateTime($order['created_at']); ?></p>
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
                    <div class="col-md-6">
                        <p><strong>Shipping Address:</strong></p>
                        <p><?php echo nl2br(h($order['shipping_address'])); ?></p>
                    </div>
                </div>
                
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
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
