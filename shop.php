<?php
/**
 * Rachaita E-Commerce — Shop Page
 * Category filtering, sorting, pagination.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/schema.php';

$currentPage = 'shop';

// Get parameters
$categorySlug = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';
$filterType   = is_string($_GET['filter'] ?? null) ? trim($_GET['filter']) : '';
$sortBy       = is_string($_GET['sort'] ?? null) ? trim($_GET['sort']) : 'newest';
$page         = max(1, (int) ($_GET['page'] ?? 1));

// Build query
$where = ['p.is_active = 1'];
$params = [];
$categoryName = 'All Products';
$categoryData = null;

// Category filter
if ($categorySlug) {
    $categoryData = dbFetchOne('SELECT * FROM categories WHERE slug = ? AND is_active = 1', [$categorySlug]);
    if ($categoryData) {
        $categoryName = $categoryData['name'];
        // Include subcategories
        $childIds = dbFetchAll('SELECT id FROM categories WHERE parent_id = ?', [$categoryData['id']]);
        $catIds = array_merge([$categoryData['id']], array_column($childIds, 'id'));
        $placeholders = implode(',', array_fill(0, count($catIds), '?'));
        $where[] = "p.category_id IN ({$placeholders})";
        $params = array_merge($params, $catIds);
    }
}

// Special filters
if ($filterType === 'new') {
    $where[] = 'p.is_new = 1';
    $categoryName = 'New Arrivals';
} elseif ($filterType === 'featured') {
    $where[] = 'p.is_featured = 1';
    $categoryName = 'Featured Collection';
} elseif ($filterType === 'sale') {
    $where[] = 'p.sale_price IS NOT NULL AND p.sale_price > 0';
    $categoryName = 'On Sale';
}

// Sorting
$orderBy = match ($sortBy) {
    'price_low'  => 'COALESCE(p.sale_price, p.price) ASC',
    'price_high' => 'COALESCE(p.sale_price, p.price) DESC',
    'name_az'    => 'p.name ASC',
    'name_za'    => 'p.name DESC',
    'popular'    => 'p.views DESC',
    default      => 'p.created_at DESC', // newest
};

$whereStr = implode(' AND ', $where);

// WARNING: $whereStr and $orderBy are interpolated directly into SQL.
// They are currently safe because they are constructed using whitelists,
// but DO NOT add raw user input to $where without using PDO placeholders.

// Count total
$countRow = dbFetchOne("SELECT COUNT(*) as cnt FROM products p WHERE {$whereStr}", $params);
$totalProducts = $countRow ? (int) $countRow['cnt'] : 0;
$totalPages = max(1, (int) ceil($totalProducts / PRODUCTS_PER_PAGE));
$page = min($page, $totalPages);
$limit = (int) PRODUCTS_PER_PAGE;
$offset = (int) (($page - 1) * $limit);

// Fetch products
$products = dbFetchAll(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE {$whereStr}
     ORDER BY {$orderBy}
     LIMIT {$limit} OFFSET {$offset}",
    $params
);

// SEO
$pageSeo = [
    'title'       => $categoryName . ' — ' . SITE_NAME,
    'description' => "Browse {$categoryName} at Rachaita. Premium clothing for men, women & kids. Order via WhatsApp. Free delivery on all orders.",
];

// Breadcrumbs
$breadcrumbs = [['label' => 'Home', 'url' => siteUrl()]];
if ($categoryData && $categoryData['parent_id']) {
    $parentCat = dbFetchOne('SELECT name, slug FROM categories WHERE id = ?', [$categoryData['parent_id']]);
    if ($parentCat) {
        $breadcrumbs[] = ['label' => $parentCat['name'], 'url' => siteUrl('shop.php?category=' . $parentCat['slug'])];
    }
}
$breadcrumbs[] = ['label' => $categoryName, 'url' => ''];

$pageSchema = schemaBreadcrumbs($breadcrumbs);
$pageScripts = ['assets/js/shop.js'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="container">
    <?= renderBreadcrumbs($breadcrumbs) ?>
</div>

<section class="section" style="padding-top: var(--sp-4);">
    <div class="container">
        <!-- Header -->
        <div class="flex-between mb-6">
            <div>
                <h1 class="heading-lg"><?= e($categoryName) ?></h1>
                <p class="body-sm text-muted mt-1"><?= $totalProducts ?> product<?= $totalProducts !== 1 ? 's' : '' ?></p>
            </div>

            <!-- Sort & Filter Controls -->
            <div class="shop-controls" style="display:flex; gap: var(--sp-3); align-items:center;">
                <select class="form-select" id="sort-select" aria-label="Sort products" style="width:auto; min-height:40px; padding: var(--sp-2) var(--sp-4);"
                        onchange="window.location.href=updateQueryParam('sort', this.value)">
                    <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="price_low" <?= $sortBy === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_high" <?= $sortBy === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="name_az" <?= $sortBy === 'name_az' ? 'selected' : '' ?>>Name: A-Z</option>
                    <option value="popular" <?= $sortBy === 'popular' ? 'selected' : '' ?>>Popular</option>
                </select>
            </div>
        </div>

        <!-- Subcategory chips (if viewing a parent category) -->
        <?php if ($categoryData): ?>
        <?php
        $subcats = dbFetchAll('SELECT name, slug FROM categories WHERE parent_id = ? AND is_active = 1 ORDER BY sort_order', [$categoryData['id']]);
        ?>
        <?php if (!empty($subcats)): ?>
        <div class="mb-6" style="display:flex; gap: var(--sp-2); flex-wrap:wrap;">
            <a href="<?= e(siteUrl('shop.php?category=' . $categoryData['slug'])) ?>"
               class="btn btn--sm <?= !$categorySlug || $categorySlug === $categoryData['slug'] ? 'btn-primary' : 'btn-ghost' ?>"
               style="border: 1px solid var(--clr-border);">All</a>
            <?php foreach ($subcats as $sub): ?>
            <a href="<?= e(siteUrl('shop.php?category=' . $sub['slug'])) ?>"
               class="btn btn--sm <?= $categorySlug === $sub['slug'] ? 'btn-primary' : 'btn-ghost' ?>"
               style="border: 1px solid var(--clr-border);"><?= e($sub['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Product Grid -->
        <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="empty-state__icon"><?= icon('search', 64) ?></div>
            <h2 class="empty-state__title">No products found</h2>
            <p class="empty-state__text">We couldn't find any products matching your criteria. Try browsing all products.</p>
            <a href="<?= e(siteUrl('shop.php')) ?>" class="btn btn-primary">Browse All Products</a>
        </div>
        <?php else: ?>
        <div class="grid grid-4 grid-2--mobile">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-card__image">
                            <?php if ($product['is_new']): ?>
                            <span class="badge badge--new">New</span>
                            <?php elseif ($product['sale_price']): ?>
                            <span class="badge badge--sale"><?= discountPercent($product['price'], $product['sale_price']) ?>% OFF</span>
                            <?php endif; ?>
                            <?php if ($product['primary_image']): ?>
                            <img src="<?= e(siteUrl('uploads/products/' . $product['primary_image'])) ?>"
                                 alt="<?= e($product['name']) ?>" loading="lazy">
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
                                aria-label="Add <?= e($product['name']) ?> to cart"
                                onclick="addToCart(<?= (int) $product['id'] ?>, 1, '', '')">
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

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Product pagination">
            <?php
            $queryBase = $_GET;
            unset($queryBase['page']);
            $baseUrl = 'shop.php?' . http_build_query($queryBase) . '&page=';
            ?>

            <a href="<?= e(siteUrl($baseUrl . max(1, $page - 1))) ?>"
               class="pagination__btn <?= $page <= 1 ? 'disabled' : '' ?>"
               <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>
               aria-label="Previous page"><?= icon('arrow-left', 16) ?></a>

            <?php
            // Smart pagination: show max 5 pages around current with ellipsis
            $window = 2; // pages on each side of current
            $start = max(1, $page - $window);
            $end = min($totalPages, $page + $window);

            if ($start > 1): ?>
            <a href="<?= e(siteUrl($baseUrl . 1)) ?>" class="pagination__btn">1</a>
            <?php if ($start > 2): ?><span class="pagination__ellipsis">…</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
            <a href="<?= e(siteUrl($baseUrl . $i)) ?>"
               class="pagination__btn <?= $i === $page ? 'active' : '' ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
            <?php if ($end < $totalPages - 1): ?><span class="pagination__ellipsis">…</span><?php endif; ?>
            <a href="<?= e(siteUrl($baseUrl . $totalPages)) ?>" class="pagination__btn"><?= $totalPages ?></a>
            <?php endif; ?>

            <a href="<?= e(siteUrl($baseUrl . min($totalPages, $page + 1))) ?>"
               class="pagination__btn <?= $page >= $totalPages ? 'disabled' : '' ?>"
               <?= $page >= $totalPages ? 'aria-disabled="true" tabindex="-1"' : '' ?>
               aria-label="Next page"><?= icon('arrow-right', 16) ?></a>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
