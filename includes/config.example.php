<?php
/**
 * Rachaita E-Commerce — Configuration Template
 *
 * Copy this file to `includes/config.php` and fill in your real values.
 * Never commit `includes/config.php` to version control.
 *
 * SECURITY: On a production server, move `config.php` OUTSIDE public_html.
 * On shared hosting (ProFreeHost), protect via .htaccess.
 */

// ──────────────────────────────────────────────────────────────
// Environment
// ──────────────────────────────────────────────────────────────
define('APP_ENV', 'development'); // 'development' or 'production'
define('APP_DEBUG', APP_ENV === 'development');

// ──────────────────────────────────────────────────────────────
// Site Configuration
// ──────────────────────────────────────────────────────────────
define('SITE_URL', 'http://localhost'); // Replace with your actual live domain (no trailing slash)
define('SITE_NAME', 'Rachaita');
define('SITE_TAGLINE', 'Style for Every Generation');

// ──────────────────────────────────────────────────────────────
// Database Configuration
// ──────────────────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_CHARSET', 'utf8mb4');

// ──────────────────────────────────────────────────────────────
// WhatsApp Configuration
// ──────────────────────────────────────────────────────────────
define('WHATSAPP_NUMBER', '91XXXXXXXXXX'); // Format: country code + number, no +

// ──────────────────────────────────────────────────────────────
// Upload Configuration
// ──────────────────────────────────────────────────────────────
define('UPLOAD_DIR', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', SITE_URL . '/uploads/products/');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);
define('MAX_IMAGE_WIDTH', 1200); // Auto-resize to this max width
define('MAX_IMAGE_QUALITY', 85); // JPEG quality (0-100)

// ──────────────────────────────────────────────────────────────
// Security Configuration
// ──────────────────────────────────────────────────────────────
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_TIMEOUT', 1800);         // 30 minutes for admin inactivity
define('SESSION_COOKIE_LIFETIME', 604800); // 7 days for cart persistence
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900);          // 15 minutes in seconds
define('BCRYPT_COST', 12);                // password_hash cost factor
define('TRUST_PROXY_HEADERS', false);     // Set true ONLY behind a trusted CDN/reverse proxy

// ──────────────────────────────────────────────────────────────
// Rate Limiting
// ──────────────────────────────────────────────────────────────
define('CONTACT_RATE_LIMIT', 3);          // Max submissions per IP per hour
define('CONTACT_RATE_WINDOW', 3600);      // 1 hour in seconds

// ──────────────────────────────────────────────────────────────
// Pagination
// ──────────────────────────────────────────────────────────────
define('PRODUCTS_PER_PAGE', 12);
define('ADMIN_ITEMS_PER_PAGE', 20);

// ──────────────────────────────────────────────────────────────
// Session Setup (MUST be called before any output)
// ──────────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', APP_ENV === 'production' ? '1' : '0');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_lifetime', (string) SESSION_COOKIE_LIFETIME);
    ini_set('session.gc_maxlifetime', (string) SESSION_COOKIE_LIFETIME);
    ini_set('session.sid_length', '48');
    ini_set('session.sid_bits_per_character', '6');

    session_name('RACHAITA_SID');
    session_start();
}

// ──────────────────────────────────────────────────────────────
// Error Reporting
// ──────────────────────────────────────────────────────────────
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../logs/error.log');
}

// ──────────────────────────────────────────────────────────────
// Timezone
// ──────────────────────────────────────────────────────────────
date_default_timezone_set('Asia/Kolkata');
