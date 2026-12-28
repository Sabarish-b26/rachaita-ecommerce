<?php
/**
 * Rachaita E-Commerce — SEO Helper Functions
 *
 * Generates meta tags, Open Graph tags, canonical URLs, and other SEO elements.
 * Applied skills: seo-audit, geo-fundamentals
 */

require_once __DIR__ . '/functions.php';

/**
 * Render all SEO meta tags for a page.
 *
 * @param array $seo Associative array with keys:
 *   'title'       => Page title
 *   'description' => Meta description (max 160 chars)
 *   'canonical'   => Canonical URL (defaults to current URL)
 *   'og_image'    => Open Graph image URL
 *   'og_type'     => Open Graph type (default: 'website')
 *   'noindex'     => bool — add noindex (for admin/private pages)
 * @return string HTML meta tags
 */
function renderMeta(array $seo = []): string
{
    $title = e($seo['title'] ?? SITE_NAME . ' — ' . SITE_TAGLINE);
    $description = e(truncate($seo['description'] ?? 'Discover premium clothing for men, women & kids at Rachaita. Shop the latest styles with WhatsApp ordering and free delivery on all orders.', 160));
    $canonical = e($seo['canonical'] ?? getCurrentUrl());
    $ogImage = e($seo['og_image'] ?? siteUrl('assets/images/og/default-og.png'));
    $ogType = e($seo['og_type'] ?? 'website');
    $siteName = e(SITE_NAME);

    $html = '';

    // Title
    $html .= "<title>{$title}</title>\n";

    // Core meta
    $html .= "<meta name=\"description\" content=\"{$description}\">\n";
    $html .= "<link rel=\"canonical\" href=\"{$canonical}\">\n";

    // Noindex for private pages
    if (!empty($seo['noindex'])) {
        $html .= "<meta name=\"robots\" content=\"noindex, nofollow\">\n";
    }

    // Open Graph
    $html .= "<meta property=\"og:type\" content=\"{$ogType}\">\n";
    $html .= "<meta property=\"og:title\" content=\"{$title}\">\n";
    $html .= "<meta property=\"og:description\" content=\"{$description}\">\n";
    $html .= "<meta property=\"og:url\" content=\"{$canonical}\">\n";
    $html .= "<meta property=\"og:image\" content=\"{$ogImage}\">\n";
    $html .= "<meta property=\"og:site_name\" content=\"{$siteName}\">\n";
    $html .= "<meta property=\"og:locale\" content=\"en_IN\">\n";

    // Twitter Card
    $html .= "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
    $html .= "<meta name=\"twitter:title\" content=\"{$title}\">\n";
    $html .= "<meta name=\"twitter:description\" content=\"{$description}\">\n";
    $html .= "<meta name=\"twitter:image\" content=\"{$ogImage}\">\n";

    return $html;
}

/**
 * Render product-specific meta tags with structured data hints.
 *
 * @param array $product Product data from database
 * @return string HTML meta tags
 */
function renderProductMeta(array $product): string
{
    $price = $product['sale_price'] ?? $product['price'];
    $description = !empty($product['short_description'])
        ? $product['short_description']
        : truncate(strip_tags($product['description'] ?? ''), 160);

    $primaryImage = getProductPrimaryImage((int) $product['id']);
    $imageUrl = $primaryImage
        ? siteUrl('uploads/products/' . $primaryImage)
        : siteUrl('assets/images/og/default-og.png');

    return renderMeta([
        'title'       => $product['name'] . ' — ' . SITE_NAME,
        'description' => $description . ' ' . formatPrice($price) . '. Order on WhatsApp.',
        'canonical'   => siteUrl('product.php?slug=' . $product['slug']),
        'og_image'    => $imageUrl,
        'og_type'     => 'product',
    ]);
}

/**
 * Get the current page URL (clean, without query string noise).
 *
 * @return string
 */
function getCurrentUrl(): string
{
    // Build from the configured SITE_URL so a spoofed Host header cannot
    // be reflected into canonical / Open Graph URLs.
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    if (!is_string($uri) || $uri === '' || $uri[0] !== '/') {
        $uri = '/';
    }
    return rtrim(SITE_URL, '/') . $uri;
}

/**
 * Render breadcrumb HTML.
 *
 * @param array $items Array of ['label' => ..., 'url' => ...] (last item has no url)
 * @return string HTML breadcrumb nav
 */
function renderBreadcrumbs(array $items): string
{
    if (empty($items)) {
        return '';
    }

    $html = '<nav class="breadcrumbs" aria-label="Breadcrumb">';
    $html .= '<ol class="breadcrumbs__list">';

    foreach ($items as $i => $item) {
        $isLast = ($i === count($items) - 1);
        $html .= '<li class="breadcrumbs__item">';

        if ($isLast || empty($item['url'])) {
            $html .= '<span class="breadcrumbs__current" aria-current="page">' . e($item['label']) . '</span>';
        } else {
            $html .= '<a href="' . e($item['url']) . '" class="breadcrumbs__link">' . e($item['label']) . '</a>';
            $html .= '<span class="breadcrumbs__separator" aria-hidden="true">›</span>';
        }

        $html .= '</li>';
    }

    $html .= '</ol>';
    $html .= '</nav>';

    return $html;
}
