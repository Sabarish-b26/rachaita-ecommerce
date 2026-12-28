<?php
/**
 * Rachaita E-Commerce — Cart Page
 * Full cart view with quantity controls and WhatsApp checkout.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cart-functions.php';

$currentPage = 'cart';
$pageSeo = ['title' => 'Your Cart — ' . SITE_NAME, 'noindex' => true];
$pageScripts = ['assets/js/cart.js'];

$cartData = getCartData();

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="heading-lg mb-6">Your Shopping Cart</h1>

        <?php if (empty($cartData['items'])): ?>
        <div class="empty-state">
            <div class="empty-state__icon"><?= icon('cart', 64) ?></div>
            <h2 class="empty-state__title">Your cart is empty</h2>
            <p class="empty-state__text">Looks like you haven't added any items yet. Start shopping!</p>
            <a href="<?= e(siteUrl('shop.php')) ?>" class="btn btn-primary btn--lg">Browse Collection</a>
        </div>
        <?php else: ?>

        <div class="cart-layout" style="display:grid; grid-template-columns: 1fr 380px; gap: var(--sp-6); align-items:start;">

            <!-- Cart Items -->
            <div class="cart-items-list" id="cart-items">
                <?php foreach ($cartData['items'] as $item): ?>
                <div class="cart-page-item" data-key="<?= e($item['key']) ?>"
                     style="display:flex;gap:var(--sp-5);padding:var(--sp-5);background:var(--clr-surface);border-radius:var(--radius-lg);margin-bottom:var(--sp-4);box-shadow:var(--shadow-sm);">

                    <a href="<?= e(siteUrl('product.php?slug=' . $item['slug'])) ?>"
                       style="flex-shrink:0;">
                        <?php if ($item['image']): ?>
                        <img src="<?= e(siteUrl('uploads/products/' . $item['image'])) ?>"
                             alt="<?= e($item['name']) ?>"
                             style="width:120px;height:160px;object-fit:cover;border-radius:var(--radius-md);">
                        <?php else: ?>
                        <div style="width:120px;height:160px;background:var(--clr-bg-alt);border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;">
                            <?= icon('image', 36, 'text-muted') ?>
                        </div>
                        <?php endif; ?>
                    </a>

                    <div style="flex:1;min-width:0;">
                        <div style="display:flex;justify-content:space-between;align-items:start;">
                            <div>
                                <h3 style="font-family:var(--ff-display);font-size:var(--fs-base);font-weight:var(--fw-medium);margin-bottom:var(--sp-1);">
                                    <a href="<?= e(siteUrl('product.php?slug=' . $item['slug'])) ?>" style="color:inherit;text-decoration:none;"><?= e($item['name']) ?></a>
                                </h3>
                                <p class="body-sm text-muted">
                                    <?= $item['size'] ? 'Size: ' . e($item['size']) : '' ?>
                                    <?= $item['size'] && $item['color'] ? ' | ' : '' ?>
                                    <?= $item['color'] ? 'Color: ' . e($item['color']) : '' ?>
                                </p>
                                <p class="body-sm text-muted mt-1">Product ID: RC-<?= str_pad($item['product_id'], 4, '0', STR_PAD_LEFT) ?></p>
                            </div>
                            <button type="button" class="cart-item__remove"
                                    onclick="removeFromCart('<?= e($item['key']) ?>')"
                                    aria-label="Remove <?= e($item['name']) ?>">
                                <?= icon('trash', 20) ?>
                            </button>
                        </div>

                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:var(--sp-4);">
                            <div class="qty-control">
                                <button type="button" class="qty-control__btn" onclick="updateCartQty('<?= e($item['key']) ?>', <?= $item['quantity'] - 1 ?>)" aria-label="Decrease quantity for <?= e($item['name']) ?>">−</button>
                                <span class="qty-control__value" aria-label="Quantity"><?= $item['quantity'] ?></span>
                                <button type="button" class="qty-control__btn" onclick="updateCartQty('<?= e($item['key']) ?>', <?= $item['quantity'] + 1 ?>)" aria-label="Increase quantity for <?= e($item['name']) ?>">+</button>
                            </div>
                            <div>
                                <span class="price-display"><?= $item['line_formatted'] ?></span>
                                <?php if ($item['quantity'] > 1): ?>
                                <br><span class="body-sm text-muted"><?= $item['price_formatted'] ?> each</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Order Summary -->
            <div class="cart-summary" style="background:var(--clr-surface);border-radius:var(--radius-lg);padding:var(--sp-6);box-shadow:var(--shadow-md);position:sticky;top:calc(var(--nav-height) + var(--sp-5));">
                <h2 class="heading-sm mb-5">Order Summary</h2>

                <div style="border-bottom:1px solid var(--clr-border);padding-bottom:var(--sp-4);margin-bottom:var(--sp-4);">
                    <div class="flex-between mb-2">
                        <span class="text-muted">Subtotal (<?= $cartData['total_items'] ?> items)</span>
                        <span class="fw-medium"><?= $cartData['total_formatted'] ?></span>
                    </div>
                    <div class="flex-between mb-2">
                        <span class="text-muted">Delivery</span>
                        <span style="color:var(--clr-success);font-weight:var(--fw-semibold);">
                            FREE
                        </span>
                    </div>
                </div>

                <div class="flex-between mb-5">
                    <span style="font-weight:var(--fw-bold);font-size:var(--fs-lg);">Total</span>
                    <span class="price-display" style="font-size:var(--fs-2xl);">
                        <?= formatPrice($cartData['total']) ?>
                    </span>
                </div>



                <a href="<?= e(siteUrl('api/whatsapp-redirect.php')) ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn--full btn--lg mb-3" id="checkout-whatsapp">
                    <?= icon('whatsapp', 22) ?>
                    Place Order via WhatsApp
                </a>

                <a href="<?= e(siteUrl('shop.php')) ?>" class="btn btn-ghost btn--full" style="border:1px solid var(--clr-border);">
                    Continue Shopping
                </a>

                <div style="margin-top:var(--sp-5);display:flex;gap:var(--sp-4);justify-content:center;">
                    <div style="text-align:center;">
                        <div style="color:var(--clr-accent);"><?= icon('shield', 24) ?></div>
                        <span class="caption">Secure</span>
                    </div>
                    <div style="text-align:center;">
                        <div style="color:var(--clr-accent);"><?= icon('truck', 24) ?></div>
                        <span class="caption">Fast Delivery</span>
                    </div>
                    <div style="text-align:center;">
                        <div style="color:var(--clr-accent);"><?= icon('star', 24) ?></div>
                        <span class="caption">Quality</span>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>
</section>

<style>
@media (max-width: 767px) {
    .cart-layout { grid-template-columns: 1fr !important; }
    .cart-summary { position: static !important; }
    .cart-page-item img { width: 80px !important; height: 107px !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
