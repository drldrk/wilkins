<?php
/**
 * Shopping Cart Management
 * Handles cart operations for both logged-in users and guests
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

class Cart {
    /**
     * Get or create cart for current user/session
     */
    private static function getCartId() {
        Auth::startSession();
        
        $cartId = null;
        
        if (Auth::isLoggedIn()) {
            // Get user's cart
            $cart = Database::fetchOne(
                "SELECT id FROM carts WHERE user_id = ? ORDER BY created_at DESC LIMIT 1",
                [Auth::getUserId()]
            );
            
            if ($cart) {
                $cartId = $cart['id'];
            } else {
                // Create new cart for user
                Database::execute(
                    "INSERT INTO carts (user_id) VALUES (?)",
                    [Auth::getUserId()]
                );
                $cartId = Database::lastInsertId();
            }
        } else {
            // Get or create session cart
            $sessionId = session_id();
            $cart = Database::fetchOne(
                "SELECT id FROM carts WHERE session_id = ? ORDER BY created_at DESC LIMIT 1",
                [$sessionId]
            );
            
            if ($cart) {
                $cartId = $cart['id'];
            } else {
                Database::execute(
                    "INSERT INTO carts (session_id) VALUES (?)",
                    [$sessionId]
                );
                $cartId = Database::lastInsertId();
            }
        }
        
        return $cartId;
    }
    
    /**
     * Add product to cart
     */
    public static function add($productId, $qty = 1) {
        try {
            $cartId = self::getCartId();
            
            if (!$cartId) {
                return false;
            }
            
            // Get product with stock check
            $product = Database::fetchOne(
                "SELECT id, price, stock FROM products WHERE id = ? AND status = 'active'",
                [$productId]
            );
            
            if (!$product) {
                return false;
            }
            
            // Check if product already in cart
            $existing = Database::fetchOne(
                "SELECT id, qty FROM cart_items WHERE cart_id = ? AND product_id = ?",
                [$cartId, $productId]
            );
            
            if ($existing) {
                // Update quantity - check stock availability
                $newQty = $existing['qty'] + $qty;
                if ($newQty > $product['stock']) {
                    $newQty = $product['stock'];
                }
                if ($newQty < 1) {
                    return false;
                }
                Database::execute(
                    "UPDATE cart_items SET qty = ? WHERE id = ?",
                    [$newQty, $existing['id']]
                );
            } else {
                // Validate quantity doesn't exceed stock
                if ($qty > $product['stock']) {
                    $qty = $product['stock'];
                }
                if ($qty < 1) {
                    return false;
                }
                
                // Add new item
                Database::execute(
                    "INSERT INTO cart_items (cart_id, product_id, qty, price) VALUES (?, ?, ?, ?)",
                    [$cartId, $productId, $qty, $product['price']]
                );
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Cart::add error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update cart item quantity
     */
    public static function update($itemId, $qty) {
        try {
            if ($qty <= 0) {
                return self::remove($itemId);
            }
            
            // Get item and check stock
            $item = Database::fetchOne(
                "SELECT ci.*, p.stock 
                 FROM cart_items ci 
                 JOIN products p ON ci.product_id = p.id 
                 WHERE ci.id = ?",
                [$itemId]
            );
            
            if (!$item) {
                return false;
            }
            
            // Validate stock
            if ($qty > $item['stock']) {
                $qty = $item['stock'];
            }
            
            Database::execute(
                "UPDATE cart_items SET qty = ? WHERE id = ?",
                [$qty, $itemId]
            );
            
            return true;
        } catch (Exception $e) {
            error_log("Cart::update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Remove item from cart
     */
    public static function remove($itemId) {
        try {
            // Verify item exists and belongs to user's cart
            $cartId = self::getCartId();
            $item = Database::fetchOne(
                "SELECT id FROM cart_items WHERE id = ? AND cart_id = ?",
                [$itemId, $cartId]
            );
            
            if (!$item) {
                return false;
            }
            
            Database::execute(
                "DELETE FROM cart_items WHERE id = ?",
                [$itemId]
            );
            
            return true;
        } catch (Exception $e) {
            error_log("Cart::remove error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get cart items with product details
     */
    public static function getItems() {
        $cartId = self::getCartId();
        
        return Database::fetchAll(
            "SELECT 
                ci.id,
                ci.product_id,
                ci.qty,
                ci.price,
                p.sku,
                p.title,
                p.stock,
                (SELECT file_path FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.cart_id = ?
            ORDER BY ci.created_at DESC",
            [$cartId]
        );
    }
    
    /**
     * Get cart totals
     */
    public static function getTotals() {
        $items = self::getItems();
        
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }
        
        // Get shipping cost from settings
        $freeShippingThreshold = 100.00; // Default
        $shippingCost = 10.00; // Default
        
        $settings = Database::fetchAll("SELECT `key`, `value` FROM settings WHERE `key` IN ('free_shipping_threshold', 'shipping_cost')");
        foreach ($settings as $setting) {
            if ($setting['key'] === 'free_shipping_threshold') {
                $freeShippingThreshold = (float)$setting['value'];
            }
            if ($setting['key'] === 'shipping_cost') {
                $shippingCost = (float)$setting['value'];
            }
        }
        
        $shipping = ($subtotal >= $freeShippingThreshold) ? 0 : $shippingCost;
        $total = $subtotal + $shipping;
        
        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $total,
            'item_count' => count($items),
            'free_shipping_threshold' => $freeShippingThreshold
        ];
    }
    
    /**
     * Clear cart
     */
    public static function clear() {
        $cartId = self::getCartId();
        Database::execute("DELETE FROM cart_items WHERE cart_id = ?", [$cartId]);
        return true;
    }
    
    /**
     * Get cart item count
     */
    public static function getItemCount() {
        $items = self::getItems();
        $count = 0;
        foreach ($items as $item) {
            $count += $item['qty'];
        }
        return $count;
    }
}
