<?php
/**
 * API: Remove Cart Item
 * POST — expects JSON: { key }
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

if (empty($key)) {
    jsonResponse(['error' => 'Invalid item', 'csrf_token' => generateCsrfToken()], 400);
}

$result = removeCartItem($key);
$result['csrf_token'] = generateCsrfToken();
$result['cart'] = getCartData();

jsonResponse($result);
