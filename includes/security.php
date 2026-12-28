<?php
/**
 * Rachaita E-Commerce — Security Functions
 *
 * CSRF protection, input validation, rate limiting, session hardening.
 * Applied skills: cc-skill-security-review, auth-implementation-patterns
 */

require_once __DIR__ . '/config.php';

// ──────────────────────────────────────────────────────────────
// CSRF Token Management
// ──────────────────────────────────────────────────────────────

/**
 * Generate (or return the existing) CSRF token and store it in the session.
 * A stable per-session token avoids breaking concurrent AJAX requests and
 * multiple open tabs (single-use tokens caused spurious 403s).
 * Pass $rotate = true on login/logout to invalidate the previous token.
 *
 * @param bool $rotate Force a brand-new token
 * @return string The CSRF token
 */
function generateCsrfToken(bool $rotate = false): string
{
    if ($rotate || empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify a submitted CSRF token against the session token.
 * Timing-safe comparison. The token remains valid for the session lifetime
 * so parallel requests and multiple tabs keep working; it is rotated on
 * authentication changes via generateCsrfToken(true) / regenerateSession().
 *
 * @param string $submittedToken Token from form/header
 * @return bool
 */
function verifyCsrfToken(string $submittedToken): bool
{
    if (empty($submittedToken) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }

    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $submittedToken);
}

/**
 * Get CSRF token from POST data or request header.
 * Always returns a string even if a client sends an array payload.
 *
 * @return string
 */
function getCsrfFromRequest(): string
{
    $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($token) ? $token : '';
}

/**
 * Enforce CSRF validation on the current request.
 * Sends 403 and dies if invalid.
 */
function requireCsrf(): void
{
    if (!verifyCsrfToken(getCsrfFromRequest())) {
        http_response_code(403);
        if (isAjaxRequest()) {
            header('Content-Type: application/json');
            die(json_encode(['error' => 'Invalid security token. Please refresh the page and try again.']));
        }
        die('Invalid security token. Please go back and try again.');
    }
}

// ──────────────────────────────────────────────────────────────
// Input Validation
// ──────────────────────────────────────────────────────────────

/**
 * Validate a name field (2-100 chars, letters, spaces, hyphens, dots).
 *
 * @param string $name
 * @return string|false Cleaned name or false
 */
function validateName($name)
{
    if (!is_string($name)) {
        return false;
    }
    $name = trim($name);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        return false;
    }
    // Allow Unicode letters, spaces, hyphens, dots, apostrophes
    if (!preg_match("/^[\p{L}\s\-\.\']+$/u", $name)) {
        return false;
    }
    return $name;
}

/**
 * Validate an email address.
 *
 * @param mixed $email
 * @return string|false Cleaned email or false
 */
function validateEmail($email)
{
    if (!is_string($email)) {
        return false;
    }
    $email = trim($email);
    $filtered = filter_var($email, FILTER_VALIDATE_EMAIL);
    if ($filtered === false || mb_strlen($filtered) > 100) {
        return false;
    }
    return $filtered;
}

/**
 * Validate an Indian phone number (10 digits starting with 6-9).
 *
 * @param mixed $phone
 * @return string|false Cleaned phone or false
 */
function validatePhone($phone)
{
    if (!is_string($phone)) {
        return false;
    }
    $phone = preg_replace('/[\s\-\(\)\+]/', '', trim($phone));
    // Remove country code prefix if present
    if (str_starts_with($phone, '91') && strlen($phone) === 12) {
        $phone = substr($phone, 2);
    }
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        return false;
    }
    return $phone;
}

/**
 * Validate a positive price value.
 *
 * @param mixed $price
 * @return float|false
 */
function validatePrice($price)
{
    $price = filter_var($price, FILTER_VALIDATE_FLOAT);
    if ($price === false || $price < 0 || $price > 9999999.99) {
        return false;
    }
    return round($price, 2);
}

/**
 * Validate a quantity (integer 1-10).
 *
 * @param mixed $quantity
 * @return int|false
 */
function validateQuantity($quantity): int|false
{
    $qty = filter_var($quantity, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 10]
    ]);
    return $qty !== false ? $qty : false;
}

/**
 * Validate a slug (lowercase alphanumeric + hyphens).
 *
 * @param string $slug
 * @return string|false
 */
function validateSlug($slug)
{
    if (!is_string($slug)) {
        return false;
    }
    $slug = trim($slug);
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        return false;
    }
    if (mb_strlen($slug) > 255) {
        return false;
    }
    return $slug;
}

// ──────────────────────────────────────────────────────────────
// Rate Limiting (IP-based using DB)
// ──────────────────────────────────────────────────────────────

/**
 * Check if an IP is rate limited for contact form submissions.
 *
 * @param string $ip Client IP address
 * @return bool True if rate limited (should block)
 */
function isRateLimited(string $ip): bool
{
    $since = date('Y-m-d H:i:s', time() - CONTACT_RATE_WINDOW);

    $row = dbFetchOne(
        'SELECT COUNT(*) as cnt FROM contact_messages 
         WHERE ip_address = ? AND created_at > ?',
        [$ip, $since]
    );

    return ($row && $row['cnt'] >= CONTACT_RATE_LIMIT);
}

// ──────────────────────────────────────────────────────────────
// Session Security
// ──────────────────────────────────────────────────────────────

/**
 * Regenerate session ID (call on login/logout/privilege change).
 */
function regenerateSession(): void
{
    session_regenerate_id(true);
    // Rotate the CSRF token alongside the session ID to prevent fixation
    generateCsrfToken(true);
}

/**
 * Get the client's IP address.
 * Proxy/CDN headers are only honoured when TRUST_PROXY_HEADERS is enabled,
 * otherwise a client could spoof them to bypass rate limiting.
 *
 * @return string
 */
function getClientIp(): string
{
    if (TRUST_PROXY_HEADERS) {
        $cfIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $candidate = trim($ips[0]);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
    }
    $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

// ──────────────────────────────────────────────────────────────
// Security Headers
// ──────────────────────────────────────────────────────────────

/**
 * Send security headers. Call before any output.
 */
function sendSecurityHeaders(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
}

// ──────────────────────────────────────────────────────────────
// File Upload Security
// ──────────────────────────────────────────────────────────────

/**
 * Validate an uploaded image file.
 *
 * @param array $file $_FILES entry
 * @return array ['valid' => bool, 'error' => string|null]
 */
function validateImageUpload(array $file): array
{
    // Check upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server configuration error.',
            UPLOAD_ERR_CANT_WRITE => 'Server write error.',
        ];
        return ['valid' => false, 'error' => $messages[$file['error']] ?? 'Unknown upload error.'];
    }

    // Check file size
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['valid' => false, 'error' => 'Image must be under 2MB.'];
    }

    // Check extension (whitelist)
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXTENSIONS, true)) {
        return ['valid' => false, 'error' => 'Only JPG, PNG, and WebP images are allowed.'];
    }

    // Check MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
        return ['valid' => false, 'error' => 'Invalid image format.'];
    }

    // Check magic bytes (verify it's a real image)
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        return ['valid' => false, 'error' => 'File is not a valid image.'];
    }

    return ['valid' => true, 'error' => null];
}

/**
 * Safely move and re-encode an uploaded image through GD.
 * This strips any malicious payloads (PHP code in EXIF data, polyglot files, etc.)
 * from the uploaded file before saving it to disk.
 *
 * @param string $tmpPath    Path to the uploaded temp file
 * @param string $destPath   Destination path (full filesystem path)
 * @param int    $maxWidth   Maximum width in pixels (0 = no resize)
 * @return bool True on success
 */
function safeImageUpload(string $tmpPath, string $destPath, int $maxWidth = 1600): bool
{
    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false) {
        return false;
    }

    $mime = $imageInfo['mime'];
    $srcWidth = $imageInfo[0];
    $srcHeight = $imageInfo[1];

    // Create GD resource from source
    switch ($mime) {
        case 'image/jpeg':
            $src = @imagecreatefromjpeg($tmpPath);
            break;
        case 'image/png':
            $src = @imagecreatefrompng($tmpPath);
            break;
        case 'image/webp':
            $src = @imagecreatefromwebp($tmpPath);
            break;
        default:
            return false;
    }

    if (!$src) {
        return false;
    }

    // Resize if needed
    $dstWidth = $srcWidth;
    $dstHeight = $srcHeight;

    if ($maxWidth > 0 && $srcWidth > $maxWidth) {
        $dstWidth = $maxWidth;
        $dstHeight = (int) round($srcHeight * ($maxWidth / $srcWidth));
        $dst = imagecreatetruecolor($dstWidth, $dstHeight);

        // Preserve transparency for PNG/WebP
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstWidth, $dstHeight, $srcWidth, $srcHeight);
        imagedestroy($src);
        $src = $dst;
    }

    // Determine output format from destination extension
    $ext = strtolower(pathinfo($destPath, PATHINFO_EXTENSION));
    $result = false;

    switch ($ext) {
        case 'jpg':
        case 'jpeg':
            $result = imagejpeg($src, $destPath, 85);
            break;
        case 'png':
            imagealphablending($src, false);
            imagesavealpha($src, true);
            $result = imagepng($src, $destPath, 6);
            break;
        case 'webp':
            $result = imagewebp($src, $destPath, 85);
            break;
    }

    imagedestroy($src);
    return $result;
}

// ──────────────────────────────────────────────────────────────
// Utility
// ──────────────────────────────────────────────────────────────

/**
 * Check if current request is an AJAX request.
 *
 * @return bool
 */
function isAjaxRequest(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Send a JSON response and exit.
 *
 * @param array $data    Response data
 * @param int   $status  HTTP status code
 */
function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Redirect to a URL and exit.
 *
 * @param string $url
 * @param int    $status HTTP status code (302 or 301)
 */
function redirect(string $url, int $status = 302): void
{
    http_response_code($status);
    header('Location: ' . $url);
    exit;
}
