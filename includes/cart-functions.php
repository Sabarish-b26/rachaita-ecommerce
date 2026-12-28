<?php
/**
 * Rachaita E-Commerce — Cart Functions
 *
 * Session-based cart management. Prices NEVER stored in session —
 * always fetched from DB to prevent client-side tampering.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/**
 * Generate a unique cart key for a product + size + color combination.
 */
function cartKey(int $productId, string $size = '', string $color = ''): string
{
    return md5($productId . '_' . strtolower(trim($size)) . '_' . strtolower(trim($color)));
}

/**
 * Add a product to the cart.
 */
function addToCart(int $productId, int $quantity = 1, string $size = '', string $color = ''): array
{
    // Validate product exists and is active
    $product = dbFetchOne(
        'SELECT id, name, stock_quantity, sizes, colors FROM products WHERE id = ? AND is_active = 1',
        [$productId]
    );
    if (!$product) {
        return ['success' => false, 'error' => 'Product not found.'];
    }

    // Block if out of stock
    if ((int) $product['stock_quantity'] <= 0) {
        return ['success' => false, 'error' => 'This product is currently out of stock.'];
    }

    // Validate variant selections against the product's configured options
    $size = trim($size);
    $color = trim($color);
    $allowedSizes = decodeProductOptions($product['sizes']);
    $allowedColors = decodeProductOptions($product['colors']);

    if (!empty($allowedSizes)) {
        if ($size !== '' && !in_array($size, $allowedSizes, true)) {
            return ['success' => false, 'error' => 'Please select a valid size.'];
        }
    } else {
        $size = '';
    }

    if (!empty($allowedColors)) {
        if ($color !== '' && !in_array($color, $allowedColors, true)) {
            return ['success' => false, 'error' => 'Please select a valid color.'];
        }
    } else {
        $color = '';
    }

    // Cap quantity at min(10, available stock)
    $maxQty = min(10, (int) $product['stock_quantity']);
    $quantity = max(1, min($maxQty, $quantity));

    $key = cartKey($productId, $size, $color);

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$key])) {
        // Update quantity (capped at available stock and 10)
        $newQty = min($maxQty, $_SESSION['cart'][$key]['quantity'] + $quantity);
        $_SESSION['cart'][$key]['quantity'] = $newQty;
    } else {
        $_SESSION['cart'][$key] = [
            'product_id' => $productId,
            'quantity'   => $quantity,
            'size'       => $size,
            'color'      => $color,
            'added_at'   => time(),
        ];
    }

    return [
        'success'     => true,
        'message'     => $product['name'] . ' added to cart!',
        'total_items'  => getCartTotalItems(),
    ];
}

/**
 * Update quantity for a cart item.
 */
function updateCartItem(string $key, int $quantity): array
{
    if (!isset($_SESSION['cart'][$key])) {
        return ['success' => false, 'error' => 'Item not in cart.'];
    }

    if ($quantity <= 0) {
        return removeCartItem($key);
    }

    // Respect current stock / availability
    $productId = (int) ($_SESSION['cart'][$key]['product_id'] ?? 0);
    $product = dbFetchOne('SELECT stock_quantity, is_active FROM products WHERE id = ?', [$productId]);
    if (!$product || !(int) $product['is_active'] || (int) $product['stock_quantity'] <= 0) {
        unset($_SESSION['cart'][$key]);
        return [
            'success'     => false,
            'error'       => 'This product is no longer available.',
            'removed'     => true,
            'total_items' => getCartTotalItems(),
        ];
    }

    $maxQty = min(10, (int) $product['stock_quantity']);
    $_SESSION['cart'][$key]['quantity'] = min($maxQty, max(1, $quantity));

    return ['success' => true, 'total_items' => getCartTotalItems()];
}

/**
 * Remove an item from the cart.
 */
function removeCartItem(string $key): array
{
    unset($_SESSION['cart'][$key]);

    return ['success' => true, 'total_items' => getCartTotalItems()];
}

/**
 * Get full cart data with product details (prices from DB).
 */
function getCartData(): array
{
    if (empty($_SESSION['cart'])) {
        return ['items' => [], 'total' => 0, 'total_formatted' => formatPrice(0), 'total_items' => 0];
    }

    $items = [];
    $total = 0;
    $totalItems = 0;

    // Fetch all cart products in a single query (avoids N+1)
    $productIds = [];
    foreach ($_SESSION['cart'] as $cartItem) {
        $productIds[] = (int) $cartItem['product_id'];
    }
    $productIds = array_values(array_unique($productIds));

    $productMap = [];
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $rows = dbFetchAll(
            "SELECT p.*, 
                    (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
             FROM products p 
             WHERE p.id IN ($placeholders) AND p.is_active = 1",
            $productIds
        );
        foreach ($rows as $row) {
            $productMap[(int) $row['id']] = $row;
        }
    }

    foreach ($_SESSION['cart'] as $key => $cartItem) {
        $product = $productMap[(int) $cartItem['product_id']] ?? null;

        if (!$product) {
            // Product no longer available — remove from cart
            unset($_SESSION['cart'][$key]);
            continue;
        }

        $price = $product['sale_price'] ?: $product['price'];
        $lineTotal = $price * $cartItem['quantity'];
        $total += $lineTotal;
        $totalItems += $cartItem['quantity'];

        $items[] = [
            'key'             => $key,
            'product_id'      => (int) $product['id'],
            'name'            => $product['name'],
            'slug'            => $product['slug'],
            'price'           => (float) $price,
            'price_formatted' => formatPrice($price),
            'original_price'  => (float) $product['price'],
            'quantity'        => $cartItem['quantity'],
            'size'            => $cartItem['size'],
            'color'           => $cartItem['color'],
            'line_total'      => $lineTotal,
            'line_formatted'  => formatPrice($lineTotal),
            'image'           => $product['primary_image'],
            'stock'           => (int) $product['stock_quantity'],
        ];
    }

    return [
        'items'           => $items,
        'total'           => $total,
        'total_formatted' => formatPrice($total),
        'total_items'     => $totalItems,
    ];
}

/**
 * Get total item count in cart.
 */
function getCartTotalItems(): int
{
    if (empty($_SESSION['cart'])) return 0;
    return array_sum(array_column($_SESSION['cart'], 'quantity'));
}

/**
 * Build WhatsApp order message from cart.
 */
function buildCartWhatsAppMessage(): string
{
    $cartData = getCartData();
    if (empty($cartData['items'])) return '';

    // Use PHP unicode escapes to avoid file encoding issues
    $cartEmoji = "🛒";
    $prayEmoji = "🙏";
    $packageEmoji = "📦";
    
    $rupee = "₹";

    $lines = ["{$cartEmoji} *New Order from Rachaita Website*\n"];
    $lineNum = 1;

    foreach ($cartData['items'] as $item) {
        $price = str_replace('₹', $rupee, $item['price_formatted']);
        $lineTotal = str_replace('₹', $rupee, $item['line_formatted']);
        
        $line = "{$packageEmoji} {$lineNum}. *{$item['name']}*";
        if ($item['size']) $line .= " | Size: {$item['size']}";
        if ($item['color']) $line .= " | Color: {$item['color']}";
        $line .= "\n   Qty: {$item['quantity']} x {$price} = {$lineTotal}";
        $lines[] = $line;
        $lineNum++;
    }

    $total = str_replace('₹', $rupee, $cartData['total_formatted']);
    $lines[] = "\n*Total: {$total}*";
    $lines[] = "\nPlease confirm this order. Thank you! {$prayEmoji}";

    return implode("\n", $lines);
}

/**
 * Clear the cart.
 */
function clearCart(): void
{
    $_SESSION['cart'] = [];
}
