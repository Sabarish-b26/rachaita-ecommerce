<?php
/**
 * Admin API: Delete Product
 * POST — expects JSON: { id }
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

// Full auth: session timeout + fingerprint validation (not just session existence check)
requireAdminAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

requireCsrf();

$input = json_decode(file_get_contents('php://input'), true);
$id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT);

if (!$id) {
    jsonResponse(['error' => 'Invalid product ID'], 400);
}

// Delete images from filesystem
$images = dbFetchAll('SELECT image_path FROM product_images WHERE product_id = ?', [$id]);
foreach ($images as $img) {
    $filePath = __DIR__ . '/../../uploads/products/' . $img['image_path'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
}

// Delete from DB
dbExecute('DELETE FROM product_images WHERE product_id = ?', [$id]);
dbExecute('DELETE FROM products WHERE id = ?', [$id]);

jsonResponse(['success' => true, 'csrf_token' => generateCsrfToken()]);
