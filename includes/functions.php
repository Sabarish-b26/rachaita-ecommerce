<?php
/**
 * Rachaita E-Commerce — Helper Functions
 *
 * Output escaping, slug generation, price formatting, image processing,
 * WhatsApp URL builder, and general utilities.
 */

require_once __DIR__ . '/config.php';

// ──────────────────────────────────────────────────────────────
// Output Security
// ──────────────────────────────────────────────────────────────

/**
 * Escape output for safe HTML rendering (XSS prevention).
 * ALL dynamic output MUST go through this function.
 *
 * @param mixed $value Value to escape
 * @return string Escaped string
 */
function e($value): string
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ──────────────────────────────────────────────────────────────
// URL / Slug Helpers
// ──────────────────────────────────────────────────────────────

/**
 * Generate a URL-friendly slug from a string.
 *
 * @param string $text Input text
 * @return string URL-safe slug
 */
function generateSlug(string $text): string
{
    $text = mb_strtolower(trim($text));
    // Replace non-alphanumeric with hyphens
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text);
    // Remove leading/trailing hyphens
    $text = trim($text, '-');
    // Collapse multiple hyphens
    $text = preg_replace('/-+/', '-', $text);
    return $text;
}

/**
 * Ensure a slug is unique in a table by appending a number if needed.
 *
 * @param string   $slug      Base slug
 * @param string   $table     Table name (categories or products)
 * @param int|null $excludeId ID to exclude (for updates)
 * @return string Unique slug
 */
function uniqueSlug(string $slug, string $table, ?int $excludeId = null): string
{
    $allowedTables = ['categories', 'products'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Invalid table for slug check');
    }

    $baseSlug = $slug;
    $counter = 1;
    $sql = "SELECT COUNT(*) as cnt FROM `{$table}` WHERE slug = ?";
    $params = [$slug];

    if ($excludeId !== null) {
        $sql .= ' AND id != ?';
        $params[] = $excludeId;
    }

    while (true) {
        $row = dbFetchOne($sql, $params);
        if (!$row || $row['cnt'] == 0) {
            break;
        }
        $slug = $baseSlug . '-' . $counter;
        $params[0] = $slug;
        $counter++;
    }

    return $slug;
}

/**
 * Build the full URL for a page.
 *
 * @param string $path Relative path (e.g., 'shop.php?category=sarees')
 * @return string Full URL
 */
function siteUrl(string $path = ''): string
{
    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}

// ──────────────────────────────────────────────────────────────
// Price & Currency
// ──────────────────────────────────────────────────────────────

/**
 * Format a price with the Indian Rupee symbol.
 *
 * @param float|string $amount
 * @param bool         $showDecimals Show .00 for whole numbers
 * @return string Formatted price (e.g., "₹2,499" or "₹2,499.50")
 */
function formatPrice($amount, bool $showDecimals = false): string
{
    $amount = (float) $amount;

    if (!$showDecimals && $amount == floor($amount)) {
        // Indian numbering system for whole numbers
        return '₹' . indianNumberFormat($amount);
    }

    return '₹' . indianNumberFormat($amount, 2);
}

/**
 * Format number in Indian numbering system (1,00,000 not 100,000).
 *
 * @param float $number
 * @param int   $decimals
 * @return string
 */
function indianNumberFormat(float $number, int $decimals = 0): string
{
    $decimals = max(0, $decimals);
    // Round first so carries (e.g. 1.999 -> 2.00) are handled correctly
    $number = round($number, $decimals);
    $negative = $number < 0;
    $number = abs($number);

    $formatted = number_format($number, $decimals, '.', '');
    $parts = explode('.', $formatted);
    $intPart = $parts[0];
    $decimalPart = isset($parts[1]) ? '.' . $parts[1] : '';

    $len = strlen($intPart);
    if ($len <= 3) {
        return ($negative ? '-' : '') . $intPart . $decimalPart;
    }

    // Last 3 digits
    $result = substr($intPart, -3);
    $remaining = substr($intPart, 0, -3);

    // Group remaining in pairs
    while (strlen($remaining) > 2) {
        $result = substr($remaining, -2) . ',' . $result;
        $remaining = substr($remaining, 0, -2);
    }
    if (strlen($remaining) > 0) {
        $result = $remaining . ',' . $result;
    }

    return ($negative ? '-' : '') . $result . $decimalPart;
}

/**
 * Calculate discount percentage.
 *
 * @param float $originalPrice
 * @param float $salePrice
 * @return int Percentage off (e.g., 30)
 */
function discountPercent(float $originalPrice, float $salePrice): int
{
    if ($originalPrice <= 0 || $salePrice >= $originalPrice) {
        return 0;
    }
    return (int) round((($originalPrice - $salePrice) / $originalPrice) * 100);
}

// ──────────────────────────────────────────────────────────────
// Image Processing
// ──────────────────────────────────────────────────────────────

/**
 * Resize and re-encode an image (strips malicious payloads).
 * Uses GD library (available on ProFreeHost).
 *
 * @param string $sourcePath  Path to uploaded file
 * @param string $destPath    Where to save processed image
 * @param int    $maxWidth    Maximum width (height auto-calculated)
 * @param int    $quality     JPEG quality (0-100)
 * @return bool Success
 */
function resizeImage(
    string $sourcePath,
    string $destPath,
    int $maxWidth = MAX_IMAGE_WIDTH,
    int $quality = MAX_IMAGE_QUALITY
): bool {
    $imageInfo = @getimagesize($sourcePath);
    if ($imageInfo === false) {
        return false;
    }

    [$origWidth, $origHeight, $type] = $imageInfo;

    // Create source image based on type
    switch ($type) {
        case IMAGETYPE_JPEG:
            $source = @imagecreatefromjpeg($sourcePath);
            break;
        case IMAGETYPE_PNG:
            $source = @imagecreatefrompng($sourcePath);
            break;
        case IMAGETYPE_WEBP:
            $source = @imagecreatefromwebp($sourcePath);
            break;
        default:
            return false;
    }

    if (!$source) {
        return false;
    }

    // Calculate new dimensions
    if ($origWidth > $maxWidth) {
        $ratio = $maxWidth / $origWidth;
        $newWidth = $maxWidth;
        $newHeight = (int) round($origHeight * $ratio);
    } else {
        $newWidth = $origWidth;
        $newHeight = $origHeight;
    }

    // Create resized image
    $dest = imagecreatetruecolor($newWidth, $newHeight);

    // Preserve transparency for PNG/WebP
    if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_WEBP) {
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        $transparent = imagecolorallocatealpha($dest, 0, 0, 0, 127);
        imagefilledrectangle($dest, 0, 0, $newWidth, $newHeight, $transparent);
    }

    imagecopyresampled(
        $dest, $source,
        0, 0, 0, 0,
        $newWidth, $newHeight,
        $origWidth, $origHeight
    );

    // Save as JPEG (strips any malicious payload by re-encoding)
    $ext = strtolower(pathinfo($destPath, PATHINFO_EXTENSION));
    $result = false;

    switch ($ext) {
        case 'jpg':
        case 'jpeg':
            $result = imagejpeg($dest, $destPath, $quality);
            break;
        case 'png':
            $result = imagepng($dest, $destPath, 8); // Compression 0-9
            break;
        case 'webp':
            $result = imagewebp($dest, $destPath, $quality);
            break;
    }

    imagedestroy($source);
    imagedestroy($dest);

    return $result;
}

/**
 * Process and save an uploaded product image.
 *
 * @param array  $file     $_FILES entry
 * @param string $destDir  Destination directory
 * @return array ['success' => bool, 'filename' => string|null, 'error' => string|null]
 */
function processProductImage(array $file, string $destDir = ''): array
{
    if (empty($destDir)) {
        $destDir = UPLOAD_DIR;
    }

    // Ensure upload directory exists
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    // Generate unique filename (UUID-based, no user input)
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = rtrim($destDir, '/') . '/' . $filename;

    // Resize + re-encode (strips malicious payloads)
    if (!resizeImage($file['tmp_name'], $destPath)) {
        return ['success' => false, 'filename' => null, 'error' => 'Failed to process image.'];
    }

    return ['success' => true, 'filename' => $filename, 'error' => null];
}

// ──────────────────────────────────────────────────────────────
// WhatsApp
// ──────────────────────────────────────────────────────────────

/**
 * Build a WhatsApp URL with pre-filled message.
 *
 * @param string $message Message text
 * @param string $number  Phone number (default from config)
 * @return string WhatsApp URL
 */
function buildWhatsAppUrl(string $message, string $number = ''): string
{
    if (empty($number)) {
        $number = WHATSAPP_NUMBER;
    }
    return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
}

// ──────────────────────────────────────────────────────────────
// Date / Time
// ──────────────────────────────────────────────────────────────

/**
 * Convert a timestamp to a human-readable "time ago" string.
 *
 * @param string $datetime MySQL datetime string
 * @return string e.g., "2 hours ago", "3 days ago"
 */
function timeAgo(string $datetime): string
{
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $mins = (int) floor($diff / 60);
        return $mins . ' min' . ($mins > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 86400) {
        $hours = (int) floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 2592000) {
        $days = (int) floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    }

    return date('d M Y', $time);
}

// ──────────────────────────────────────────────────────────────
// Category Helpers
// ──────────────────────────────────────────────────────────────

/**
 * Get all active categories organized in a tree structure.
 *
 * @return array Nested category tree
 */
function getCategoryTree(): array
{
    $all = dbFetchAll(
        'SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC'
    );

    // Build tree
    $tree = [];
    $map = [];

    foreach ($all as $cat) {
        $cat['children'] = [];
        $map[(int) $cat['id']] = $cat;
    }

    foreach ($map as $id => &$cat) {
        $parentId = $cat['parent_id'] ? (int) $cat['parent_id'] : 0;

        // Guard against self-parenting / cyclic parent chains
        $isCyclic = false;
        if ($parentId !== 0 && isset($map[$parentId])) {
            $walk = $parentId;
            $steps = 0;
            while ($walk && isset($map[$walk]) && $steps < 100) {
                if ($walk === $id) {
                    $isCyclic = true;
                    break;
                }
                $walk = $map[$walk]['parent_id'] ? (int) $map[$walk]['parent_id'] : 0;
                $steps++;
            }
        }

        if ($parentId !== 0 && isset($map[$parentId]) && !$isCyclic) {
            $map[$parentId]['children'][] = &$cat;
        } else {
            $tree[] = &$cat;
        }
    }
    unset($cat);

    return $tree;
}

/**
 * Get breadcrumb trail for a category.
 *
 * @param int $categoryId
 * @return array Array of ['name' => ..., 'slug' => ...]
 */
function getCategoryBreadcrumbs(int $categoryId): array
{
    $breadcrumbs = [];
    $current = $categoryId;
    $limit = 10; // Prevent infinite loops

    while ($current && $limit-- > 0) {
        $cat = dbFetchOne('SELECT id, name, slug, parent_id FROM categories WHERE id = ?', [$current]);
        if (!$cat) break;
        array_unshift($breadcrumbs, $cat);
        $current = $cat['parent_id'];
    }

    return $breadcrumbs;
}

// ──────────────────────────────────────────────────────────────
// Product Helpers
// ──────────────────────────────────────────────────────────────

/**
 * Get the primary image for a product.
 *
 * @param int $productId
 * @return string|null Image path or null
 */
function getProductPrimaryImage(int $productId): ?string
{
    $img = dbFetchOne(
        'SELECT image_path FROM product_images 
         WHERE product_id = ? 
         ORDER BY is_primary DESC, sort_order ASC 
         LIMIT 1',
        [$productId]
    );
    return $img ? $img['image_path'] : null;
}

/**
 * Get all images for a product.
 *
 * @param int $productId
 * @return array
 */
function getProductImages(int $productId): array
{
    return dbFetchAll(
        'SELECT * FROM product_images 
         WHERE product_id = ? 
         ORDER BY is_primary DESC, sort_order ASC',
        [$productId]
    );
}

/**
 * Decode JSON sizes/colors string from product.
 *
 * @param string|null $jsonStr JSON string like '["S","M","L"]'
 * @return array
 */
function decodeProductOptions(?string $jsonStr): array
{
    if (empty($jsonStr)) {
        return [];
    }
    $decoded = json_decode($jsonStr, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Truncate text to a specified length, adding ellipsis.
 *
 * @param string $text
 * @param int    $length
 * @return string
 */
function truncate(string $text, int $length = 100): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . '…';
}
