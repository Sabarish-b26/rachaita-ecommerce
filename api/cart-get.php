<?php
/**
 * API: Get Cart Data
 * GET — returns full cart with product details
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart-functions.php';

$cartData = getCartData();
jsonResponse($cartData);
