<?php
/**
 * Rachaita E-Commerce — Admin Authentication
 *
 * Admin login, logout, session guard, brute-force protection.
 * Applied skills: auth-implementation-patterns, cc-skill-security-review
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/functions.php';

// ──────────────────────────────────────────────────────────────
// Admin Session Guard
// ──────────────────────────────────────────────────────────────

/**
 * Require admin authentication on a page.
 * Call this at the TOP of every admin page (except login).
 * Checks: session exists, timeout, fingerprint.
 */
function requireAdminAuth(): void
{
    // 1. Check if admin session exists
    if (!isset($_SESSION['admin']['id'])) {
        redirect(siteUrl('admin/index.php'));
    }

    // 2. Session timeout check (30 minutes of inactivity)
    if (time() - $_SESSION['admin']['last_active'] > SESSION_TIMEOUT) {
        unset($_SESSION['admin']);
        regenerateSession();
        redirect(siteUrl('admin/index.php?timeout=1'));
    }

    // 3. Fingerprint validation (IP + User-Agent binding)
    $currentFingerprint = getClientIp() . ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $storedFingerprint  = ($_SESSION['admin']['ip'] ?? '') . ($_SESSION['admin']['user_agent'] ?? '');

    if ($currentFingerprint !== $storedFingerprint) {
        // Possible session hijacking — destroy admin session
        unset($_SESSION['admin']);
        regenerateSession();
        redirect(siteUrl('admin/index.php?error=session_invalid'));
    }

    // 4. Update last activity timestamp
    $_SESSION['admin']['last_active'] = time();
}

/**
 * Check if admin is currently logged in (without enforcing).
 *
 * @return bool
 */
function isAdminLoggedIn(): bool
{
    return isset($_SESSION['admin']['id']);
}

/**
 * Get current admin user data from session.
 *
 * @return array|null
 */
function getCurrentAdmin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

// ──────────────────────────────────────────────────────────────
// Login / Logout
// ──────────────────────────────────────────────────────────────

/**
 * Attempt admin login.
 *
 * @param string $username
 * @param string $password
 * @return array ['success' => bool, 'error' => string|null]
 */
function adminLogin(string $username, string $password): array
{
    $username = trim($username);

    // Fetch admin by username
    $admin = dbFetchOne(
        'SELECT * FROM admin_users WHERE username = ?',
        [$username]
    );

    // User not found — still check password to prevent timing attacks
    if (!$admin) {
        password_verify($password, '$2y$12$R9h/cIPz0gi.URNNX3kh2OPST9/PgBkqquzi.Ss7KIUgO2t0jWMUW');
        return ['success' => false, 'error' => 'Invalid username or password.'];
    }

    // Check if account is locked
    if ($admin['locked_until'] && strtotime($admin['locked_until']) > time()) {
        $remaining = (int) ceil((strtotime($admin['locked_until']) - time()) / 60);
        return [
            'success' => false,
            'error'   => "Account locked. Try again in {$remaining} minute(s)."
        ];
    }

    // Verify password (constant-time comparison via password_verify)
    if (!password_verify($password, $admin['password_hash'])) {
        // Increment failed attempts
        $attempts = (int) $admin['login_attempts'] + 1;

        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            // Lock the account
            $lockUntil = date('Y-m-d H:i:s', time() + LOCKOUT_DURATION);
            dbExecute(
                'UPDATE admin_users SET login_attempts = ?, locked_until = ? WHERE id = ?',
                [$attempts, $lockUntil, $admin['id']]
            );
            return [
                'success' => false,
                'error'   => 'Too many failed attempts. Account locked for 15 minutes.'
            ];
        }

        dbExecute(
            'UPDATE admin_users SET login_attempts = ? WHERE id = ?',
            [$attempts, $admin['id']]
        );

        $remaining = MAX_LOGIN_ATTEMPTS - $attempts;
        return [
            'success' => false,
            'error'   => "Invalid username or password. {$remaining} attempt(s) remaining."
        ];
    }

    // ── Login successful ──

    // CRITICAL: Regenerate session ID to prevent session fixation
    regenerateSession();

    // Set admin session data
    $_SESSION['admin'] = [
        'id'          => (int) $admin['id'],
        'username'    => $admin['username'],
        'full_name'   => $admin['full_name'],
        'ip'          => getClientIp(),
        'user_agent'  => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'login_time'  => time(),
        'last_active' => time(),
    ];

    // Reset login attempts and update last login
    dbExecute(
        'UPDATE admin_users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?',
        [$admin['id']]
    );

    return ['success' => true, 'error' => null];
}

/**
 * Logout admin (preserves guest cart session).
 */
function adminLogout(): void
{
    // Remove only admin session data — preserve cart!
    unset($_SESSION['admin']);

    // Regenerate session ID
    regenerateSession();
}

// ──────────────────────────────────────────────────────────────
// Password Management
// ──────────────────────────────────────────────────────────────

/**
 * Hash a password using bcrypt.
 *
 * @param string $password Plain text password
 * @return string Hashed password
 */
function hashPassword(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
}

/**
 * Validate admin password strength.
 *
 * @param string $password
 * @return array ['valid' => bool, 'errors' => string[]]
 */
function validateAdminPassword(string $password): array
{
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain an uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain a lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain a number.';
    }

    return ['valid' => empty($errors), 'errors' => $errors];
}
