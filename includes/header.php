<?php
/**
 * Rachaita E-Commerce — Shared Header
 *
 * Includes: announcement bar, main navigation, mobile menu,
 * search overlay, cart sidebar, security headers, CSRF meta tag.
 */

// Ensure required includes are loaded
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/../assets/icons/icons.php';

// Send security headers before any output
sendSecurityHeaders();

// Get cart count for badge
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;

// Get category tree for navigation
$categoryTree = $categoryTree ?? getCategoryTree(); // Reuse if the page already loaded it

// Generate CSRF token for AJAX
$csrfToken = generateCsrfToken();

// SEO defaults (pages can override via $pageSeo before including header)
$pageSeo = $pageSeo ?? [];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!-- SEO Meta Tags -->
    <?= renderMeta($pageSeo) ?>

    <!-- CSRF Token for AJAX -->
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="site-url" content="<?= e(SITE_URL) ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= e(siteUrl('assets/images/favicon.svg')) ?>">
    <link rel="alternate icon" type="image/png" href="<?= e(siteUrl('assets/images/favicon.png')) ?>">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?= e(siteUrl('assets/css/index.css')) ?>">
    <link rel="stylesheet" href="<?= e(siteUrl('assets/css/components.css')) ?>">
    <?php if (!empty($pageStyles)): ?>
    <link rel="stylesheet" href="<?= e(siteUrl($pageStyles)) ?>">
    <?php endif; ?>

    <!-- Preload critical fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
</head>
<body>

    <!-- Skip to main content (keyboard / screen reader users) -->
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <!-- ═══════════════════════════════════════════════════════
         ANNOUNCEMENT BAR
         ═══════════════════════════════════════════════════════ -->
    <div class="announcement-bar" id="announcement-bar">
        <span><?= e(getSetting('announcement_text', 'Free Delivery on All Orders')) ?> &nbsp;|&nbsp; WhatsApp: <?= e(getSetting('contact_phone', '+91 XXXXX XXXXX')) ?></span>
        <button type="button" class="announcement-bar__close" id="close-announcement" aria-label="Close announcement">
            <?= icon('close', 16) ?>
        </button>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         MAIN NAVIGATION
         ═══════════════════════════════════════════════════════ -->
    <header class="nav" id="main-nav">
        <div class="nav__inner">
            <!-- Logo -->
            <a href="<?= e(siteUrl()) ?>" class="nav__logo" aria-label="Rachaita Home">
                Rachaita<span class="nav__logo-dot"></span>
            </a>

            <!-- Desktop Navigation Links -->
            <nav class="nav__links" aria-label="Main navigation">
                <a href="<?= e(siteUrl('index.php')) ?>" class="nav__link <?= ($currentPage ?? '') === 'home' ? 'active' : '' ?>">Home</a>

                <!-- Shop Dropdown -->
                <div class="nav__dropdown">
                    <a href="<?= e(siteUrl('shop.php')) ?>" class="nav__link <?= ($currentPage ?? '') === 'shop' ? 'active' : '' ?>" aria-haspopup="true">Shop</a>
                    <?php if (!empty($categoryTree)): ?>
                    <div class="nav__dropdown-menu">
                        <?php foreach ($categoryTree as $parentCat): ?>
                        <div class="nav__dropdown-group">
                            <a href="<?= e(siteUrl('shop.php?category=' . $parentCat['slug'])) ?>" class="nav__dropdown-parent">
                                <strong><?= e($parentCat['name']) ?></strong>
                            </a>
                            <?php if (!empty($parentCat['children'])): ?>
                            <?php foreach ($parentCat['children'] as $childCat): ?>
                            <a href="<?= e(siteUrl('shop.php?category=' . $childCat['slug'])) ?>" class="nav__dropdown-item">
                                <span><?= e($childCat['name']) ?></span>
                            </a>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <a href="<?= e(siteUrl('about.php')) ?>" class="nav__link <?= ($currentPage ?? '') === 'about' ? 'active' : '' ?>">About</a>
                <a href="<?= e(siteUrl('contact.php')) ?>" class="nav__link <?= ($currentPage ?? '') === 'contact' ? 'active' : '' ?>">Contact</a>
            </nav>

            <!-- Action Buttons -->
            <div class="nav__actions">
                <!-- Search -->
                <button type="button" class="nav__action-btn" id="search-toggle" aria-label="Search products" aria-expanded="false" aria-controls="search-overlay">
                    <?= icon('search') ?>
                </button>

                <!-- Cart -->
                <button type="button" class="nav__action-btn" id="cart-toggle" aria-label="View cart" aria-expanded="false" aria-controls="cart-sidebar">
                    <?= icon('cart') ?>
                    <span class="cart-badge" id="cart-badge" data-count="<?= $cartCount ?>" aria-live="polite"><?= $cartCount > 0 ? $cartCount : '' ?></span>
                </button>

                <!-- Mobile Menu Toggle -->
                <button type="button" class="nav__menu-toggle" id="menu-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-menu">
                    <?= icon('menu') ?>
                </button>
            </div>
        </div>
    </header>

    <!-- ═══════════════════════════════════════════════════════
         MOBILE MENU
         ═══════════════════════════════════════════════════════ -->
    <div class="mobile-menu" id="mobile-menu" role="dialog" aria-modal="true" aria-label="Navigation menu" aria-hidden="true">
        <div class="mobile-menu__header">
            <a href="<?= e(siteUrl()) ?>" class="nav__logo">
                Rachaita<span class="nav__logo-dot"></span>
            </a>
            <button type="button" class="mobile-menu__close" id="menu-close" aria-label="Close menu">
                <?= icon('close') ?>
            </button>
        </div>

        <!-- Mobile Search -->
        <form action="<?= e(siteUrl('search.php')) ?>" method="GET" class="mobile-menu__search mb-5" role="search">
            <input type="search" name="q" class="form-input" placeholder="Search products..." aria-label="Search">
        </form>

        <!-- Mobile Links -->
        <a href="<?= e(siteUrl('index.php')) ?>" class="mobile-menu__link">Home</a>

        <?php foreach ($categoryTree as $parentCat): ?>
        <a href="<?= e(siteUrl('shop.php?category=' . $parentCat['slug'])) ?>" class="mobile-menu__link"><?= e($parentCat['name']) ?></a>
        <?php if (!empty($parentCat['children'])): ?>
            <?php foreach ($parentCat['children'] as $childCat): ?>
            <a href="<?= e(siteUrl('shop.php?category=' . $childCat['slug'])) ?>" class="mobile-menu__link" style="padding-left: var(--sp-6); font-size: var(--fs-base);"><?= e($childCat['name']) ?></a>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php endforeach; ?>

        <a href="<?= e(siteUrl('about.php')) ?>" class="mobile-menu__link">About Us</a>
        <a href="<?= e(siteUrl('contact.php')) ?>" class="mobile-menu__link">Contact</a>

        <!-- Mobile WhatsApp CTA -->
        <div class="mobile-menu__whatsapp">
            <a href="<?= e(buildWhatsAppUrl('Hi! I have a query about your products.')) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn--full">
                <?= icon('whatsapp', 20) ?>
                Chat on WhatsApp
            </a>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         SEARCH OVERLAY
         ═══════════════════════════════════════════════════════ -->
    <div class="search-overlay" id="search-overlay" role="dialog" aria-modal="true" aria-label="Search products" aria-hidden="true">
        <div class="search-box">
            <form action="<?= e(siteUrl('search.php')) ?>" method="GET" id="search-form" role="search">
                <input type="search" name="q" class="search-box__input" placeholder="What are you looking for?" aria-label="Search products" autocomplete="off" id="search-input">
                <button type="button" class="search-overlay__close" id="search-close" aria-label="Close search">
                    <?= icon('close', 22) ?>
                </button>
            </form>
            <div class="search-box__results" id="search-results" aria-live="polite"></div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         CART SIDEBAR
         ═══════════════════════════════════════════════════════ -->
    <div class="cart-overlay" id="cart-overlay"></div>
    <aside class="cart-sidebar" id="cart-sidebar" role="dialog" aria-modal="true" aria-labelledby="cart-sidebar-title" aria-hidden="true">
        <div class="cart-sidebar__header">
            <h2 class="cart-sidebar__title" id="cart-sidebar-title">Your Cart (<span id="cart-sidebar-count"><?= $cartCount ?></span>)</h2>
            <button type="button" class="nav__action-btn" id="cart-close" aria-label="Close cart">
                <?= icon('close') ?>
            </button>
        </div>
        <div class="cart-sidebar__items" id="cart-sidebar-items">
            <!-- Cart items populated via JS -->
            <?php if ($cartCount === 0): ?>
            <div class="empty-state" id="cart-empty">
                <div class="empty-state__icon"><?= icon('cart', 64) ?></div>
                <h3 class="empty-state__title">Your cart is empty</h3>
                <p class="empty-state__text">Looks like you haven't added anything yet. Start exploring!</p>
                <a href="<?= e(siteUrl('shop.php')) ?>" class="btn btn-primary">Browse Collection</a>
            </div>
            <?php endif; ?>
        </div>
        <div class="cart-sidebar__footer" id="cart-sidebar-footer" <?= $cartCount === 0 ? 'style="display:none"' : '' ?>>
            <div class="cart-sidebar__total">
                <span class="cart-sidebar__total-label">Subtotal</span>
                <span class="cart-sidebar__total-value" id="cart-sidebar-total">₹0</span>
            </div>
            <a href="<?= e(siteUrl('cart.php')) ?>" class="btn btn-primary btn--full mb-3">View Cart</a>
            <a href="<?= e(siteUrl('api/whatsapp-redirect.php')) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn--full" id="cart-whatsapp-btn">
                <?= icon('whatsapp', 20) ?>
                Order via WhatsApp
            </a>
        </div>
    </aside>

    <!-- ═══════════════════════════════════════════════════════
         TOAST CONTAINER
         ═══════════════════════════════════════════════════════ -->
    <div class="toast-container" id="toast-container" aria-live="polite"></div>

    <!-- Main Content Start -->
    <main id="main-content">
