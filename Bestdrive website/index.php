<?php
/**
 * Home Page
 * Displays hero banner, featured products, and promotions
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Home';

// Get featured products
$featuredProducts = Database::fetchAll(
    "SELECT p.*, 
            (SELECT file_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
     FROM products p
     WHERE p.status = 'active' AND p.stock > 0
     ORDER BY p.created_at DESC
     LIMIT 4"
);

// Get latest promotions (in this case, products with special pricing or featured)
$promotions = Database::fetchAll(
    "SELECT p.*, 
            (SELECT file_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
     FROM products p
     WHERE p.status = 'active'
     ORDER BY RAND()
     LIMIT 4"
);

include __DIR__ . '/templates/header.php';
?>

<!-- Hero Banner -->
<section class="hero-banner mb-5" aria-label="Hero Banner">
    <div class="bg-primary text-white py-5 rounded position-relative">
        <div class="container text-center position-relative">
            <h1 class="display-4 fw-bold mb-3 position-relative">BESTDRIVE AUTO CARE SERVICE</h1>
            <p class="lead mb-4 position-relative">Your trusted source for quality auto parts and professional mechanic services</p>
            <div class="d-flex gap-3 justify-content-center flex-wrap position-relative">
                <a href="<?php echo url('shop.php'); ?>" 
                   class="btn btn-light btn-lg position-relative" 
                   aria-label="Shop Now - Browse our products"
                   role="button">
                    <i class="bi bi-cart-fill me-2" aria-hidden="true"></i>Shop Now
                </a>
                <a href="<?php echo url('appointments.php'); ?>" 
                   class="btn btn-outline-light btn-lg position-relative" 
                   aria-label="Book Appointment - Schedule a service appointment"
                   role="button">
                    <i class="bi bi-calendar-check me-2" aria-hidden="true"></i>Book Appointment
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="featured-products mb-5">
    <h2 class="mb-4">Featured Products</h2>
    <?php if (!empty($featuredProducts)): ?>
    <div class="row g-4">
        <?php foreach ($featuredProducts as $product): ?>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 product-card">
                    <?php if ($product['image']): ?>
                        <img src="<?php echo url('uploads/' . $product['image']); ?>" 
                             class="card-img-top" 
                             alt="<?php echo h($product['title']); ?>"
                             style="height: 200px; object-fit: cover;">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo h($product['title']); ?></h5>
                        <p class="card-text text-muted small"><?php echo h($product['brand']); ?></p>
                        <div class="mt-auto">
                            <p class="card-text">
                                <strong class="text-primary"><?php echo formatCurrency($product['price']); ?></strong>
                            </p>
                            <a href="<?php echo url('product.php?id=' . $product['id']); ?>" class="btn btn-primary btn-sm">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="alert alert-info">
            <p>No featured products available at the moment.</p>
        </div>
    <?php endif; ?>
    <div class="text-center mt-4">
        <a href="<?php echo url('shop.php'); ?>" class="btn btn-outline-primary">View All Products</a>
    </div>
</section>

<!-- Promotions -->
<?php if (!empty($promotions)): ?>
<section class="promotions mb-5">
    <div class="alert alert-info">
        <h3 class="mb-3"><i class="bi bi-tag-fill"></i> Special Offers</h3>
        <div class="row g-3">
            <?php foreach ($promotions as $promo): ?>
                <div class="col-md-3">
                    <div class="card">
                        <?php if ($promo['image']): ?>
                            <img src="<?php echo url('uploads/' . $promo['image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo h($promo['title']); ?>"
                                 style="height: 150px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <h6 class="card-title"><?php echo h($promo['title']); ?></h6>
                            <p class="text-primary mb-0">
                                <strong><?php echo formatCurrency($promo['price']); ?></strong>
                            </p>
                            <a href="<?php echo url('product.php?id=' . $promo['id']); ?>" class="btn btn-sm btn-outline-primary mt-2">
                                Shop Now
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/templates/footer.php'; ?>
