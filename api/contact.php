<?php
/**
 * API: Contact Form Submission
 * POST — expects JSON: { name, email, phone, message }
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

requireCsrf();

// Rate limiting
$clientIp = getClientIp();
if (isRateLimited($clientIp)) {
    jsonResponse(['error' => 'Too many submissions. Please try again in an hour.', 'csrf_token' => generateCsrfToken()], 429);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    jsonResponse(['error' => 'Invalid request data', 'csrf_token' => generateCsrfToken()], 400);
}

// Validate inputs
$errors = [];

$name = validateName($input['name'] ?? '');
if (!$name) $errors['name'] = 'Please enter a valid name (2-100 characters).';

$email = validateEmail($input['email'] ?? '');
if (!$email) $errors['email'] = 'Please enter a valid email address.';

$phone = validatePhone($input['phone'] ?? '');
if (!$phone && !empty($input['phone'])) $errors['phone'] = 'Please enter a valid 10-digit phone number.';

$rawMessage = $input['message'] ?? '';
$message = is_string($rawMessage) ? trim($rawMessage) : '';
if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) {
    $errors['message'] = 'Message must be between 10 and 2000 characters.';
}

if (!empty($errors)) {
    jsonResponse(['error' => 'Validation failed', 'errors' => $errors, 'csrf_token' => generateCsrfToken()], 422);
}

// Save to database
try {
    dbInsert(
        'INSERT INTO contact_messages (name, email, phone, message, ip_address) VALUES (?, ?, ?, ?, ?)',
        [$name, $email, $phone ?: null, $message, $clientIp]
    );

    jsonResponse([
        'success'    => true,
        'message'    => 'Thank you! Your message has been sent. We\'ll get back to you soon.',
        'csrf_token' => generateCsrfToken(),
    ]);
} catch (\PDOException $e) {
    error_log('Contact form error: ' . $e->getMessage());
    jsonResponse(['error' => 'Something went wrong. Please try again later.', 'csrf_token' => generateCsrfToken()], 500);
}
