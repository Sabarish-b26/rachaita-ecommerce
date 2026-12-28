<?php
/**
 * Admin Panel — Login Page
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    adminLogout();
    redirect(siteUrl('admin/index.php'));
}

// Already logged in?
if (isAdminLoggedIn()) {
    redirect(siteUrl('admin/dashboard.php'));
}

$error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $result = adminLogin($username, $password);

    if ($result['success']) {
        redirect(siteUrl('admin/dashboard.php'));
    } else {
        $error = $result['error'];
    }
}

$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?= e(SITE_NAME) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="<?= e(siteUrl('assets/css/index.css')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <style>
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--clr-bg) 0%, var(--clr-bg-alt) 100%);
            padding: var(--sp-5);
        }
        .login-card {
            background: var(--clr-surface);
            border-radius: var(--radius-xl);
            padding: var(--sp-8);
            width: 100%;
            max-width: 420px;
            box-shadow: var(--shadow-xl);
        }
        .login-logo {
            font-family: var(--ff-display);
            font-size: var(--fs-2xl);
            font-weight: var(--fw-bold);
            color: var(--clr-primary);
            text-align: center;
            margin-bottom: var(--sp-2);
        }
        .login-subtitle {
            text-align: center;
            color: var(--clr-text-muted);
            font-size: var(--fs-sm);
            margin-bottom: var(--sp-6);
        }
        .login-error {
            background: rgba(193, 41, 46, 0.08);
            color: var(--clr-error);
            padding: var(--sp-3) var(--sp-4);
            border-radius: var(--radius-md);
            font-size: var(--fs-sm);
            margin-bottom: var(--sp-4);
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-page">
        <div class="login-card">
            <div class="login-logo">Rachaita<span style="color:var(--clr-accent);">.</span></div>
            <p class="login-subtitle">Admin Panel</p>

            <?php if ($error): ?>
            <div class="login-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-input"
                           placeholder="Enter your username" required autocomplete="username" autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input"
                           placeholder="Enter your password" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn--full btn--lg">
                    Sign In
                </button>
            </form>

            <p style="text-align:center; margin-top:var(--sp-5); font-size:var(--fs-xs); color:var(--clr-text-light);">
                <a href="<?= e(siteUrl()) ?>" style="color:var(--clr-text-light);">← Back to Store</a>
            </p>
        </div>
    </div>
</body>
</html>
