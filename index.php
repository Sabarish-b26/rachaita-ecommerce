<?php
/**
 * Rachaita E-Commerce — Homepage
 *
 * Hero section, category browsing, new arrivals, featured products,
 * USP section, and testimonials.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/schema.php';

// Page configuration
$currentPage = 'home';
$pageSeo = [
    'title'       => SITE_NAME . ' — ' . SITE_TAGLINE,
    'description' => 'Discover premium clothing for men, women & kids at Rachaita. Shop the latest styles in ethnic wear, casual, formal & party outfits. Order via WhatsApp. Free delivery on all orders.',
];
$pageSchema = schemaOrganization();
$pageScripts = [];

// Fetch data
$categoryTree = getCategoryTree();

$newArrivals = dbFetchAll(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.is_active = 1 AND p.is_new = 1
     ORDER BY p.created_at DESC
     LIMIT 8"
);

$featuredProducts = dbFetchAll(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.is_active = 1 AND p.is_featured = 1
     ORDER BY p.created_at DESC
     LIMIT 8"
);

require_once __DIR__ . '/includes/header.php';
?>

<!-- ═══════════════════════════════════════════════════════
     HERO SECTION
     ═══════════════════════════════════════════════════════ -->
<section class="hero section--lg" id="hero">
    <div class="container">
        <div class="hero__content reveal">
            <span class="section-label">Welcome to Rachaita</span>
            <h1 class="heading-xl hero__title">
                Style for Every<br>
                <span class="text-accent">Generation</span>
            </h1>
            <p class="body-lg hero__subtitle text-muted">
                Premium clothing for Men, Women & Kids.<br class="hide-mobile">
                Curated collections for every occasion.
            </p>
            <div class="hero__actions">
                <a href="<?= e(siteUrl('shop.php')) ?>" class="btn btn-primary btn--lg">
                    Explore Collection
                    <?= icon('arrow-right', 18) ?>
                </a>
                <a href="<?= e(buildWhatsAppUrl('Hi! I want to explore your latest collection.')) ?>"
                   target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn--lg">
                    <?= icon('whatsapp', 20) ?>
                    Shop on WhatsApp
                </a>
            </div>
        </div>
    </div>
</section>

<style>
.hero {
    background: linear-gradient(to right, rgba(253, 251, 247, 0.95) 0%, rgba(253, 251, 247, 0.7) 45%, rgba(253, 251, 247, 0.1) 100%), url('<?= e(siteUrl('assets/images/hero-bg.png')) ?>') center/cover no-repeat;
    position: relative;
    overflow: hidden;
    min-height: 70vh;
    display: flex;
    align-items: center;
}
.hero__content { max-width: 650px; position: relative; z-index: 2; }
.hero__title { margin-bottom: var(--sp-5); }
.hero__subtitle { margin-bottom: var(--sp-7); max-width: 500px; }
.hero__actions {
    display: flex;
    gap: var(--sp-4);
    flex-wrap: wrap;
}
@media (max-width: 767px) {
    .hero { min-height: 50vh; }
    .hero__actions { flex-direction: column; }
    .hero__actions .btn { width: 100%; }
}
</style>

<!-- ═══════════════════════════════════════════════════════
     SHOP BY CATEGORY
     ═══════════════════════════════════════════════════════ -->
<section class="section" id="categories">
    <div class="container">
        <div class="text-center mb-8 reveal">
            <span class="section-label">Browse</span>
            <h2 class="heading-lg">Shop by Category</h2>
        </div>

        <div class="grid grid-3 reveal-stagger">
            <?php foreach ($categoryTree as $parentCat): ?>
            <a href="<?= e(siteUrl('shop.php?category=' . $parentCat['slug'])) ?>" class="category-card reveal">
                <div class="category-card__image-wrap" style="background: linear-gradient(135deg, rgba(var(--clr-primary-rgb), 0.15) 0%, rgba(var(--clr-accent-rgb), 0.1) 100%); width:100%; height:100%; display:flex; align-items:center; justify-content:center;">
                    <?php if (!empty($parentCat['image'])): ?>
                        <img src="<?= e(siteUrl('uploads/categories/' . $parentCat['image'])) ?>" alt="<?= e($parentCat['name']) ?>" style="width:100%; height:100%; object-fit:cover;">
                    <?php else: ?>
                        <span style="font-family: var(--ff-display); font-size: var(--fs-4xl); color: var(--clr-primary); opacity: 0.3;"><?= e(mb_substr($parentCat['name'], 0, 1)) ?></span>
                    <?php endif; ?>
                </div>
                <div class="category-card__overlay">
                    <h3 class="category-card__name"><?= e($parentCat['name']) ?></h3>
                    <?php if (!empty($parentCat['children'])): ?>
                    <span class="category-card__count"><?= count($parentCat['children']) ?> sub-categories</span>
                    <?php endif; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════
     NEW ARRIVALS
     ═══════════════════════════════════════════════════════ -->
<?php if (!empty($newArrivals)): ?>
<section class="section" id="new-arrivals" style="background: var(--clr-bg-alt);">
    <div class="container">
        <div class="flex-between mb-6 reveal">
            <div>
                <span class="section-label">Just In</span>
                <h2 class="heading-lg">New Arrivals</h2>
            </div>
            <a href="<?= e(siteUrl('shop.php?filter=new')) ?>" class="btn btn-secondary hide-mobile">
                View All
                <?= icon('arrow-right', 16) ?>
            </a>
        </div>

        <div class="grid grid-4 grid-2--mobile reveal-stagger">
            <?php foreach ($newArrivals as $product): ?>
            <div class="product-card reveal">
                <div class="product-card__image">
                    <span class="badge badge--new">New</span>
                    <?php if ($product['primary_image']): ?>
                    <img src="<?= e(siteUrl('uploads/products/' . $product['primary_image'])) ?>"
                         alt="<?= e($product['name']) ?>"
                         loading="lazy">
                    <?php else: ?>
                    <div style="width:100%;height:100%;background:var(--clr-bg-alt);display:flex;align-items:center;justify-content:center;">
                        <?= icon('image', 48, 'text-muted') ?>
                    </div>
                    <?php endif; ?>
                    <div class="product-card__overlay">
                        <?php if (!empty($product['sizes']) || !empty($product['colors'])): ?>
                        <a href="<?= e(siteUrl('product.php?slug=' . $product['slug'])) ?>" class="product-card__quick-add" style="text-decoration:none; display:flex; align-items:center; justify-content:center;">
                            Select Options
                        </a>
                        <?php else: ?>
                        <button type="button" class="product-card__quick-add"
                                onclick="addToCart(<?= (int) $product['id'] ?>, 1, '', '')"
                                aria-label="Add <?= e($product['name']) ?> to cart">
                            Add to Cart
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="product-card__body">
                    <span class="product-card__category"><?= e($product['category_name'] ?? '') ?></span>
                    <h3 class="product-card__name">
                        <a href="<?= e(siteUrl('product.php?slug=' . $product['slug'])) ?>"><?= e($product['name']) ?></a>
                    </h3>
                    <div class="product-card__price">
                        <?php if ($product['sale_price']): ?>
                        <span class="product-card__price-current"><?= formatPrice($product['sale_price']) ?></span>
                        <span class="product-card__price-original"><?= formatPrice($product['price']) ?></span>
                        <span class="product-card__discount"><?= discountPercent($product['price'], $product['sale_price']) ?>% OFF</span>
                        <?php else: ?>
                        <span class="product-card__price-current"><?= formatPrice($product['price']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-6 hide-desktop">
            <a href="<?= e(siteUrl('shop.php?filter=new')) ?>" class="btn btn-secondary">View All New Arrivals</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     FEATURED PRODUCTS
     ═══════════════════════════════════════════════════════ -->
<?php if (!empty($featuredProducts)): ?>
<section class="section" id="featured">
    <div class="container">
        <div class="flex-between mb-6 reveal">
            <div>
                <span class="section-label">Curated Picks</span>
                <h2 class="heading-lg">Featured Collection</h2>
            </div>
            <a href="<?= e(siteUrl('shop.php?filter=featured')) ?>" class="btn btn-secondary hide-mobile">
                View All
                <?= icon('arrow-right', 16) ?>
            </a>
        </div>

        <div class="grid grid-4 grid-2--mobile reveal-stagger">
            <?php foreach ($featuredProducts as $product): ?>
            <div class="product-card reveal">
                <div class="product-card__image">
                    <?php if ($product['sale_price']): ?>
                    <span class="badge badge--sale"><?= discountPercent($product['price'], $product['sale_price']) ?>% OFF</span>
                    <?php elseif ($product['is_featured']): ?>
                    <span class="badge badge--bestseller">Featured</span>
                    <?php endif; ?>
                    <?php if ($product['primary_image']): ?>
                    <img src="<?= e(siteUrl('uploads/products/' . $product['primary_image'])) ?>"
                         alt="<?= e($product['name']) ?>"
                         loading="lazy">
                    <?php else: ?>
                    <div style="width:100%;height:100%;background:var(--clr-bg-alt);display:flex;align-items:center;justify-content:center;">
                        <?= icon('image', 48, 'text-muted') ?>
                    </div>
                    <?php endif; ?>
                    <div class="product-card__overlay">
                        <?php if (!empty($product['sizes']) || !empty($product['colors'])): ?>
                        <a href="<?= e(siteUrl('product.php?slug=' . $product['slug'])) ?>" class="product-card__quick-add" style="text-decoration:none; display:flex; align-items:center; justify-content:center;">
                            Select Options
                        </a>
                        <?php else: ?>
                        <button type="button" class="product-card__quick-add"
                                onclick="addToCart(<?= (int) $product['id'] ?>, 1, '', '')"
                                aria-label="Add <?= e($product['name']) ?> to cart">
                            Add to Cart
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="product-card__body">
                    <span class="product-card__category"><?= e($product['category_name'] ?? '') ?></span>
                    <h3 class="product-card__name">
                        <a href="<?= e(siteUrl('product.php?slug=' . $product['slug'])) ?>"><?= e($product['name']) ?></a>
                    </h3>
                    <div class="product-card__price">
                        <?php if ($product['sale_price']): ?>
                        <span class="product-card__price-current"><?= formatPrice($product['sale_price']) ?></span>
                        <span class="product-card__price-original"><?= formatPrice($product['price']) ?></span>
                        <?php else: ?>
                        <span class="product-card__price-current"><?= formatPrice($product['price']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     USP / WHY RACHAITA
     ═══════════════════════════════════════════════════════ -->
<section class="section" id="why-rachaita" style="background: var(--clr-bg-alt);">
    <div class="container">
        <div class="text-center mb-8 reveal">
            <span class="section-label">Why Rachaita</span>
            <h2 class="heading-lg">The Rachaita Promise</h2>
        </div>

        <div class="usp-grid reveal-stagger">
            <div class="usp-card reveal">
                <div class="usp-card__icon"><?= icon('truck', 48) ?></div>
                <h3 class="usp-card__title">Free Delivery</h3>
                <p class="usp-card__text">Free shipping on all orders across India.</p>
            </div>
            <div class="usp-card reveal">
                <div class="usp-card__icon"><?= icon('shield', 48) ?></div>
                <h3 class="usp-card__title">Quality Assured</h3>
                <p class="usp-card__text">Every piece is handpicked for premium fabric and craftsmanship.</p>
            </div>
            <div class="usp-card reveal">
                <div class="usp-card__icon"><?= icon('whatsapp', 48) ?></div>
                <h3 class="usp-card__title">WhatsApp Ordering</h3>
                <p class="usp-card__text">Order directly via WhatsApp. Quick, easy, and personal.</p>
            </div>
            <div class="usp-card reveal">
                <div class="usp-card__icon"><?= icon('star', 48) ?></div>
                <h3 class="usp-card__title">Curated Styles</h3>
                <p class="usp-card__text">Fresh collections for men, women & kids — updated weekly.</p>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════
     CTA BANNER
     ═══════════════════════════════════════════════════════ -->
<section class="section" id="cta-banner">
    <div class="container">
        <div class="cta-banner reveal" style="background: linear-gradient(135deg, var(--clr-primary) 0%, var(--clr-primary-dark) 100%); border-radius: var(--radius-xl); padding: var(--sp-10) var(--sp-8); text-align:center; color:#fff; position:relative; overflow:hidden;">
            <div style="position:absolute;top:-30%;right:-10%;width:400px;height:400px;background:radial-gradient(circle,rgba(var(--clr-accent-rgb),0.15) 0%,transparent 70%);border-radius:50%;pointer-events:none;"></div>
            <span class="section-label" style="color: var(--clr-accent-light);">Ready to Shop?</span>
            <h2 class="heading-lg" style="color:#fff; margin-bottom: var(--sp-4);">Find Your Perfect Style</h2>
            <p class="body-lg" style="color:rgba(255,255,255,0.8); margin-bottom: var(--sp-6); max-width:500px; margin-left:auto; margin-right:auto;">
                Browse our collection or chat with us on WhatsApp for personalized styling recommendations.
            </p>
            <div style="display:flex; gap: var(--sp-4); justify-content:center; flex-wrap:wrap;">
                <a href="<?= e(siteUrl('shop.php')) ?>" class="btn cta-banner__btn">
                    Browse Shop
                </a>
                <a href="<?= e(buildWhatsAppUrl('Hi! I need help choosing an outfit.')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp">
                    <?= icon('whatsapp', 20) ?>
                    Get Styling Help
                </a>
            </div>
        </div>
    </div>
</section>

<style>
.cta-banner__btn {
    border: 2px solid rgba(255, 255, 255, 0.5);
    color: #fff;
    background: transparent;
}
.cta-banner__btn:hover,
.cta-banner__btn:focus-visible {
    background: #fff;
    color: var(--clr-primary);
    border-color: #fff;
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
