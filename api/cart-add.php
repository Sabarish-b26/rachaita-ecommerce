<?php
/**
 * API: Add to Cart
 * POST — expects JSON: { product_id, quantity, size, color }
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart-functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// CSRF check
requireCsrf();

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    jsonResponse(['error' => 'Invalid request data', 'csrf_token' => generateCsrfToken()], 400);
}

$productId = filter_var($input['product_id'] ?? 0, FILTER_VALIDATE_INT);
$quantity = filter_var($input['quantity'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
$size = is_string($input['size'] ?? null) ? trim($input['size']) : '';
$color = is_string($input['color'] ?? null) ? trim($input['color']) : '';

if (!$productId) {
    jsonResponse(['error' => 'Invalid product', 'csrf_token' => generateCsrfToken()], 400);
}

$result = addToCart($productId, $quantity, $size, $color);

if ($result['success']) {
    $result['csrf_token'] = generateCsrfToken();
    jsonResponse($result);
} else {
    $result['csrf_token'] = generateCsrfToken();
    jsonResponse($result, 400);
}
