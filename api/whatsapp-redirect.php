<?php
/**
 * API: WhatsApp Redirect
 * GET — builds WhatsApp URL from cart and redirects
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart-functions.php';

$message = buildCartWhatsAppMessage();

if (empty($message)) {
    redirect(siteUrl('cart.php'));
}

$whatsappUrl = buildWhatsAppUrl($message);



redirect($whatsappUrl);
