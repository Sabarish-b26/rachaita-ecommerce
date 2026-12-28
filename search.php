<?php
/**
 * Rachaita E-Commerce — Search Results Page
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';

$currentPage = 'search';
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$minPriceRaw = is_string($_GET['min_price'] ?? null) ? trim($_GET['min_price']) : '';
$maxPriceRaw = is_string($_GET['max_price'] ?? null) ? trim($_GET['max_price']) : '';
$minPrice = filter_var($minPriceRaw, FILTER_VALIDATE_FLOAT);
$maxPrice = filter_var($maxPriceRaw, FILTER_VALIDATE_FLOAT);
$sizes    = isset($_GET['sizes']) && is_array($_GET['sizes']) ? array_values(array_filter(array_map(fn($v) => is_string($v) ? trim($v) : '', $_GET['sizes']), fn($v) => $v !== '')) : [];
$colors   = isset($_GET['colors']) && is_array($_GET['colors']) ? array_values(array_filter(array_map(fn($v) => is_string($v) ? trim($v) : '', $_GET['colors']), fn($v) => $v !== '')) : [];
$fabrics  = isset($_GET['fabrics']) && is_array($_GET['fabrics']) ? array_values(array_filter(array_map(fn($v) => is_string($v) ? trim($v) : '', $_GET['fabrics']), fn($v) => $v !== '')) : [];

$escapeLike = static function (string $value): string {
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
};

$products = [];
if (mb_strlen($query) >= 2 || $minPrice || $maxPrice || !empty($sizes) || !empty($colors) || !empty($fabrics)) {
    $where = ['p.is_active = 1'];
    $params = [];

    if (mb_strlen($query) >= 2) {
        $searchTerm = '%' . $escapeLike($query) . '%';
        $where[] = '(p.name LIKE ? OR p.short_description LIKE ? OR p.fabric LIKE ? OR p.occasion LIKE ?)';
        array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
    }

    if ($minPrice !== false && $minPrice > 0) {
        $where[] = 'COALESCE(p.sale_price, p.price) >= ?';
        $params[] = $minPrice;
    }
    if ($maxPrice !== false && $maxPrice > 0) {
        $where[] = 'COALESCE(p.sale_price, p.price) <= ?';
        $params[] = $maxPrice;
    }
    if (!empty($sizes)) {
        $sizeClauses = [];
        foreach ($sizes as $s) {
            $sizeClauses[] = 'p.sizes LIKE ?';
            $params[] = '%"' . $escapeLike($s) . '"%';
        }
        $where[] = '(' . implode(' OR ', $sizeClauses) . ')';
    }
    if (!empty($colors)) {
        $colorClauses = [];
        foreach ($colors as $c) {
            $colorClauses[] = 'p.colors LIKE ?';
            $params[] = '%"' . $escapeLike($c) . '"%';
        }
        $where[] = '(' . implode(' OR ', $colorClauses) . ')';
    }
    if (!empty($fabrics)) {
        $fabricClauses = [];
        foreach ($fabrics as $f) {
            $fabricClauses[] = 'p.fabric = ?';
            $params[] = $f;
        }
        $where[] = '(' . implode(' OR ', $fabricClauses) . ')';
    }

    $whereStr = implode(' AND ', $where);

    $products = dbFetchAll(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         WHERE {$whereStr}
         ORDER BY p.name ASC
         LIMIT 40",
        $params
    );
}

$pageSeo = ['title' => ($query ? 'Search: ' . $query : 'Search') . ' — ' . SITE_NAME];

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="heading-lg mb-2">Search Results</h1>
        <?php if ($query): ?>
        <p class="body-lg text-muted mb-6"><?= count($products) ?> result<?= count($products) !== 1 ? 's' : '' ?> for "<?= e($query) ?>"</p>
        <?php endif; ?>

        <!-- Search Results Grid -->
        <div class="shop-layout">
            <button type="button" class="btn btn-ghost shop-sidebar-toggle" aria-expanded="false" aria-controls="shop-sidebar" onclick="const sb=document.getElementById('shop-sidebar');const open=sb.classList.toggle('active');this.setAttribute('aria-expanded',open?'true':'false');">
                <?= icon('filter', 18) ?> Toggle Filters
            </button>

            <aside class="shop-sidebar" id="shop-sidebar">
                <form action="search.php" method="GET" id="filter-form">
                    <?php if ($query): ?>
                        <input type="hidden" name="q" value="<?= e($query) ?>">
                    <?php endif; ?>

                    <div class="filter-group">
                        <h4 class="filter-group__title">Price Range</h4>
                        <div class="filter-price-inputs">
                            <input type="number" name="min_price" min="0" placeholder="Min ₹" aria-label="Minimum price" value="<?= e($minPriceRaw) ?>">
                            <span>-</span>
                            <input type="number" name="max_price" min="0" placeholder="Max ₹" aria-label="Maximum price" value="<?= e($maxPriceRaw) ?>">
                        </div>
                    </div>

                    <div class="filter-group">
                        <h4 class="filter-group__title">Size</h4>
                        <?php foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'] as $s): ?>
                        <label class="filter-checkbox">
                            <input type="checkbox" name="sizes[]" value="<?= e($s) ?>" <?= in_array($s, $sizes) ? 'checked' : '' ?>>
                            <?= e($s) ?>
                        </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="filter-group">
                        <h4 class="filter-group__title">Fabric</h4>
                        <?php foreach (['Cotton', 'Silk', 'Linen', 'Georgette', 'Chiffon', 'Rayon'] as $f): ?>
                        <label class="filter-checkbox">
                            <input type="checkbox" name="fabrics[]" value="<?= e($f) ?>" <?= in_array($f, $fabrics) ? 'checked' : '' ?>>
                            <?= e($f) ?>
                        </label>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%; margin-top: var(--sp-4);">Apply Filters</button>
                    <?php if (!empty($sizes) || !empty($fabrics) || $minPrice || $maxPrice): ?>
                        <a href="search.php<?= $query ? '?q='.e($query) : '' ?>" class="btn btn-ghost mt-2" style="width:100%; text-align:center;">Clear Filters</a>
                    <?php endif; ?>
                </form>
            </aside>

            <div class="shop-main">
                <?php if (empty($products)): ?>
                <div class="empty-state">
                    <div class="empty-state__icon"><?= icon('search', 64) ?></div>
                    <h2 class="empty-state__title"><?= $query ? 'No results found' : 'Search our collection' ?></h2>
                    <p class="empty-state__text"><?= $query ? 'Try adjusting your filters or search term.' : 'Enter a search term to find products.' ?></p>
                    <a href="<?= e(siteUrl('shop.php')) ?>" class="btn btn-primary">Browse All Products</a>
                </div>
                <?php else: ?>
                <div class="grid grid-4 grid-2--mobile">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-card__image">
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
                                <button type="button" class="product-card__quick-add" onclick="addToCart(<?= (int) $product['id'] ?>, 1, '', '')" aria-label="Add <?= e($product['name']) ?> to cart">Add to Cart</button>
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
                <?php endif; ?>
            </div> <!-- end shop-main -->
        </div> <!-- end shop-layout -->
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
