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
        await origRemove(key);
        setTimeout(() => window.location.reload(), 500);
    };

    window.updateCartQty = async function (key, quantity) {
        await origUpdate(key, quantity);
        setTimeout(() => window.location.reload(), 500);
    };
})();
