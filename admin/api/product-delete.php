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
if (!is_array($input)) {
    jsonResponse(['error' => 'Invalid request data', 'csrf_token' => generateCsrfToken()], 400);
}
$id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT);

if (!$id) {
    jsonResponse(['error' => 'Invalid product ID', 'csrf_token' => generateCsrfToken()], 400);
}

// Delete images from filesystem (basename() prevents path traversal)
$images = dbFetchAll('SELECT image_path FROM product_images WHERE product_id = ?', [$id]);
foreach ($images as $img) {
    if (empty($img['image_path']) || !is_string($img['image_path'])) {
        continue;
    }
    $filePath = __DIR__ . '/../../uploads/products/' . basename($img['image_path']);
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}

// Delete from DB
dbExecute('DELETE FROM product_images WHERE product_id = ?', [$id]);
dbExecute('DELETE FROM products WHERE id = ?', [$id]);

jsonResponse(['success' => true, 'csrf_token' => generateCsrfToken()]);
