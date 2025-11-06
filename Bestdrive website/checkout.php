<?php
/**
 * Checkout Page
 * Handles order placement and payment processing
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireCustomer();

$pageTitle = 'Checkout';

// Get cart items
$cartItems = Cart::getItems();
$totals = Cart::getTotals();

if (empty($cartItems)) {
    setFlashMessage('error', 'Your cart is empty');
    redirect('/cart.php');
}

// Check stock availability before checkout
foreach ($cartItems as $item) {
    $product = Database::fetchOne(
        "SELECT stock, title FROM products WHERE id = ?",
        [$item['product_id']]
    );
    
    if (!$product || $product['stock'] < $item['qty']) {
        setFlashMessage('error', "Product '{$item['title']}' is no longer available in the requested quantity");
        redirect('/cart.php');
    }
}

// Get user info if logged in
$user = Auth::getUser();
$defaultName = $user['name'] ?? '';
$defaultEmail = $user['email'] ?? '';
$defaultPhone = $user['phone'] ?? '';

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $shippingAddress = sanitize($_POST['shipping_address'] ?? '');
    $billingAddress = sanitize($_POST['billing_address'] ?? $shippingAddress);
    $paymentMethod = sanitize($_POST['payment_method'] ?? 'cod');
    $paymentCardNumber = sanitize($_POST['card_number'] ?? '');
    $paymentCardExpiry = sanitize($_POST['card_expiry'] ?? '');
    $paymentCardCVV = sanitize($_POST['card_cvv'] ?? '');
    
    // Validation
    $errors = [];
    if (empty($name)) $errors[] = 'Name is required';
    if (empty($email) || !isValidEmail($email)) $errors[] = 'Valid email is required';
    if (empty($shippingAddress)) $errors[] = 'Shipping address is required';
    
    if ($paymentMethod !== 'cod') {
        if (empty($paymentCardNumber)) $errors[] = 'Card number is required';
        if (empty($paymentCardExpiry)) $errors[] = 'Card expiry is required';
        if (empty($paymentCardCVV)) $errors[] = 'Card CVV is required';
    }
    
    if (empty($errors)) {
        // Create order
        Database::beginTransaction();
        
        try {
            $orderNumber = generateOrderNumber();
            $userId = Auth::isLoggedIn() ? Auth::getUserId() : null;
            
            // Insert order
            Database::execute(
                "INSERT INTO orders (user_id, order_number, total, subtotal, shipping, shipping_address, billing_address, payment_method, payment_status, status) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')",
                [
                    $userId,
                    $orderNumber,
                    $totals['total'],
                    $totals['subtotal'],
                    $totals['shipping'],
                    $shippingAddress,
                    $billingAddress,
                    $paymentMethod
                ]
            );
            
            $orderId = Database::lastInsertId();
            
            // Insert order items and update product stock
            foreach ($cartItems as $item) {
                // Get current product info
                $product = Database::fetchOne(
                    "SELECT sku, title, stock FROM products WHERE id = ?",
                    [$item['product_id']]
                );
                
                if (!$product || $product['stock'] < $item['qty']) {
                    throw new Exception("Product '{$item['title']}' is out of stock");
                }
                
                // Insert order item
                Database::execute(
                    "INSERT INTO order_items (order_id, product_id, product_sku, product_title, qty, price, subtotal) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [
                        $orderId,
                        $item['product_id'],
                        $product['sku'],
                        $product['title'],
                        $item['qty'],
                        $item['price'],
                        $item['price'] * $item['qty']
                    ]
                );
                
                // Update product stock
                Database::execute(
                    "UPDATE products SET stock = stock - ? WHERE id = ?",
                    [$item['qty'], $item['product_id']]
                );
            }
            
            // Process payment (mock)
            if ($paymentMethod === 'cod') {
                $paymentStatus = 'pending';
            } else {
                // Mock payment processing - simulate success/failure
                $paymentStatus = (rand(1, 10) > 1) ? 'paid' : 'failed'; // 90% success rate
                
                if ($paymentStatus === 'failed') {
                    throw new Exception('Payment processing failed. Please try again or use Cash on Delivery.');
                }
            }
            
            // Update order payment status
            Database::execute(
                "UPDATE orders SET payment_status = ? WHERE id = ?",
                [$paymentStatus, $orderId]
            );
            
            // Clear cart
            Cart::clear();
            
            Database::commit();
            
            // Send confirmation email (if enabled)
            try {
                require_once __DIR__ . '/includes/email.php';
                EmailService::sendOrderConfirmation($orderId);
            } catch (Exception $e) {
                error_log("Failed to send order confirmation email: " . $e->getMessage());
            }
            
            // Redirect to success page
            $_SESSION['order_id'] = $orderId;
            redirect('/order-success.php');
            
        } catch (Exception $e) {
            Database::rollback();
            setFlashMessage('error', $e->getMessage());
        }
    } else {
        setFlashMessage('error', implode('<br>', $errors));
    }
}

include __DIR__ . '/templates/header.php';
?>

<h2 class="mb-4">Checkout</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Shipping Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="/checkout.php">
                    <?php echo CSRF::field(); ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control" 
                                   value="<?php echo h($defaultName); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo h($defaultEmail); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-control" 
                               value="<?php echo h($defaultPhone); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Shipping Address *</label>
                        <textarea name="shipping_address" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Billing Address</label>
                        <textarea name="billing_address" class="form-control" rows="3"></textarea>
                        <small class="text-muted">Leave blank to use shipping address</small>
                    </div>
                    
                    <hr>
                    
                    <h5 class="mb-3">Payment Method</h5>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="cod" value="cod" checked onchange="togglePaymentForm()">
                            <label class="form-check-label" for="cod">
                                Cash on Delivery
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="card" value="card" onchange="togglePaymentForm()">
                            <label class="form-check-label" for="card">
                                Credit/Debit Card
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="paypal" value="paypal" onchange="togglePaymentForm()">
                            <label class="form-check-label" for="paypal">
                                PayPal
                            </label>
                        </div>
                    </div>
                    
                    <!-- Card Payment Form -->
                    <div id="cardPaymentForm" style="display: none;">
                        <div class="mb-3">
                            <label class="form-label">Card Number</label>
                            <input type="text" name="card_number" class="form-control" 
                                   placeholder="1234 5678 9012 3456" maxlength="19">
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Expiry Date</label>
                                <input type="text" name="card_expiry" class="form-control" 
                                       placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">CVV</label>
                                <input type="text" name="card_cvv" class="form-control" 
                                       placeholder="123" maxlength="4">
                            </div>
                        </div>
                        <div class="alert alert-info small">
                            <strong>Note:</strong> This is a demo payment form. No real payment will be processed.
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg">Place Order</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Order Summary</h5>
            </div>
            <div class="card-body">
                <?php foreach ($cartItems as $item): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <div>
                            <strong><?php echo h($item['title']); ?></strong><br>
                            <small class="text-muted">Qty: <?php echo $item['qty']; ?></small>
                        </div>
                        <div class="text-end">
                            <?php echo formatCurrency($item['price'] * $item['qty']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <hr>
                
                <div class="d-flex justify-content-between">
                    <span>Subtotal:</span>
                    <strong><?php echo formatCurrency($totals['subtotal']); ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Shipping:</span>
                    <strong>
                        <?php if ($totals['shipping'] == 0): ?>
                            <span class="text-success">FREE</span>
                        <?php else: ?>
                            <?php echo formatCurrency($totals['shipping']); ?>
                        <?php endif; ?>
                    </strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <strong>Total:</strong>
                    <strong class="text-primary"><?php echo formatCurrency($totals['total']); ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePaymentForm() {
    const cardRadio = document.getElementById('card');
    const cardForm = document.getElementById('cardPaymentForm');
    if (cardRadio.checked) {
        cardForm.style.display = 'block';
    } else {
        cardForm.style.display = 'none';
    }
}
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
