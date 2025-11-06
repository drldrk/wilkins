<?php
/**
 * Order Success Page
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Order Confirmation';

$orderId = $_SESSION['order_id'] ?? null;

if (!$orderId) {
    redirect('/');
}

unset($_SESSION['order_id']);

$order = Database::fetchOne(
    "SELECT * FROM orders WHERE id = ?",
    [$orderId]
);

if (!$order) {
    setFlashMessage('error', 'Order not found');
    redirect('/');
}

$orderItems = Database::fetchAll(
    "SELECT * FROM order_items WHERE order_id = ?",
    [$orderId]
);

include __DIR__ . '/templates/header.php';
?>

<div class="text-center mb-5">
    <div class="mb-4">
        <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
    </div>
    <h1 class="text-success">Order Confirmed!</h1>
    <p class="lead">Thank you for your purchase. Your order has been received.</p>
    <p class="text-muted">Order Number: <strong><?php echo h($order['order_number']); ?></strong></p>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Order Details</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Order Number:</strong><br>
                        <?php echo h($order['order_number']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Order Date:</strong><br>
                        <?php echo formatDateTime($order['created_at']); ?>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Status:</strong><br>
                        <span class="badge bg-warning"><?php echo ucfirst($order['status']); ?></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Payment Method:</strong><br>
                        <?php echo strtoupper($order['payment_method']); ?>
                    </div>
                </div>
                
                <hr>
                
                <h6>Order Items</h6>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td><?php echo h($item['product_title']); ?></td>
                                <td><?php echo $item['qty']; ?></td>
                                <td><?php echo formatCurrency($item['price']); ?></td>
                                <td><?php echo formatCurrency($item['subtotal']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Subtotal:</th>
                            <th><?php echo formatCurrency($order['subtotal']); ?></th>
                        </tr>
                        <tr>
                            <th colspan="3" class="text-end">Shipping:</th>
                            <th><?php echo formatCurrency($order['shipping']); ?></th>
                        </tr>
                        <tr class="table-active">
                            <th colspan="3" class="text-end">Total:</th>
                            <th><?php echo formatCurrency($order['total']); ?></th>
                        </tr>
                    </tfoot>
                </table>
                
                <hr>
                
                <div class="row">
                    <div class="col-md-6">
                        <strong>Shipping Address:</strong><br>
                        <?php echo nl2br(h($order['shipping_address'])); ?>
                    </div>
                    <?php if ($order['billing_address']): ?>
                        <div class="col-md-6">
                            <strong>Billing Address:</strong><br>
                            <?php echo nl2br(h($order['billing_address'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <a href="/" class="btn btn-primary">Continue Shopping</a>
            <?php if (Auth::isLoggedIn()): ?>
                <a href="/account.php?tab=orders" class="btn btn-outline-primary">View My Orders</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
