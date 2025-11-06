<?php
/**
 * Shopping Cart Page
 * Handles cart operations (add, update, remove)
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Shopping Cart';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $action = $_POST['action'] ?? '';

    // Require authentication for any cart-modifying action
    if (in_array($action, ['add', 'update', 'remove', 'clear'], true) && !Auth::isLoggedIn()) {
        $fallback = 'shop.php';
        $next = $_POST['redirect'] ?? (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : $fallback);
        // Normalize to a relative path when possible
        if (strpos((string)$next, SITE_URL) === 0) {
            $next = ltrim(str_replace(SITE_URL, '', (string)$next), '/');
        }
        redirect('auth.php?tab=login&next=' . urlencode($next ?: $fallback));
    }
    
    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        
        if ($productId && Cart::add($productId, $qty)) {
            setFlashMessage('success', 'Product added to cart');
        } else {
            setFlashMessage('error', 'Failed to add product to cart. Product may be out of stock or inactive.');
        }
        
        // Redirect back to referring page or shop
        $redirectTo = 'shop.php';
        
        // First try POST redirect parameter
        if (isset($_POST['redirect']) && !empty($_POST['redirect'])) {
            $redirect = urldecode($_POST['redirect']);
            // Extract filename from path or full URL
            if (strpos($redirect, 'http') === 0) {
                $parts = parse_url($redirect);
                $redirect = ltrim($parts['path'] ?? '', '/');
            }
            // Get just the filename with query string if present
            $redirect = preg_replace('#.*/([^/]+)#', '$1', $redirect);
            // Don't redirect to cart.php
            if (!empty($redirect) && strpos($redirect, 'cart.php') === false) {
                $redirectTo = $redirect;
            }
        } 
        // Fallback to HTTP_REFERER
        elseif (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
            $referer = $_SERVER['HTTP_REFERER'];
            if (strpos($referer, SITE_URL) === 0) {
                $refererPath = str_replace(SITE_URL, '', $referer);
                $refererPath = ltrim(parse_url($refererPath, PHP_URL_PATH) ?: '', '/');
                if (!empty($refererPath) && strpos($refererPath, 'cart.php') === false) {
                    $redirectTo = $refererPath;
                }
            }
        }
        
        redirect($redirectTo);
    }
    
    if ($action === 'update') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        
        if ($itemId && Cart::update($itemId, $qty)) {
            setFlashMessage('success', 'Cart updated');
        } else {
            setFlashMessage('error', 'Failed to update cart. Quantity may exceed available stock.');
        }
        redirect('cart.php');
    }
    
    if ($action === 'remove') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        
        if ($itemId && Cart::remove($itemId)) {
            setFlashMessage('success', 'Item removed from cart');
        } else {
            setFlashMessage('error', 'Failed to remove item');
        }
        redirect('cart.php');
    }
    
    if ($action === 'clear') {
        if (Cart::clear()) {
            setFlashMessage('success', 'Cart cleared');
        } else {
            setFlashMessage('error', 'Failed to clear cart');
        }
        redirect('cart.php');
    }
}

// Get cart items and totals
$cartItems = Cart::getItems();
$totals = Cart::getTotals();

include __DIR__ . '/templates/header.php';
?>

<h2 class="mb-4">Shopping Cart</h2>

<?php if (empty($cartItems)): ?>
    <div class="alert alert-info">
        <h4>Your cart is empty</h4>
        <p>Start shopping to add items to your cart!</p>
        <a href="<?php echo url('shop.php'); ?>" class="btn btn-primary">Continue Shopping</a>
    </div>
<?php else: ?>
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if ($item['image']): ?>
                                                <img src="<?php echo url('uploads/' . $item['image']); ?>" 
                                                     alt="<?php echo h($item['title']); ?>"
                                                     style="width: 60px; height: 60px; object-fit: cover; margin-right: 15px;">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?php echo h($item['title']); ?></strong><br>
                                                <small class="text-muted">SKU: <?php echo h($item['sku']); ?></small>
                                                <?php if ($item['stock'] < $item['qty']): ?>
                                                    <br><small class="text-danger">Only <?php echo $item['stock']; ?> in stock</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo formatCurrency($item['price']); ?></td>
                                    <td>
                                        <form method="POST" action="<?php echo url('cart.php'); ?>" class="d-inline">
                                            <?php echo CSRF::field(); ?>
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            <input type="number" name="qty" value="<?php echo $item['qty']; ?>" 
                                                   min="1" max="<?php echo $item['stock']; ?>" 
                                                   class="form-control form-control-sm d-inline-block" 
                                                   style="width: 70px;" 
                                                   onchange="this.form.submit()">
                                        </form>
                                    </td>
                                    <td><?php echo formatCurrency($item['price'] * $item['qty']); ?></td>
                                    <td>
                                        <form method="POST" action="<?php echo url('cart.php'); ?>" class="d-inline">
                                            <?php echo CSRF::field(); ?>
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Remove this item?')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="mt-3">
                        <form method="POST" action="<?php echo url('cart.php'); ?>">
                            <?php echo CSRF::field(); ?>
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Clear entire cart?')">
                                Clear Cart
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <td>Subtotal:</td>
                            <td class="text-end"><?php echo formatCurrency($totals['subtotal']); ?></td>
                        </tr>
                        <tr>
                            <td>Shipping:</td>
                            <td class="text-end">
                                <?php if ($totals['shipping'] == 0): ?>
                                    <span class="text-success">FREE</span>
                                <?php else: ?>
                                    <?php echo formatCurrency($totals['shipping']); ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr class="table-active">
                            <th>Total:</th>
                            <th class="text-end"><?php echo formatCurrency($totals['total']); ?></th>
                        </tr>
                    </table>
                    
                    <?php if ($totals['subtotal'] < $totals['free_shipping_threshold']): ?>
                        <div class="alert alert-info small">
                            Add <?php echo formatCurrency($totals['free_shipping_threshold'] - $totals['subtotal']); ?> 
                            more for free shipping!
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2">
                        <a href="<?php echo url('shop.php'); ?>" class="btn btn-outline-primary">Continue Shopping</a>
                        <a href="<?php echo url('checkout.php'); ?>" class="btn btn-primary btn-lg">Proceed to Checkout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/templates/footer.php'; ?>
