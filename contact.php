<?php
/**
 * Rachaita E-Commerce — Contact Page
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$currentPage = 'contact';
$pageSeo = [
    'title'       => 'Contact Us — ' . SITE_NAME,
    'description' => 'Get in touch with Rachaita. Reach us via WhatsApp, phone, email, or through our contact form. We\'re here to help!',
];
$pageScripts = ['assets/js/contact.js'];

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width: 900px;">
        <div class="text-center mb-8 reveal">
            <span class="section-label">Get in Touch</span>
            <h1 class="heading-lg">Contact Us</h1>
            <p class="body-lg text-muted mt-3">Have a question? We'd love to hear from you.</p>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: var(--sp-8);">

            <!-- Contact Info -->
            <div class="reveal">
                <h2 class="heading-sm mb-5">Reach Out</h2>

                <div style="display:flex;gap:var(--sp-3);align-items:start;margin-bottom:var(--sp-5);">
                    <div style="color:var(--clr-accent);flex-shrink:0;margin-top:2px;"><?= icon('whatsapp', 24) ?></div>
                    <div>
                        <h3 style="font-weight:var(--fw-semibold);margin-bottom:var(--sp-1);">WhatsApp</h3>
                        <a href="<?= e(buildWhatsAppUrl('Hi! I have a question.')) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--clr-whatsapp);">
                            Chat with us →
                        </a>
                    </div>
                </div>

                <div style="display:flex;gap:var(--sp-3);align-items:start;margin-bottom:var(--sp-5);">
                    <div style="color:var(--clr-accent);flex-shrink:0;margin-top:2px;"><?= icon('phone', 24) ?></div>
                    <div>
                        <h3 style="font-weight:var(--fw-semibold);margin-bottom:var(--sp-1);">Phone</h3>
                        <a href="tel:<?= e(str_replace(' ', '', getSetting('contact_phone', ''))) ?>"><?= e(getSetting('contact_phone', '+91 XXXXX XXXXX')) ?></a>
                    </div>
                </div>

                <div style="display:flex;gap:var(--sp-3);align-items:start;margin-bottom:var(--sp-5);">
                    <div style="color:var(--clr-accent);flex-shrink:0;margin-top:2px;"><?= icon('email', 24) ?></div>
                    <div>
                        <h3 style="font-weight:var(--fw-semibold);margin-bottom:var(--sp-1);">Email</h3>
                        <a href="mailto:<?= e(getSetting('contact_email', 'hello@rachaita.com')) ?>"><?= e(getSetting('contact_email', 'hello@rachaita.com')) ?></a>
                    </div>
                </div>

                <div style="display:flex;gap:var(--sp-3);align-items:start;">
                    <div style="color:var(--clr-accent);flex-shrink:0;margin-top:2px;"><?= icon('location', 24) ?></div>
                    <div>
                        <h3 style="font-weight:var(--fw-semibold);margin-bottom:var(--sp-1);">Address</h3>
                        <p class="text-muted"><?= e(getSetting('address', 'Your business address here')) ?></p>
                    </div>
                </div>

                <div class="mt-6">
                    <a href="<?= e(buildWhatsAppUrl('Hi! I need help with an order.')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn--full">
                        <?= icon('whatsapp', 20) ?>
                        Quick Chat on WhatsApp
                    </a>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="reveal">
                <h2 class="heading-sm mb-5">Send a Message</h2>

                <form id="contact-form" novalidate>
                    <div class="form-group">
                        <label class="form-label" for="contact-name">Name *</label>
                        <input type="text" id="contact-name" name="name" class="form-input"
                               placeholder="Your full name" required minlength="2" maxlength="100" autocomplete="name">
                        <span class="form-error" id="error-name" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="contact-email">Email *</label>
                        <input type="email" id="contact-email" name="email" class="form-input"
                               placeholder="your@email.com" required autocomplete="email">
                        <span class="form-error" id="error-email" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="contact-phone">Phone</label>
                        <input type="tel" id="contact-phone" name="phone" class="form-input"
                               placeholder="10-digit number" maxlength="15" autocomplete="tel">
                        <span class="form-error" id="error-phone" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="contact-message">Message *</label>
                        <textarea id="contact-message" name="message" class="form-textarea"
                                  placeholder="How can we help you?" required minlength="10" maxlength="2000" rows="5"></textarea>
                        <span class="form-error" id="error-message" role="alert"></span>
                        <span class="form-hint"><span id="char-count">0</span>/2000</span>
                    </div>

                    <button type="submit" class="btn btn-primary btn--full" id="contact-submit">
                        Send Message
                    </button>

                    <div id="contact-success" role="status" style="display:none; margin-top:var(--sp-4); padding:var(--sp-4); background:rgba(45,106,79,0.1); border-radius:var(--radius-md); text-align:center; color:var(--clr-success);">
                        <p style="font-weight:var(--fw-semibold);">✓ Message sent successfully!</p>
                        <p class="body-sm mt-1">We'll get back to you within 24 hours.</p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<style>
@media (max-width: 767px) {
    .container > div[style*="grid-template-columns: 1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
