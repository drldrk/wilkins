<?php
/**
 * Admin Products Management
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

Auth::requireAdmin();

$pageTitle = 'Products Management';

$action = $_GET['action'] ?? 'list';
$productId = (int)($_GET['id'] ?? 0);

// Get categories
$categories = Database::fetchAll("SELECT id, name FROM categories ORDER BY name");

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::verify()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $productId = $action === 'update' ? (int)($_POST['product_id'] ?? 0) : 0;
        $sku = sanitize($_POST['sku'] ?? '');
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $brand = sanitize($_POST['brand'] ?? '');
        $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $carModel = sanitize($_POST['car_model'] ?? '');
        $status = sanitize($_POST['status'] ?? 'active');
        $specifications = [];
        
        // Parse specifications
        if (!empty($_POST['spec_keys']) && !empty($_POST['spec_values'])) {
            $specKeys = $_POST['spec_keys'];
            $specValues = $_POST['spec_values'];
            foreach ($specKeys as $index => $key) {
                if (!empty($key) && isset($specValues[$index])) {
                    $specifications[$key] = $specValues[$index];
                }
            }
        }
        
        // Validation
        $errors = [];
        if (empty($sku)) $errors[] = 'SKU is required';
        if (empty($title)) $errors[] = 'Title is required';
        if ($price <= 0) $errors[] = 'Price must be greater than 0';
        
        if (empty($errors)) {
            try {
                if ($action === 'create') {
                    // Check if SKU exists
                    $existing = Database::fetchOne("SELECT id FROM products WHERE sku = ?", [$sku]);
                    if ($existing) {
                        $errors[] = 'SKU already exists';
                    } else {
                        Database::execute(
                            "INSERT INTO products (sku, title, description, price, stock, brand, category_id, car_model, specifications, status) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                            [
                                $sku, $title, $description, $price, $stock, $brand, $categoryId, $carModel,
                                !empty($specifications) ? json_encode($specifications) : null, $status
                            ]
                        );
                        
                        $productId = Database::lastInsertId();
                        
                        // Handle image upload
                        if (!empty($_FILES['images']['name'][0])) {
                            require_once __DIR__ . '/../includes/functions.php';
                            foreach ($_FILES['images']['name'] as $index => $filename) {
                                if (!empty($filename)) {
                                    $file = [
                                        'name' => $_FILES['images']['name'][$index],
                                        'type' => $_FILES['images']['type'][$index],
                                        'tmp_name' => $_FILES['images']['tmp_name'][$index],
                                        'error' => $_FILES['images']['error'][$index],
                                        'size' => $_FILES['images']['size'][$index]
                                    ];
                                    
                                    $upload = uploadProductImage($file, $productId);
                                    if ($upload['success']) {
                                        $isPrimary = $index === 0 ? 1 : 0;
                                        Database::execute(
                                            "INSERT INTO product_images (product_id, file_path, is_primary, display_order) 
                                             VALUES (?, ?, ?, ?)",
                                            [$productId, $upload['file_path'], $isPrimary, $index]
                                        );
                                    }
                                }
                            }
                        }
                        
                        logAudit('product_created', 'product', $productId, "Product created: $title");
                        setFlashMessage('success', 'Product created successfully');
                        redirect('/admin/products.php');
                    }
                } else {
                    Database::execute(
                        "UPDATE products SET sku = ?, title = ?, description = ?, price = ?, stock = ?, brand = ?, 
                         category_id = ?, car_model = ?, specifications = ?, status = ? 
                         WHERE id = ?",
                        [
                            $sku, $title, $description, $price, $stock, $brand, $categoryId, $carModel,
                            !empty($specifications) ? json_encode($specifications) : null, $status, $productId
                        ]
                    );
                    
                    logAudit('product_updated', 'product', $productId, "Product updated: $title");
                    setFlashMessage('success', 'Product updated successfully');
                    redirect('/admin/products.php?action=edit&id=' . $productId);
                }
            } catch (Exception $e) {
                setFlashMessage('error', 'Error saving product: ' . $e->getMessage());
            }
        } else {
            setFlashMessage('error', implode('<br>', $errors));
        }
    }
    
    if ($action === 'delete') {
        $product = Database::fetchOne("SELECT title FROM products WHERE id = ?", [$productId]);
        Database::execute("DELETE FROM products WHERE id = ?", [$productId]);
        logAudit('product_deleted', 'product', $productId, "Product deleted: " . ($product['title'] ?? ''));
        setFlashMessage('success', 'Product deleted successfully');
        redirect('/admin/products.php');
    }
}

// Get product for edit
$product = null;
$images = [];
$specifications = [];

if ($action === 'edit' && $productId) {
    $product = Database::fetchOne("SELECT * FROM products WHERE id = ?", [$productId]);
    if (!$product) {
        setFlashMessage('error', 'Product not found');
        redirect('/admin/products.php');
    }
    $images = Database::fetchAll("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC", [$productId]);
    if ($product['specifications']) {
        $specifications = json_decode($product['specifications'], true) ?: [];
    }
}

// Get product list
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = PRODUCTS_PER_PAGE;
$totalProducts = Database::fetchOne("SELECT COUNT(*) as count FROM products")['count'] ?? 0;
$totalPages = ceil($totalProducts / $perPage);
$offset = ($page - 1) * $perPage;

$products = Database::fetchAll(
    "SELECT p.*, c.name as category_name,
            (SELECT file_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY p.created_at DESC
     LIMIT ? OFFSET ?",
    [$perPage, $offset]
);

include __DIR__ . '/header.php';
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <h2><?php echo $action === 'create' ? 'Create Product' : 'Edit Product'; ?></h2>
    
    <form method="POST" action="/admin/products.php" enctype="multipart/form-data" class="mt-4">
        <?php echo CSRF::field(); ?>
        <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
        <?php if ($action === 'edit' && $productId): ?>
            <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-3">
                    <div class="card-header">Basic Information</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">SKU *</label>
                            <input type="text" name="sku" class="form-control" 
                                   value="<?php echo h($product['sku'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" 
                                   value="<?php echo h($product['title'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="5"><?php echo h($product['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Price *</label>
                                <input type="number" name="price" class="form-control" 
                                       value="<?php echo $product['price'] ?? ''; ?>" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Stock *</label>
                                <input type="number" name="stock" class="form-control" 
                                       value="<?php echo $product['stock'] ?? 0; ?>" min="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?php echo ($product['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($product['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-3">
                    <div class="card-header">Details</div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Brand</label>
                                <input type="text" name="brand" class="form-control" 
                                       value="<?php echo h($product['brand'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">None</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                                <?php echo ($product['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo h($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Car Model</label>
                            <input type="text" name="car_model" class="form-control" 
                                   value="<?php echo h($product['car_model'] ?? ''); ?>" 
                                   placeholder="e.g., Honda Civic">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Specifications</label>
                            <div id="specifications">
                                <?php if (!empty($specifications)): ?>
                                    <?php foreach ($specifications as $key => $value): ?>
                                        <div class="row mb-2 spec-row">
                                            <div class="col-md-5">
                                                <input type="text" name="spec_keys[]" class="form-control" 
                                                       value="<?php echo h($key); ?>" placeholder="Key">
                                            </div>
                                            <div class="col-md-5">
                                                <input type="text" name="spec_values[]" class="form-control" 
                                                       value="<?php echo h($value); ?>" placeholder="Value">
                                            </div>
                                            <div class="col-md-2">
                                                <button type="button" class="btn btn-sm btn-danger remove-spec">Remove</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-secondary mt-2" id="addSpec">Add Specification</button>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-3">
                    <div class="card-header">Images</div>
                    <div class="card-body">
                        <?php if ($action === 'edit' && !empty($images)): ?>
                            <div class="row mb-3">
                                <?php foreach ($images as $img): ?>
                                    <div class="col-md-3 mb-3">
                                        <img src="/uploads/<?php echo h($img['file_path']); ?>" 
                                             class="img-thumbnail" style="max-height: 150px;">
                                        <br>
                                        <?php if ($img['is_primary']): ?>
                                            <span class="badge bg-primary">Primary</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <label class="form-label">Upload Images</label>
                        <input type="file" name="images[]" class="form-control" multiple accept="image/*">
                        <small class="text-muted">Multiple images can be selected. First image will be primary.</small>
                    </div>
                </div>
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary">Save Product</button>
        <a href="/admin/products.php" class="btn btn-secondary">Cancel</a>
    </form>
    
    <script>
    document.getElementById('addSpec').addEventListener('click', function() {
        const div = document.createElement('div');
        div.className = 'row mb-2 spec-row';
        div.innerHTML = `
            <div class="col-md-5">
                <input type="text" name="spec_keys[]" class="form-control" placeholder="Key">
            </div>
            <div class="col-md-5">
                <input type="text" name="spec_values[]" class="form-control" placeholder="Value">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-sm btn-danger remove-spec">Remove</button>
            </div>
        `;
        document.getElementById('specifications').appendChild(div);
    });
    
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-spec')) {
            e.target.closest('.spec-row').remove();
        }
    });
    </script>
    
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Products</h2>
        <a href="/admin/products.php?action=create" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Product
        </a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>SKU</th>
                            <th>Title</th>
                            <th>Brand</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $prod): ?>
                            <tr>
                                <td>
                                    <?php if ($prod['image']): ?>
                                        <img src="/uploads/<?php echo h($prod['image']); ?>" 
                                             class="img-thumbnail" style="max-height: 50px;">
                                    <?php else: ?>
                                        <i class="bi bi-image text-muted"></i>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo h($prod['sku']); ?></td>
                                <td><?php echo h($prod['title']); ?></td>
                                <td><?php echo h($prod['brand']); ?></td>
                                <td><?php echo formatCurrency($prod['price']); ?></td>
                                <td>
                                    <span class="<?php echo $prod['stock'] < 10 ? 'text-danger' : ''; ?>">
                                        <?php echo $prod['stock']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $prod['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($prod['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/admin/products.php?action=edit&id=<?php echo $prod['id']; ?>" 
                                       class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="/admin/products.php" class="d-inline" 
                                          onsubmit="return confirm('Delete this product?')">
                                        <?php echo CSRF::field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <?php echo paginate($page, $totalPages, '/admin/products.php'); ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
