<?php
/**
 * Admin Auth Middleware
 * Include at top of every admin page (except login).
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

// Enforce full admin authentication (session timeout + fingerprint + activity)
requireAdminAuth();
