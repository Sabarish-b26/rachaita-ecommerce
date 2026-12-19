/**
 * Rachaita — Shop Page JavaScript
 * Sort URL parameter helper.
 */
(function () {
    'use strict';

    // Update query parameter without reloading (used by sort select)
    window.updateQueryParam = function (key, value) {
        const url = new URL(window.location.href);
        url.searchParams.set(key, value);
        url.searchParams.delete('page'); // Reset to page 1 on sort change
        return url.toString();
    };
})();
