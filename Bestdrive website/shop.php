<?php
/**
 * Shop Page
 * Displays paginated product list with search and filters
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Shop';

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$brand = sanitize($_GET['brand'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$minPrice = (float)($_GET['min_price'] ?? 0);
$maxPrice = (float)($_GET['max_price'] ?? 0);
$carModel = sanitize($_GET['car_model'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = PRODUCTS_PER_PAGE;

// Build WHERE clause
$where = ["p.status = 'active'"];
$params = [];

if ($search) {
    $where[] = "(p.title LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($brand) {
    $where[] = "p.brand = ?";
    $params[] = $brand;
}

if ($category) {
    $where[] = "p.category_id = ?";
    $params[] = $category;
}

if ($minPrice > 0) {
    $where[] = "p.price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice > 0) {
    $where[] = "p.price <= ?";
    $params[] = $maxPrice;
}

if ($carModel) {
    $where[] = "p.car_model LIKE ?";
    $params[] = "%$carModel%";
}

$whereClause = implode(' AND ', $where);

// Get total count for pagination
$totalQuery = "SELECT COUNT(*) as total FROM products p WHERE $whereClause";
$totalResult = Database::fetchOne($totalQuery, $params);
$totalProducts = $totalResult['total'];
$totalPages = ceil($totalProducts / $perPage);

// Get products with pagination
$offset = ($page - 1) * $perPage;
$productsQuery = "SELECT p.*, 
                         c.name as category_name,
                         (SELECT file_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE $whereClause
                  ORDER BY p.created_at DESC
                  LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$products = Database::fetchAll($productsQuery, $params);

// Get filter options
$brands = Database::fetchAll("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != '' AND status = 'active' ORDER BY brand");
$categories = Database::fetchAll("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY name");

include __DIR__ . '/templates/header.php';
?>

<div class="row">
    <!-- Filters Sidebar -->
    <div class="col-md-3 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Filters</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="<?php echo url('shop.php'); ?>">
                    <!-- Search -->
                    <div class="mb-3">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" class="form-control" 
                               value="<?php echo h($search); ?>" placeholder="Search products...">
                    </div>
                    
                    <!-- Category -->
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Brand -->
                    <div class="mb-3">
                        <label class="form-label">Brand</label>
                        <select name="brand" class="form-select">
                            <option value="">All Brands</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?php echo h($b['brand']); ?>" 
                                        <?php echo $brand === $b['brand'] ? 'selected' : ''; ?>>
                                    <?php echo h($b['brand']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Price Range -->
                    <div class="mb-3">
                        <label class="form-label">Price Range</label>
                        <div class="row">
                            <div class="col-6">
                                <input type="number" name="min_price" class="form-control" 
                                       value="<?php echo $minPrice > 0 ? $minPrice : ''; ?>" 
                                       placeholder="Min" step="0.01" min="0">
                            </div>
                            <div class="col-6">
                                <input type="number" name="max_price" class="form-control" 
                                       value="<?php echo $maxPrice > 0 ? $maxPrice : ''; ?>" 
                                       placeholder="Max" step="0.01" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Car Model -->
                    <div class="mb-3">
                        <label class="form-label">Car Model</label>
                        <input type="text" name="car_model" class="form-control" 
                               value="<?php echo h($carModel); ?>" placeholder="e.g., Honda Civic">
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                    <a href="<?php echo url('shop.php'); ?>" class="btn btn-outline-secondary w-100 mt-2">Reset</a>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Products Grid -->
    <div class="col-md-9">
        <div class="shop-header mb-4">
            <h1 class="shop-title">Browse Car Parts</h1>
            <p class="shop-subtitle">Find the perfect parts you need.</p>
            <div class="shop-search-filter mb-4">
                <form method="GET" action="<?php echo url('shop.php'); ?>" class="d-flex gap-2">
                    <input type="hidden" name="category" value="<?php echo $category; ?>">
                    <input type="hidden" name="brand" value="<?php echo h($brand); ?>">
                    <div class="search-wrapper flex-grow-1">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" class="form-control shop-search" 
                               value="<?php echo h($search); ?>" 
                               placeholder="Search parts...">
                    </div>
                    <div class="filter-wrapper">
                        <i class="bi bi-funnel"></i>
                        <select name="category" class="form-select shop-filter">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if (empty($products)): ?>
            <div class="alert alert-info">
                <p>No products found matching your criteria.</p>
                <a href="<?php echo url('shop.php'); ?>" class="btn btn-primary">View All Products</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($products as $product): ?>
                    <div class="col-md-4">
                        <div class="product-card-new">
                            <?php if ($product['image']): ?>
                                <div class="product-image">
                                    <img src="<?php echo url('uploads/' . $product['image']); ?>" 
                                         alt="<?php echo h($product['title']); ?>">
                                </div>
                            <?php else: ?>
                                <div class="product-image bg-light d-flex align-items-center justify-content-center">
                                    <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                            <div class="product-info">
                                <?php if ($product['category_name']): ?>
                                    <span class="product-category"><?php echo h($product['category_name']); ?></span>
                                <?php endif; ?>
                                <h5 class="product-title"><?php echo h($product['title']); ?></h5>
                                <p class="product-description"><?php echo h($product['description'] ? substr($product['description'], 0, 60) . '...' : 'High-quality auto part'); ?></p>
                                <div class="product-specs">
                                    <div class="spec-item"><strong>Brand:</strong> <?php echo h($product['brand'] ?: 'N/A'); ?></div>
                                    <div class="spec-item"><strong>Part#:</strong> <?php echo h($product['sku']); ?></div>
                                    <div class="spec-item"><strong>Stock:</strong> <?php echo $product['stock']; ?> Units</div>
                                </div>
                                <div class="product-footer">
                                    <div class="product-price"><?php echo formatCurrency($product['price']); ?></div>
                                    <?php if (Auth::isLoggedIn()): ?>
                                        <form method="POST" action="<?php echo url('cart.php'); ?>" class="d-inline">
                                            <?php echo CSRF::field(); ?>
                                            <input type="hidden" name="action" value="add">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <input type="hidden" name="redirect" value="<?php echo urlencode(basename($_SERVER['PHP_SELF']) . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '')); ?>">
                                            <button type="submit" class="add-cart-btn" <?php echo ($product['stock'] <= 0) ? 'disabled' : ''; ?>>
                                                <i class="bi bi-cart"></i> <?php echo ($product['stock'] <= 0) ? 'Out of Stock' : 'Add to Cart'; ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <a class="add-cart-btn" href="<?php echo url('auth.php?tab=login&next=' . urlencode('shop.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''))); ?>">
                                            <i class="bi bi-box-arrow-in-right"></i> Login to add
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="mt-4">
                    <?php
                    $queryParams = array_filter([
                        'search' => $search,
                        'brand' => $brand,
                        'category' => $category ?: null,
                        'min_price' => $minPrice > 0 ? $minPrice : null,
                        'max_price' => $maxPrice > 0 ? $maxPrice : null,
                        'car_model' => $carModel
                    ]);
                    echo paginate($page, $totalPages, url('shop.php'), $queryParams);
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
