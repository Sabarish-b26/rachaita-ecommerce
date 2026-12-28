<?php
/**
 * API: Update Cart Item Quantity
 * POST — expects JSON: { key, quantity }
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart-functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

requireCsrf();

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    jsonResponse(['error' => 'Invalid request data', 'csrf_token' => generateCsrfToken()], 400);
}

$key = is_string($input['key'] ?? null) ? trim($input['key']) : '';
$quantity = filter_var($input['quantity'] ?? 1, FILTER_VALIDATE_INT);

if (empty($key) || $quantity === false) {
    jsonResponse(['error' => 'Invalid data', 'csrf_token' => generateCsrfToken()], 400);
}

$result = updateCartItem($key, $quantity);
$result['csrf_token'] = generateCsrfToken();
$result['cart'] = getCartData();

if (empty($result['success'])) {
    jsonResponse($result, !empty($result['removed']) ? 400 : 404);
}

jsonResponse($result);
