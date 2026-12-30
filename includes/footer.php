    </main>
    <!-- Main Content End -->

    <!-- ═══════════════════════════════════════════════════════
         FOOTER
         ═══════════════════════════════════════════════════════ -->
    <footer class="footer" role="contentinfo">
        <div class="container">
            <div class="footer__grid">
                <!-- Column 1: About -->
                <div class="footer__col">
                    <h3 class="footer__heading">Rachaita</h3>
                    <p class="footer__text">
                        <?= e(SITE_TAGLINE) ?>. Premium clothing for men, women & kids.
                        Handpicked styles delivered to your doorstep.
                    </p>
                    <div class="footer__social">
                        <a href="<?= e(getSetting('instagram_url', '#')) ?>" target="_blank" rel="noopener noreferrer" aria-label="Follow us on Instagram">
                            <?= icon('instagram', 18) ?>
                        </a>
                        <a href="<?= e(buildWhatsAppUrl('Hi! I found you on the website.')) ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp">
                            <?= icon('whatsapp', 18) ?>
                        </a>
                    </div>
                </div>

                <!-- Column 2: Quick Links -->
                <div class="footer__col">
                    <h3 class="footer__heading">Quick Links</h3>
                    <a href="<?= e(siteUrl('shop.php')) ?>" class="footer__link">Shop All</a>
                    <a href="<?= e(siteUrl('shop.php?filter=new')) ?>" class="footer__link">New Arrivals</a>
                    <a href="<?= e(siteUrl('about.php')) ?>" class="footer__link">About Us</a>
                    <a href="<?= e(siteUrl('contact.php')) ?>" class="footer__link">Contact</a>
                </div>

                <!-- Column 3: Categories -->
                <div class="footer__col">
                    <h3 class="footer__heading">Categories</h3>
                    <?php
                    // $categoryTree is already loaded by header.php — no redundant DB call
                    foreach ($categoryTree as $cat):
                    ?>
                    <a href="<?= e(siteUrl('shop.php?category=' . $cat['slug'])) ?>" class="footer__link"><?= e($cat['name']) ?></a>
                    <?php endforeach; ?>
                </div>

                <!-- Column 4: Contact -->
                <div class="footer__col">
                    <h3 class="footer__heading">Get in Touch</h3>
                    <a href="tel:<?= e(str_replace(' ', '', getSetting('contact_phone', ''))) ?>" class="footer__link">
                        <?= icon('phone', 14) ?> <?= e(getSetting('contact_phone', '+91 XXXXX XXXXX')) ?>
                    </a>
                    <a href="<?= e(buildWhatsAppUrl('Hi! I have a question.')) ?>" target="_blank" rel="noopener noreferrer" class="footer__link">
                        <?= icon('whatsapp', 14) ?> WhatsApp Us
                    </a>
                    <a href="mailto:<?= e(getSetting('contact_email', 'hello@rachaita.com')) ?>" class="footer__link">
                        <?= icon('email', 14) ?> <?= e(getSetting('contact_email', 'hello@rachaita.com')) ?>
                    </a>
                    <p class="footer__link" style="cursor:default;">
                        <?= icon('location', 14) ?> <?= e(getSetting('address', 'Your business address')) ?>
                    </p>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div class="footer__bottom">
                <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?> — <?= e(SITE_TAGLINE) ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- ═══════════════════════════════════════════════════════
         WHATSAPP FLOATING BUTTON
         ═══════════════════════════════════════════════════════ -->
    <a href="<?= e(buildWhatsAppUrl('Hi! I am browsing your store. I have a question.')) ?>"
       target="_blank"
       rel="noopener noreferrer"
       class="whatsapp-float pulse"
       id="whatsapp-float"
       aria-label="Chat on WhatsApp">
        <?= icon('whatsapp', 28) ?>
    </a>

    <!-- ═══════════════════════════════════════════════════════
         EXIT INTENT POPUP
         ═══════════════════════════════════════════════════════ -->
    <div class="popup-overlay" id="exit-popup" role="dialog" aria-modal="true" aria-labelledby="popup-title" aria-hidden="true">
        <div class="popup">
            <button type="button" class="popup__close" id="popup-close" aria-label="Close popup">
                <?= icon('close', 20) ?>
            </button>
            <div class="popup__icon">
                <?= icon('whatsapp', 64) ?>
            </div>
            <h3 class="popup__title" id="popup-title">Have questions?</h3>
            <p class="popup__text">Chat with us on WhatsApp! We're happy to help you find the perfect outfit for any occasion.</p>
            <div class="popup__cta">
                <a href="<?= e(buildWhatsAppUrl('Hi! I was browsing your store and need some help.')) ?>"
                   target="_blank" rel="noopener noreferrer"
                   class="btn btn-whatsapp btn--full btn--lg">
                    <?= icon('whatsapp', 22) ?>
                    Chat with Us
                </a>
            </div>
            <button type="button" class="popup__decline" id="popup-decline">No thanks, I'm just browsing</button>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         SCRIPTS
         ═══════════════════════════════════════════════════════ -->
    <script src="<?= e(siteUrl('assets/js/app.js')) ?>" defer></script>
    <?php if (!empty($pageScripts)): ?>
    <?php foreach ((array) $pageScripts as $script): ?>
    <script src="<?= e(siteUrl($script)) ?>" defer></script>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- Page-specific schema markup -->
    <?php if (!empty($pageSchema)): ?>
    <?= $pageSchema ?>
    <?php endif; ?>
</body>
</html>
