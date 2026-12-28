<?php
/**
 * API: Search Products
 * GET — ?q=search_term — returns matching products
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

if (mb_strlen($query) < 2) {
    jsonResponse(['products' => [], 'query' => $query]);
}

// Escape LIKE wildcards so "%" and "_" are matched literally
$likeQuery = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';

$products = null;

// Use FULLTEXT search if available, fall back to LIKE
$booleanQuery = trim(preg_replace('/[+\-><\(\)~*"@]/', ' ', $query));
if ($booleanQuery !== '') {
    try {
        $products = dbFetchAll(
            "SELECT p.id, p.name, p.slug, p.price, p.sale_price,
                    (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS image
             FROM products p
             WHERE p.is_active = 1 
             AND MATCH(p.name, p.short_description, p.fabric, p.occasion) AGAINST(? IN BOOLEAN MODE)
             ORDER BY MATCH(p.name, p.short_description, p.fabric, p.occasion) AGAINST(? IN BOOLEAN MODE) DESC
             LIMIT 10",
            [$booleanQuery . '*', $booleanQuery . '*']
        );
    } catch (\PDOException $e) {
        $products = null; // Fall through to LIKE search
    }
}

if ($products === null) {
    // Fallback to LIKE if FULLTEXT is unavailable
    $products = dbFetchAll(
        "SELECT p.id, p.name, p.slug, p.price, p.sale_price,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS image
         FROM products p
         WHERE p.is_active = 1 AND (p.name LIKE ? OR p.short_description LIKE ?)
         ORDER BY p.name ASC
         LIMIT 10",
        [$likeQuery, $likeQuery]
    );
}

// Format prices for display
foreach ($products as &$p) {
    $price = $p['sale_price'] ?: $p['price'];
    $p['price_formatted'] = formatPrice($price);
}
unset($p);

jsonResponse(['products' => $products, 'query' => $query]);
