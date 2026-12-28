<?php
/**
 * Rachaita E-Commerce — JSON-LD Schema Generators
 *
 * Generates structured data for Google rich results.
 * Applied skill: schema-markup
 */

require_once __DIR__ . '/functions.php';

/**
 * Render a JSON-LD script tag.
 *
 * @param array $data Schema data
 * @return string HTML script tag
 */
function renderJsonLd(array $data): string
{
    return '<script type="application/ld+json">'
         . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
         . '</script>' . "\n";
}

/**
 * Generate Organization + WebSite schema (for homepage).
 *
 * @return string JSON-LD script tag
 */
function schemaOrganization(): string
{
    $data = [
        '@context' => 'https://schema.org',
        '@graph'   => [
            [
                '@type'        => 'Organization',
                'name'         => SITE_NAME,
                'url'          => SITE_URL,
                'description'  => 'Premium clothing for men, women & kids',
                'contactPoint' => [
                    '@type'       => 'ContactPoint',
                    'telephone'   => getSetting('contact_phone', '+91 XXXXX XXXXX'),
                    'contactType' => 'customer service',
                ],
                'sameAs' => array_filter([
                    getSetting('instagram_url'),
                ]),
            ],
            [
                '@type'           => 'WebSite',
                'name'            => SITE_NAME,
                'url'             => SITE_URL,
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => SITE_URL . '/search.php?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ];

    return renderJsonLd($data);
}

/**
 * Generate Product schema for a product page.
 *
 * @param array $product Product data from database
 * @return string JSON-LD script tag
 */
function schemaProduct(array $product): string
{
    $images = getProductImages((int) $product['id']);
    $imageUrls = array_map(function ($img) {
        return siteUrl('uploads/products/' . $img['image_path']);
    }, $images);

    if (empty($imageUrls)) {
        $imageUrls = [siteUrl('assets/images/og/default-og.png')];
    }

    $price = $product['sale_price'] ?: $product['price'];
    $inStock = ((int) ($product['stock_quantity'] ?? 0)) > 0;

    $data = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => $product['name'],
        'description' => $product['short_description'] ?? strip_tags($product['description'] ?? ''),
        'image'       => $imageUrls,
        'brand'       => [
            '@type' => 'Brand',
            'name'  => SITE_NAME,
        ],
        'offers' => [
            '@type'         => 'Offer',
            'price'         => number_format((float) $price, 2, '.', ''),
            'priceCurrency' => 'INR',
            'availability'  => $inStock
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
            'url' => siteUrl('product.php?slug=' . $product['slug']),
        ],
    ];

    if (!empty($product['sku'])) {
        $data['sku'] = $product['sku'];
    }

    return renderJsonLd($data);
}

/**
 * Generate BreadcrumbList schema.
 *
 * @param array $items Array of ['label' => ..., 'url' => ...]
 * @return string JSON-LD script tag
 */
function schemaBreadcrumbs(array $items): string
{
    $listItems = [];
    foreach ($items as $i => $item) {
        $entry = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => $item['label'],
        ];
        if (!empty($item['url'])) {
            $entry['item'] = $item['url'];
        }
        $listItems[] = $entry;
    }

    $data = [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => $listItems,
    ];

    return renderJsonLd($data);
}
