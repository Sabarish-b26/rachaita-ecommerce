<?php
/**
 * Admin Panel — Header Layout
 */
require_once __DIR__ . '/../../assets/icons/icons.php';

$adminPage = $adminPage ?? 'dashboard';
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle ?? 'Admin Panel') ?> — <?= e(SITE_NAME) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="site-url" content="<?= e(SITE_URL) ?>">
    <link rel="stylesheet" href="<?= e(siteUrl('assets/css/index.css')) ?>">
    <link rel="stylesheet" href="<?= e(siteUrl('admin/assets/css/admin.css')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
</head>
<body class="admin-body">

    <!-- Sidebar -->
    <aside class="admin-sidebar" id="admin-sidebar">
        <div class="admin-sidebar__logo">
            <a href="<?= e(siteUrl('admin/dashboard.php')) ?>">
                <span style="font-family:var(--ff-display);font-size:var(--fs-lg);font-weight:var(--fw-bold);color:var(--clr-accent);">Rachaita</span>
                <span style="font-size:var(--fs-xs);color:rgba(255,255,255,0.5);display:block;">Admin Panel</span>
            </a>
        </div>

        <nav class="admin-sidebar__nav" aria-label="Admin navigation">
            <a href="<?= e(siteUrl('admin/dashboard.php')) ?>" class="admin-sidebar__link <?= $adminPage === 'dashboard' ? 'active' : '' ?>">
                <?= icon('dashboard', 20) ?>
                <span>Dashboard</span>
            </a>
            <a href="<?= e(siteUrl('admin/products.php')) ?>" class="admin-sidebar__link <?= $adminPage === 'products' ? 'active' : '' ?>">
                <?= icon('tag', 20) ?>
                <span>Products</span>
            </a>
            <a href="<?= e(siteUrl('admin/product-add.php')) ?>" class="admin-sidebar__link <?= $adminPage === 'product-add' ? 'active' : '' ?>">
                <?= icon('plus', 20) ?>
                <span>Add Product</span>
            </a>
            <a href="<?= e(siteUrl('admin/categories.php')) ?>" class="admin-sidebar__link <?= $adminPage === 'categories' ? 'active' : '' ?>">
                <?= icon('sort', 20) ?>
                <span>Categories</span>
            </a>
            <a href="<?= e(siteUrl('admin/messages.php')) ?>" class="admin-sidebar__link <?= $adminPage === 'messages' ? 'active' : '' ?>">
                <?= icon('message', 20) ?>
                <span>Messages</span>
            </a>
            <a href="<?= e(siteUrl('admin/settings.php')) ?>" class="admin-sidebar__link <?= $adminPage === 'settings' ? 'active' : '' ?>">
                <?= icon('setting', 20) ?>
                <span>Settings</span>
            </a>
        </nav>

        <div class="admin-sidebar__footer">
            <a href="<?= e(siteUrl()) ?>" target="_blank" rel="noopener noreferrer" class="admin-sidebar__link">
                <?= icon('eye', 20) ?>
                <span>View Site</span>
            </a>
            <a href="<?= e(siteUrl('admin/index.php?action=logout')) ?>" class="admin-sidebar__link">
                <?= icon('logout', 20) ?>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="admin-main">
        <header class="admin-topbar">
            <button type="button" class="admin-topbar__toggle" id="sidebar-toggle" aria-label="Toggle sidebar" aria-controls="admin-sidebar">
                <?= icon('menu', 24) ?>
            </button>
            <h1 class="admin-topbar__title"><?= e($adminTitle ?? 'Dashboard') ?></h1>
            <div class="admin-topbar__user">
                <?= icon('user', 20) ?>
                <span><?= e($_SESSION['admin']['username'] ?? 'Admin') ?></span>
            </div>
        </header>

        <div class="admin-content">
