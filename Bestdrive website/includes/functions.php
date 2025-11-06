<?php
/**
 * Utility Functions
 * Common helper functions used throughout the application
 */

/**
 * Sanitize output
 */
function h($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate URL (handles subdirectories)
 */
function url($path = '') {
    $baseUrl = rtrim(SITE_URL, '/');
    $path = ltrim($path, '/');
    return $baseUrl . ($path ? '/' . $path : '');
}

/**
 * Sanitize input
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '$' . number_format((float)$amount, 2);
}

/**
 * Format date
 */
function formatDate($date, $format = 'M d, Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

/**
 * Format datetime
 */
function formatDateTime($datetime, $format = 'M d, Y g:i A') {
    if (empty($datetime)) return '';
    return date($format, strtotime($datetime));
}

/**
 * Generate unique order number
 */
function generateOrderNumber() {
    return 'BD-' . strtoupper(uniqid());
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Redirect to URL
 */
function redirect($url) {
    // Handle absolute paths by converting to full URL
    if (substr($url, 0, 1) === '/' && substr($url, 0, 4) !== 'http') {
        $url = url(ltrim($url, '/'));
    }
    header("Location: $url");
    exit;
}

/**
 * Set flash message
 */
function setFlashMessage($type, $message) {
    // Ensure session is started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    // Ensure session is started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $type = $_SESSION['flash_type'] ?? null;
    $message = $_SESSION['flash_message'] ?? null;
    
    if ($type && $message) {
        unset($_SESSION['flash_type'], $_SESSION['flash_message']);
        return ['type' => $type, 'message' => $message];
    }
    
    return null;
}

/**
 * Display flash message (helper function)
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if ($flash) {
        $alertClass = $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : 'info');
        $icon = $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'exclamation-triangle' : 'info-circle');
        echo '<div class="alert alert-' . $alertClass . ' alert-dismissible fade show" role="alert">';
        echo '<i class="bi bi-' . $icon . '"></i> ';
        echo h($flash['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}

/**
 * Generate pagination
 */
function paginate($currentPage, $totalPages, $baseUrl, $queryParams = []) {
    if ($totalPages <= 1) return '';
    
    // Parse base URL to handle existing query strings
    $urlParts = parse_url($baseUrl);
    $path = $urlParts['path'] ?? $baseUrl;
    $existingQuery = [];
    if (isset($urlParts['query'])) {
        parse_str($urlParts['query'], $existingQuery);
    }
    
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous button
    $prevPage = $currentPage - 1;
    $prevDisabled = $prevPage < 1 ? 'disabled' : '';
    $prevQuery = http_build_query(array_merge($existingQuery, $queryParams, ['page' => $prevPage]));
    $prevHref = $prevDisabled ? '#' : $path . ($prevQuery ? '?' . $prevQuery : '');
    $html .= "<li class='page-item $prevDisabled'><a class='page-link' href='$prevHref'>Previous</a></li>";
    
    // Page numbers
    $startPage = max(1, $currentPage - 2);
    $endPage = min($totalPages, $currentPage + 2);
    
    if ($startPage > 1) {
        $query = http_build_query(array_merge($existingQuery, $queryParams, ['page' => 1]));
        $html .= "<li class='page-item'><a class='page-link' href='$path?$query'>1</a></li>";
        if ($startPage > 2) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
    }
    
    for ($i = $startPage; $i <= $endPage; $i++) {
        $active = $i == $currentPage ? 'active' : '';
        $query = http_build_query(array_merge($existingQuery, $queryParams, ['page' => $i]));
        $html .= "<li class='page-item $active'><a class='page-link' href='$path?$query'>$i</a></li>";
    }
    
    if ($endPage < $totalPages) {
        if ($endPage < $totalPages - 1) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
        $query = http_build_query(array_merge($existingQuery, $queryParams, ['page' => $totalPages]));
        $html .= "<li class='page-item'><a class='page-link' href='$path?$query'>$totalPages</a></li>";
    }
    
    // Next button
    $nextPage = $currentPage + 1;
    $nextDisabled = $nextPage > $totalPages ? 'disabled' : '';
    $nextQuery = http_build_query(array_merge($existingQuery, $queryParams, ['page' => $nextPage]));
    $nextHref = $nextDisabled ? '#' : $path . ($nextQuery ? '?' . $nextQuery : '');
    $html .= "<li class='page-item $nextDisabled'><a class='page-link' href='$nextHref'>Next</a></li>";
    
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Log admin action for audit
 */
function logAudit($action, $entityType = null, $entityId = null, $details = null) {
    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/db.php';
    
    if (!Auth::isAdmin()) return false;
    
    $adminId = Auth::getUserId();
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    
    Database::execute(
        "INSERT INTO audit_logs (admin_user_id, action, entity_type, entity_id, details, ip_address) 
         VALUES (?, ?, ?, ?, ?, ?)",
        [$adminId, $action, $entityType, $entityId, $details, $ipAddress]
    );
    
    return true;
}

/**
 * Validate file upload
 */
function validateImageUpload($file) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload error';
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = 'File size exceeds maximum allowed (' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB)';
    }
    
    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        $errors[] = 'Invalid file type. Allowed types: JPG, PNG, GIF, WEBP';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'mime_type' => $mimeType
    ];
}

/**
 * Upload product image
 */
function uploadProductImage($file, $productId) {
    $validation = validateImageUpload($file);
    
    if (!$validation['valid']) {
        return ['success' => false, 'errors' => $validation['errors']];
    }
    
    // Create upload directory if it doesn't exist
    if (!file_exists(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'product_' . $productId . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filepath = UPLOAD_PATH . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => false, 'errors' => ['Failed to save uploaded file']];
    }
    
    // Store relative path in database
    $relativePath = 'products/' . $filename;
    
    return [
        'success' => true,
        'file_path' => $relativePath,
        'filename' => $filename
    ];
}
