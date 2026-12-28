<?php
/**
 * Rachaita E-Commerce — Product Detail Page
 * Image gallery, size/color selectors, add to cart, WhatsApp order.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/schema.php';

$slug = is_string($_GET['slug'] ?? null) ? trim($_GET['slug']) : '';
if (!$slug) { redirect(siteUrl('shop.php')); }

// Fetch product
$product = dbFetchOne(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.slug = ? AND p.is_active = 1",
    [$slug]
);

if (!$product) {
    http_response_code(404);
    $currentPage = '404';
    $pageSeo = ['title' => 'Product Not Found — ' . SITE_NAME];
    require_once __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty-state"><h1 class="empty-state__title">Product Not Found</h1><p class="empty-state__text">This product may have been removed or doesn\'t exist.</p><a href="' . e(siteUrl('shop.php')) . '" class="btn btn-primary">Browse Collection</a></div></div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Increment views (once per session per product to prevent inflation)
$viewKey = 'viewed_' . $product['id'];
if (!isset($_SESSION[$viewKey])) {
    dbExecute('UPDATE products SET views = views + 1 WHERE id = ?', [$product['id']]);
    $_SESSION[$viewKey] = true;
}

// Get images
$images = dbFetchAll(
    'SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC',
    [$product['id']]
);

// Parse sizes and colors
$sizes = decodeProductOptions($product['sizes']);
$colors = decodeProductOptions($product['colors']);

// Related products — fetch a small pool and shuffle in PHP (avoids ORDER BY RAND())
$relatedPool = dbFetchAll(
    "SELECT p.*, 
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
     ORDER BY p.is_featured DESC, p.created_at DESC
     LIMIT 12",
    [$product['category_id'], $product['id']]
);
shuffle($relatedPool);
$relatedProducts = array_slice($relatedPool, 0, 4);

// Breadcrumbs
$breadcrumbs = [['label' => 'Home', 'url' => siteUrl()]];
if ($product['category_name']) {
    $breadcrumbs[] = ['label' => $product['category_name'], 'url' => siteUrl('shop.php?category=' . $product['category_slug'])];
}
$breadcrumbs[] = ['label' => $product['name'], 'url' => ''];

// SEO
$currentPage = 'product';
$pageSeo = [
    'title'       => $product['name'] . ' — ' . SITE_NAME,
    'description' => truncate($product['short_description'] ?: strip_tags($product['description'] ?? ''), 160),
    'og_image'    => !empty($images) ? siteUrl('uploads/products/' . $images[0]['image_path']) : siteUrl('assets/images/og/default-og.png'),
    'og_type'     => 'product',
];

$price = $product['sale_price'] ?: $product['price'];
$pageSchema = schemaBreadcrumbs($breadcrumbs) . schemaProduct($product);
$pageScripts = ['assets/js/product.js'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="container">
    <?= renderBreadcrumbs($breadcrumbs) ?>
</div>

<section class="section" style="padding-top: var(--sp-4);">
    <div class="container">
        <div class="product-detail" style="display:grid; grid-template-columns: 1fr 1fr; gap: var(--sp-8);">

            <!-- Image Gallery -->
            <div class="product-gallery" id="product-gallery">
                <div class="product-gallery__main" style="position:relative; aspect-ratio:3/4; border-radius: var(--radius-lg); overflow:hidden; background: var(--clr-bg-alt);">
                    <?php if (!empty($images)): ?>
                    <img src="<?= e(siteUrl('uploads/products/' . $images[0]['image_path'])) ?>"
                         alt="<?= e($product['name']) ?>"
                         id="gallery-main-image"
                         style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                        <?= icon('image', 80, 'text-muted') ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($product['sale_price']): ?>
                    <span class="badge badge--sale" style="font-size:var(--fs-sm);padding:var(--sp-2) var(--sp-4);">
                        <?= discountPercent($product['price'], $product['sale_price']) ?>% OFF
                    </span>
                    <?php endif; ?>
                </div>

                <?php if (count($images) > 1): ?>
                <div class="product-gallery__thumbs" style="display:flex; gap: var(--sp-2); margin-top: var(--sp-3); overflow-x:auto;">
                    <?php foreach ($images as $i => $img): ?>
                    <button type="button" class="product-gallery__thumb <?= $i === 0 ? 'active' : '' ?>"
                            aria-label="View image <?= $i + 1 ?> of <?= count($images) ?>"
                            aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"
                            onclick="changeGalleryImage(this, '<?= e(siteUrl('uploads/products/' . $img['image_path'])) ?>')"
                            style="width:72px;height:96px;border-radius:var(--radius-md);overflow:hidden;border:2px solid <?= $i === 0 ? 'var(--clr-accent)' : 'var(--clr-border)' ?>;cursor:pointer;flex-shrink:0;padding:0;">
                        <img src="<?= e(siteUrl('uploads/products/' . $img['image_path'])) ?>"
                             alt="<?= e($product['name']) ?> - Image <?= $i + 1 ?>"
                             style="width:100%;height:100%;object-fit:cover;">
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Product Info -->
            <div class="product-info">
                <span class="section-label"><?= e($product['category_name'] ?? '') ?></span>
                <h1 class="heading-lg mb-3"><?= e($product['name']) ?></h1>

                <!-- Price -->
                <div class="mb-5" style="display:flex; align-items:baseline; gap: var(--sp-3);">
                    <?php if ($product['sale_price']): ?>
                    <span class="price-display" style="font-size: var(--fs-3xl);"><?= formatPrice($product['sale_price']) ?></span>
                    <span class="price-original" style="font-size: var(--fs-lg);"><?= formatPrice($product['price']) ?></span>
                    <span style="color:var(--clr-success); font-weight:var(--fw-semibold); font-size:var(--fs-sm);">
                        You Save <?= formatPrice($product['price'] - $product['sale_price']) ?>
                    </span>
                    <?php else: ?>
                    <span class="price-display" style="font-size: var(--fs-3xl);"><?= formatPrice($product['price']) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Short Description -->
                <?php if ($product['short_description']): ?>
                <p class="body-lg text-muted mb-5"><?= e($product['short_description']) ?></p>
                <?php endif; ?>

                <!-- Size Selector -->
                <?php if (!empty($sizes)): ?>
                <div class="form-group">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:var(--sp-2);">
                        <label class="form-label" style="margin-bottom:0;">Size</label>
                        <button type="button" onclick="openSizeGuide()" style="background:transparent; border:none; color:var(--clr-primary); font-size:var(--fs-sm); font-weight:var(--fw-medium); cursor:pointer; text-decoration:underline;">Size Guide</button>
                    </div>
                    <div id="size-selector" role="group" aria-label="Select size" style="display:flex; gap: var(--sp-2); flex-wrap:wrap;">
                        <?php foreach ($sizes as $size): ?>
                        <button type="button" class="size-btn" data-size="<?= e($size) ?>"
                                aria-pressed="false"
                                onclick="selectSize(this)"
                                style="padding: var(--sp-2) var(--sp-4); border: 1px solid var(--clr-border); border-radius: var(--radius-md); font-size: var(--fs-sm); font-weight: var(--fw-medium); cursor:pointer; background:transparent; transition: all 150ms;">
                            <?= e($size) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Color Selector -->
                <?php if (!empty($colors)): ?>
                <div class="form-group">
                    <label class="form-label">Color: <span id="selected-color-name"></span></label>
                    <div id="color-selector" role="group" aria-label="Select color" style="display:flex; gap: var(--sp-2); flex-wrap:wrap;">
                        <?php foreach ($colors as $color): ?>
                        <button type="button" class="color-btn" data-color="<?= e($color) ?>"
                                aria-pressed="false"
                                onclick="selectColor(this)"
                                style="padding: var(--sp-2) var(--sp-4); border: 1px solid var(--clr-border); border-radius: var(--radius-md); font-size: var(--fs-sm); cursor:pointer; background:transparent; transition: all 150ms;">
                            <?= e($color) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Quantity -->
                <div class="form-group">
                    <label class="form-label" for="product-qty">Quantity</label>
                    <div class="qty-control">
                        <button type="button" class="qty-control__btn" onclick="changeQty(-1)" aria-label="Decrease quantity">−</button>
                        <input type="number" class="qty-control__value" id="product-qty" value="1" min="1" max="10" readonly>
                        <button type="button" class="qty-control__btn" onclick="changeQty(1)" aria-label="Increase quantity">+</button>
                    </div>
                </div>

                <!-- Stock Status -->
                <?php if ($product['stock_quantity'] <= 5 && $product['stock_quantity'] > 0): ?>
                <p class="mb-4" style="color:var(--clr-warning); font-weight:var(--fw-semibold); font-size:var(--fs-sm);">
                    ⚡ Only <?= (int) $product['stock_quantity'] ?> left in stock — order soon!
                </p>
                <?php elseif ($product['stock_quantity'] <= 0): ?>
                <p class="mb-4" style="color:var(--clr-error); font-weight:var(--fw-semibold);">Out of Stock</p>
                <?php endif; ?>

                <!-- CTA Buttons -->
                <div style="display:flex; gap: var(--sp-3); flex-wrap:wrap;" class="mb-5">
                    <button type="button" class="btn btn-primary btn--lg" id="add-to-cart-btn"
                            onclick="addProductToCart()"
                            <?= $product['stock_quantity'] <= 0 ? 'disabled aria-disabled="true" style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
                        <?= icon('cart', 20) ?>
                        <?= $product['stock_quantity'] <= 0 ? 'Out of Stock' : 'Add to Cart' ?>
                    </button>
                    <button type="button" class="btn btn-whatsapp btn--lg" id="whatsapp-order-btn" onclick="orderOnWhatsApp()"
                            <?= $product['stock_quantity'] <= 0 ? 'disabled aria-disabled="true" style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
                        <?= icon('whatsapp', 20) ?>
                        Order on WhatsApp
                    </button>
                </div>

                <!-- Product Details -->
                <div style="border-top: 1px solid var(--clr-border); padding-top: var(--sp-5);">
                    <?php if ($product['fabric']): ?>
                    <div style="display:flex; justify-content:space-between; padding: var(--sp-2) 0; font-size: var(--fs-sm);">
                        <span class="text-muted">Fabric</span>
                        <span><?= e($product['fabric']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($product['occasion']): ?>
                    <div style="display:flex; justify-content:space-between; padding: var(--sp-2) 0; font-size: var(--fs-sm);">
                        <span class="text-muted">Occasion</span>
                        <span><?= e($product['occasion']) ?></span>
                    </div>
                    <?php endif; ?>
                    <div style="display:flex; justify-content:space-between; padding: var(--sp-2) 0; font-size: var(--fs-sm);">
                        <span class="text-muted">Product ID</span>
                        <span>RC-<?= str_pad($product['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    </div>
                </div>

                <!-- Full Description -->
                <?php if ($product['description']): ?>
                <div style="border-top: 1px solid var(--clr-border); padding-top: var(--sp-5); margin-top: var(--sp-4);">
                    <h3 class="heading-sm mb-3">Description</h3>
                    <div class="body-sm text-muted" style="line-height: var(--lh-relaxed);">
                        <?= nl2br(e($product['description'])) ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Size Guide Modal -->
<div class="modal-overlay" id="size-guide-modal" role="dialog" aria-modal="true" aria-labelledby="size-guide-title" aria-hidden="true" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div class="modal" style="background:var(--clr-surface); width:90%; max-width:500px; border-radius:var(--radius-lg); overflow:hidden; box-shadow:var(--shadow-xl); max-height:90vh; display:flex; flex-direction:column;">
        <div class="modal__header" style="display:flex; justify-content:space-between; align-items:center; padding:var(--sp-4) var(--sp-5); border-bottom:1px solid var(--clr-border);">
            <h3 class="heading-sm" id="size-guide-title">Indian Size Guide</h3>
            <button type="button" class="modal__close" onclick="closeSizeGuide()" aria-label="Close size guide" style="background:transparent; border:none; cursor:pointer;">
                <?= icon('close', 20) ?>
            </button>
        </div>
        <div class="modal__body" style="padding:var(--sp-5); overflow-y:auto;">
            <p class="body-sm text-muted mb-4">Measurements are strictly for standard Indian body types. All measurements are in inches.</p>
            
            <h4 style="font-weight:var(--fw-bold); margin-bottom:var(--sp-2);">Men</h4>
            <table style="width:100%; border-collapse:collapse; margin-bottom:var(--sp-5); font-size:var(--fs-sm);">
                <thead>
                    <tr style="background:var(--clr-bg-alt); text-align:left;">
                        <th style="padding:var(--sp-2); border:1px solid var(--clr-border);">Size</th>
                        <th style="padding:var(--sp-2); border:1px solid var(--clr-border);">Chest</th>
                        <th style="padding:var(--sp-2); border:1px solid var(--clr-border);">Shoulder</th>
                        <th style="padding:var(--sp-2); border:1px solid var(--clr-border);">Length</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">S</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">38"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">17"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">27"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">M</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">40"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">18"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">28"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">L</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">42"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">18.5"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">29"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">XL</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">44"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">19"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">30"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">XXL</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">46"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">19.5"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">31"</td></tr>
                </tbody>
            </table>

            <h4 style="font-weight:var(--fw-bold); margin-bottom:var(--sp-2);">Women (Kurtis / Tops)</h4>
            <table style="width:100%; border-collapse:collapse; font-size:var(--fs-sm);">
                <thead>
                    <tr style="background:var(--clr-bg-alt); text-align:left;">
                        <th style="padding:var(--sp-2); border:1px solid var(--clr-border);">Size</th>
                        <th style="padding:var(--sp-2); border:1px solid var(--clr-border);">Bust</th>
                        <th style="padding:var(--sp-2); border:1px solid var(--clr-border);">Waist</th>
                        <th style="padding:var(--sp-2); border:1px solid var(--clr-border);">Hip</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">XS</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">32"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">26"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">34"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">S</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">34"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">28"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">36"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">M</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">36"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">30"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">38"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">L</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">38"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">32"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">40"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">XL</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">40"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">34"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">42"</td></tr>
                    <tr><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">XXL</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">42"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">36"</td><td style="padding:var(--sp-2); border:1px solid var(--clr-border);">44"</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
<section class="section" style="background: var(--clr-bg-alt);">
    <div class="container">
        <h2 class="heading-lg mb-6 text-center">You May Also Like</h2>
        <div class="grid grid-4 grid-2--mobile">
            <?php foreach ($relatedProducts as $rp): ?>
            <div class="product-card">
                <div class="product-card__image">
                    <?php if ($rp['primary_image']): ?>
                    <img src="<?= e(siteUrl('uploads/products/' . $rp['primary_image'])) ?>"
                         alt="<?= e($rp['name']) ?>" loading="lazy">
                    <?php else: ?>
                    <div style="width:100%;height:100%;background:var(--clr-bg-alt);display:flex;align-items:center;justify-content:center;">
                        <?= icon('image', 48, 'text-muted') ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="product-card__body">
                    <h3 class="product-card__name">
                        <a href="<?= e(siteUrl('product.php?slug=' . $rp['slug'])) ?>"><?= e($rp['name']) ?></a>
                    </h3>
                    <div class="product-card__price">
                        <span class="product-card__price-current"><?= formatPrice($rp['sale_price'] ?: $rp['price']) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Sticky Mobile CTA -->
<div class="sticky-cta" id="sticky-cta">
    <span class="sticky-cta__price"><?= formatPrice($price) ?></span>
    <button type="button" class="btn btn-primary sticky-cta__btn" onclick="addProductToCart()"
            <?= $product['stock_quantity'] <= 0 ? 'disabled aria-disabled="true" style="opacity:0.5;"' : '' ?>>
        <?= icon('cart', 18) ?> <?= $product['stock_quantity'] <= 0 ? 'Out of Stock' : 'Add to Cart' ?>
    </button>
</div>

<script>
    // Product data for JS (HEX flags prevent </script> breakout via product names)
    window.productData = {
        id: <?= (int) $product['id'] ?>,
        name: <?= json_encode($product['name'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        price: <?= json_encode(formatPrice($price), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        hasSizes: <?= json_encode(!empty($sizes)) ?>,
        hasColors: <?= json_encode(!empty($colors)) ?>,
        inStock: <?= json_encode($product['stock_quantity'] > 0) ?>,
        whatsappNumber: <?= json_encode(WHATSAPP_NUMBER) ?>
    };
</script>

<style>
@media (max-width: 767px) {
    .product-detail {
        grid-template-columns: 1fr !important;
        gap: var(--sp-5) !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
