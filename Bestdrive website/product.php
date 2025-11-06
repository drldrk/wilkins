<?php
/**
 * Product Detail Page
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Product Details';

$productId = (int)($_GET['id'] ?? 0);

if (!$productId) {
    redirect('/shop.php');
}

$product = Database::fetchOne(
    "SELECT p.*, c.name as category_name 
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.id = ? AND p.status = 'active'",
    [$productId]
);

if (!$product) {
    setFlashMessage('error', 'Product not found');
    redirect('/shop.php');
}

// Get product images
$images = Database::fetchAll(
    "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC",
    [$productId]
);

// Get related products (same category or brand)
$relatedProducts = Database::fetchAll(
    "SELECT p.*, 
            (SELECT file_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
     FROM products p
     WHERE p.status = 'active' 
     AND p.id != ?
     AND (p.category_id = ? OR p.brand = ?)
     ORDER BY RAND()
     LIMIT 4",
    [$productId, $product['category_id'], $product['brand']]
);

// Parse specifications JSON
$specifications = [];
if ($product['specifications']) {
    $specifications = json_decode($product['specifications'], true) ?: [];
}

$pageTitle = $product['title'];

include __DIR__ . '/templates/header.php';
?>

<div class="row">
    <!-- Product Images -->
    <div class="col-md-6">
        <?php if (!empty($images)): ?>
            <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php foreach ($images as $index => $image): ?>
                        <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                            <img src="<?php echo url('uploads/' . $image['file_path']); ?>" 
                                 class="d-block w-100" 
                                 alt="<?php echo h($product['title']); ?>"
                                 style="max-height: 500px; object-fit: contain;">
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($images) > 1): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon"></span>
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 400px;">
                <i class="bi bi-image text-muted" style="font-size: 5rem;"></i>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Product Info -->
    <div class="col-md-6">
        <h1><?php echo h($product['title']); ?></h1>
        <p class="text-muted">
            <strong>SKU:</strong> <?php echo h($product['sku']); ?><br>
            <strong>Brand:</strong> <?php echo h($product['brand']); ?><br>
            <?php if ($product['category_name']): ?>
                <strong>Category:</strong> <?php echo h($product['category_name']); ?><br>
            <?php endif; ?>
            <?php if ($product['car_model']): ?>
                <strong>Car Model:</strong> <?php echo h($product['car_model']); ?>
            <?php endif; ?>
        </p>
        
        <div class="my-4">
            <h3 class="text-primary"><?php echo formatCurrency($product['price']); ?></h3>
            <?php if ($product['stock'] > 0): ?>
                <span class="badge bg-success">In Stock (<?php echo $product['stock']; ?> available)</span>
            <?php else: ?>
                <span class="badge bg-danger">Out of Stock</span>
            <?php endif; ?>
        </div>
        
        <?php if ($product['description']): ?>
            <div class="my-4">
                <h4>Description</h4>
                <p><?php echo nl2br(h($product['description'])); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($specifications)): ?>
            <div class="my-4">
                <h4>Specifications</h4>
                <table class="table table-bordered">
                    <?php foreach ($specifications as $key => $value): ?>
                        <tr>
                            <th><?php echo h(ucwords(str_replace('_', ' ', $key))); ?></th>
                            <td><?php echo h($value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
        
        <!-- Add to Cart Form -->
        <?php if ($product['stock'] > 0): ?>
            <?php if (Auth::isLoggedIn()): ?>
                <form id="addToCartForm" method="POST" action="<?php echo url('cart.php'); ?>">
                    <?php echo CSRF::field(); ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <input type="hidden" name="redirect" value="<?php echo urlencode('product.php?id=' . ($product['id'] ?? '')); ?>">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="qty" class="form-control" value="1" min="1" max="<?php echo $product['stock']; ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-cart-plus"></i> Add to Cart
                    </button>
                </form>
            <?php else: ?>
                <a class="btn btn-outline-primary btn-lg" href="<?php echo url('auth.php?tab=login&next=' . urlencode('product.php?id=' . $product['id'])); ?>">
                    <i class="bi bi-box-arrow-in-right"></i> Login to add
                </a>
            <?php endif; ?>
        <?php else: ?>
            <button class="btn btn-secondary btn-lg" disabled>Out of Stock</button>
        <?php endif; ?>
    </div>
</div>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
    <hr class="my-5">
    <h3 class="mb-4">Related Products</h3>
    <div class="row g-4">
        <?php foreach ($relatedProducts as $related): ?>
            <div class="col-md-3">
                <div class="card h-100 product-card">
                    <?php if ($related['image']): ?>
                        <img src="<?php echo url('uploads/' . $related['image']); ?>" 
                             class="card-img-top" 
                             alt="<?php echo h($related['title']); ?>"
                             style="height: 200px; object-fit: cover;">
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo h($related['title']); ?></h5>
                        <div class="mt-auto">
                            <p class="text-primary"><strong><?php echo formatCurrency($related['price']); ?></strong></p>
                            <a href="<?php echo url('product.php?id=' . $related['id']); ?>" class="btn btn-primary btn-sm">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/templates/footer.php'; ?>
