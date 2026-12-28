/**
 * Rachaita — Cart Page JavaScript
 * After cart operations (handled by global app.js), reload page.
 */
(function () {
    'use strict';

    // Override the global remove/update to reload the page after action
    const origRemove = window.removeFromCart;
    const origUpdate = window.updateCartQty;

    window.removeFromCart = async function (key) {
        const ok = await origRemove(key);
        if (ok) {
            setTimeout(() => window.location.reload(), 500);
        }
        return ok;
    };

    window.updateCartQty = async function (key, quantity) {
        const ok = await origUpdate(key, quantity);
        if (ok) {
            setTimeout(() => window.location.reload(), 500);
        }
        return ok;
    };
})();
