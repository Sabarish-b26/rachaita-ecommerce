<?php
/**
 * Rachaita E-Commerce — About Page
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$currentPage = 'about';
$pageSeo = [
    'title'       => 'About Us — ' . SITE_NAME,
    'description' => 'Learn about Rachaita — our story, values, and commitment to bringing you premium clothing for men, women & kids.',
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="section--lg">
    <div class="container" style="max-width: 800px;">
        <div class="text-center mb-8 reveal">
            <span class="section-label">Our Story</span>
            <h1 class="heading-xl">About Rachaita</h1>
        </div>

        <div class="reveal">
            <p class="body-lg text-muted mb-5" style="text-align:center; max-width:600px; margin-left:auto; margin-right:auto;">
                Rachaita was born from a simple idea — everyone deserves access to quality clothing that makes them feel confident, without breaking the bank.
            </p>
        </div>

        <div class="reveal mt-8">
            <h2 class="heading-md mb-4">What We Believe</h2>
            <p class="body-lg text-muted mb-5">
                We believe that style isn't about trends — it's about finding pieces that feel like you. That's why we curate our collection carefully, choosing fabrics that feel premium and designs that work for real life.
            </p>
            <p class="body-lg text-muted mb-5">
                From everyday essentials to festive favourites, from kids' playwear to formal elegance — we bring together clothing for the whole family under one roof.
            </p>
        </div>

        <div class="reveal mt-8">
            <h2 class="heading-md mb-4">How We Work</h2>
            <p class="body-lg text-muted mb-5">
                Shopping with Rachaita is designed to be simple. Browse our collection, add what you love to your cart, and place your order through WhatsApp. We'll confirm your order, arrange delivery, and make sure everything arrives just right.
            </p>
        </div>

        <div class="usp-grid mt-8 reveal-stagger">
            <div class="usp-card reveal">
                <div class="usp-card__icon"><?= icon('heart', 48) ?></div>
                <h3 class="usp-card__title">Curated with Care</h3>
                <p class="usp-card__text">Every piece is handpicked for quality and style.</p>
            </div>
            <div class="usp-card reveal">
                <div class="usp-card__icon"><?= icon('user', 48) ?></div>
                <h3 class="usp-card__title">For Everyone</h3>
                <p class="usp-card__text">Men, women, and kids — style for the whole family.</p>
            </div>
            <div class="usp-card reveal">
                <div class="usp-card__icon"><?= icon('whatsapp', 48) ?></div>
                <h3 class="usp-card__title">Personal Touch</h3>
                <p class="usp-card__text">Chat with us on WhatsApp for personalized help.</p>
            </div>
            <div class="usp-card reveal">
                <div class="usp-card__icon"><?= icon('tag', 48) ?></div>
                <h3 class="usp-card__title">Fair Pricing</h3>
                <p class="usp-card__text">Premium quality at prices that make sense.</p>
            </div>
        </div>

        <div class="text-center mt-8 reveal">
            <a href="<?= e(siteUrl('shop.php')) ?>" class="btn btn-primary btn--lg">
                Explore Our Collection
                <?= icon('arrow-right', 18) ?>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
