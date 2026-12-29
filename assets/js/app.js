/**
 * Rachaita E-Commerce — Global JavaScript
 *
 * Navigation, cart sidebar, search, toasts, scroll effects,
 * announcement bar, exit-intent popup, and CSRF handling.
 */

(function () {
    'use strict';

    // ──────────────────────────────────────────────────────────
    // Config
    // ──────────────────────────────────────────────────────────
    const SITE_URL = document.querySelector('meta[name="site-url"]')?.content || '';
    const CSRF_TOKEN = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    // ──────────────────────────────────────────────────────────
    // DOM Cache
    // ──────────────────────────────────────────────────────────
    const $ = (sel) => document.querySelector(sel);
    const $$ = (sel) => document.querySelectorAll(sel);

    // ──────────────────────────────────────────────────────────
    // Utility: AJAX Helper
    // ──────────────────────────────────────────────────────────
    async function apiRequest(url, options = {}) {
        const defaults = {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': CSRF_TOKEN(),
                'Content-Type': 'application/json',
            },
        };
        const config = { ...defaults, ...options };
        if (options.headers) {
            config.headers = { ...defaults.headers, ...options.headers };
        }
        // Drop headers explicitly set to undefined (e.g. GET requests without Content-Type)
        Object.keys(config.headers).forEach((k) => {
            if (config.headers[k] === undefined) delete config.headers[k];
        });

        try {
            const response = await fetch(url, config);
            let data = {};
            try { data = await response.json(); } catch (e) { data = {}; }

            // Update CSRF token if returned (including on error responses)
            if (data.csrf_token) {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.content = data.csrf_token;
            }

            if (!response.ok) {
                throw new Error(data.error || 'Something went wrong');
            }
            return data;
        } catch (err) {
            showToast(err.message || 'Something went wrong', 'error');
            throw err;
        }
    }

    // ──────────────────────────────────────────────────────────
    // Navigation — Sticky & Scroll Effects
    // ──────────────────────────────────────────────────────────
    function initNav() {
        const nav = $('#main-nav');
        if (!nav) return;

        let lastScroll = 0;

        window.addEventListener('scroll', () => {
            const scrollY = window.scrollY;
            if (scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
            lastScroll = scrollY;
        }, { passive: true });
    }

    // ──────────────────────────────────────────────────────────
    // Mobile Menu
    // ──────────────────────────────────────────────────────────
    function initMobileMenu() {
        const toggle = $('#menu-toggle');
        const close = $('#menu-close');
        const menu = $('#mobile-menu');

        if (!toggle || !menu) return;

        let lastFocused = null;

        function openMenu() {
            lastFocused = document.activeElement;
            menu.classList.add('open');
            menu.setAttribute('aria-hidden', 'false');
            toggle.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            const firstLink = menu.querySelector('a, button');
            if (firstLink) setTimeout(() => firstLink.focus(), 50);
        }

        function closeMenu() {
            menu.classList.remove('open');
            menu.setAttribute('aria-hidden', 'true');
            toggle.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
            if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
        }

        toggle.addEventListener('click', openMenu);
        if (close) close.addEventListener('click', closeMenu);

        // Close when clicking a navigation link
        menu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                menu.classList.remove('open');
                menu.setAttribute('aria-hidden', 'true');
                toggle.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            });
        });

        // Close on escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && menu.classList.contains('open')) {
                closeMenu();
            }
        });
    }

    // ──────────────────────────────────────────────────────────
    // Search Overlay
    // ──────────────────────────────────────────────────────────
    function initSearch() {
        const toggle = $('#search-toggle');
        const overlay = $('#search-overlay');
        const input = $('#search-input');
        const results = $('#search-results');
        const closeBtn = $('#search-close');

        if (!toggle || !overlay) return;

        let lastFocused = null;

        function openSearch() {
            lastFocused = document.activeElement;
            overlay.classList.add('active');
            overlay.setAttribute('aria-hidden', 'false');
            toggle.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            setTimeout(() => input?.focus(), 100);
        }

        function closeSearch() {
            overlay.classList.remove('active');
            overlay.setAttribute('aria-hidden', 'true');
            toggle.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
            if (input) input.value = '';
            if (results) results.innerHTML = '';
            if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
        }

        toggle.addEventListener('click', openSearch);
        if (closeBtn) closeBtn.addEventListener('click', closeSearch);
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeSearch();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && overlay.classList.contains('active')) {
                closeSearch();
            }
        });

        // Live search with debounce
        let searchTimeout;
        if (input) {
            input.addEventListener('input', () => {
                clearTimeout(searchTimeout);
                const query = input.value.trim();
                if (query.length < 2) {
                    if (results) results.innerHTML = '';
                    return;
                }
                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 300);
            });
        }
    }

    async function performSearch(query) {
        const results = $('#search-results');
        if (!results) return;

        try {
            const data = await apiRequest(`${SITE_URL}/api/search.php?q=${encodeURIComponent(query)}`, {
                method: 'GET',
                headers: { 'Content-Type': undefined },
            });

            if (data.products && data.products.length > 0) {
                results.innerHTML = data.products.map(p => `
                    <a href="${SITE_URL}/product.php?slug=${encodeURIComponent(p.slug)}" class="search-result-item" style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--clr-border-light);text-decoration:none;color:inherit;">
                        ${p.image ? `<img src="${SITE_URL}/uploads/products/${p.image}" alt="${escapeHtml(p.name)}" style="width:48px;height:64px;object-fit:cover;border-radius:6px;">` : `<div style="width:48px;height:64px;background:var(--clr-bg-alt);border-radius:6px;display:flex;align-items:center;justify-content:center;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color:var(--clr-text-muted)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg></div>`}
                        <div>
                            <div style="font-weight:500;font-size:14px;">${escapeHtml(p.name)}</div>
                            <div style="font-family:var(--ff-accent);color:var(--clr-primary);margin-top:4px;">${p.price_formatted}</div>
                        </div>
                    </a>
                `).join('');
            } else {
                results.innerHTML = '<p style="text-align:center;padding:24px;color:var(--clr-text-muted);">No products found for "' + escapeHtml(query) + '"</p>';
            }
        } catch (err) {
            // Error already shown via toast
        }
    }

    // ──────────────────────────────────────────────────────────
    // Cart Sidebar
    // ──────────────────────────────────────────────────────────
    function initCartSidebar() {
        const toggle = $('#cart-toggle');
        const close = $('#cart-close');
        const overlay = $('#cart-overlay');
        const sidebar = $('#cart-sidebar');

        if (!toggle || !sidebar) return;

        let lastFocused = null;

        window.openCart = function() {
            lastFocused = document.activeElement;
            overlay?.classList.add('open');
            sidebar.classList.add('open');
            sidebar.setAttribute('aria-hidden', 'false');
            toggle.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
            refreshCartSidebar();
            if (close) setTimeout(() => close.focus(), 50);
        };

        window.closeCart = function() {
            overlay?.classList.remove('open');
            sidebar.classList.remove('open');
            sidebar.setAttribute('aria-hidden', 'true');
            toggle.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
            if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
        };

        toggle.addEventListener('click', openCart);
        if (close) close.addEventListener('click', closeCart);
        if (overlay) overlay.addEventListener('click', closeCart);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar.classList.contains('open')) {
                closeCart();
            }
        });
    }

    // Refresh cart sidebar contents via AJAX
    async function refreshCartSidebar() {
        try {
            const data = await apiRequest(`${SITE_URL}/api/cart-get.php`, {
                method: 'GET',
                headers: { 'Content-Type': undefined },
            });

            const itemsContainer = $('#cart-sidebar-items');
            const footer = $('#cart-sidebar-footer');
            const badge = $('#cart-badge');
            const count = $('#cart-sidebar-count');
            const total = $('#cart-sidebar-total');

            if (!data.items || data.items.length === 0) {
                if (itemsContainer) itemsContainer.innerHTML = `
                    <div class="empty-state" id="cart-empty">
                        <div class="empty-state__icon"><svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 2H3.74001C4.82001 2 5.67 2.93 5.58 4L4.75 13.96C4.61 15.59 5.89999 16.99 7.53999 16.99H18.19C19.63 16.99 20.89 15.81 21 14.38L21.54 6.88C21.66 5.22 20.4 3.87 18.73 3.87H5.82001"/></svg></div>
                        <h3 class="empty-state__title">Your cart is empty</h3>
                        <p class="empty-state__text">Start exploring our collection!</p>
                        <a href="${SITE_URL}/shop.php" class="btn btn-primary">Browse Collection</a>
                    </div>`;
                if (footer) footer.style.display = 'none';
                if (badge) { badge.textContent = ''; badge.dataset.count = '0'; }
                if (count) count.textContent = '0';
                return;
            }

            // Render items
            if (itemsContainer) {
                itemsContainer.innerHTML = data.items.map(item => `
                    <div class="cart-item" data-key="${escapeHtml(item.key)}">
                        ${item.image ? `<img src="${SITE_URL}/uploads/products/${item.image}" alt="${escapeHtml(item.name)}" class="cart-item__image">` : `<div class="cart-item__image" style="background:var(--clr-bg-alt);display:flex;align-items:center;justify-content:center;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color:var(--clr-text-muted)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg></div>`}
                        <div class="cart-item__info">
                            <div class="cart-item__name">${escapeHtml(item.name)}</div>
                            <div class="cart-item__meta">${item.size ? 'Size: ' + escapeHtml(item.size) : ''}${item.size && item.color ? ' | ' : ''}${item.color ? 'Color: ' + escapeHtml(item.color) : ''}</div>
                            <div class="cart-item__price">${item.price_formatted}</div>
                            <div class="qty-control mt-2">
                                <button type="button" class="qty-control__btn" onclick="updateCartQty('${escapeHtml(item.key)}', ${item.quantity - 1})" aria-label="Decrease quantity">−</button>
                                <span class="qty-control__value">${item.quantity}</span>
                                <button type="button" class="qty-control__btn" onclick="updateCartQty('${escapeHtml(item.key)}', ${item.quantity + 1})" aria-label="Increase quantity">+</button>
                            </div>
                        </div>
                        <button type="button" class="cart-item__remove" onclick="removeFromCart('${escapeHtml(item.key)}')" aria-label="Remove ${escapeHtml(item.name)}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 5.97998C17.67 5.64998 14.32 5.47998 10.98 5.47998C9 5.47998 7.02 5.57998 5.04 5.77998L3 5.97998"/><path d="M8.5 4.97L8.72 3.66C8.88 2.71 9 2 10.69 2H13.31C15 2 15.13 2.75 15.28 3.67L15.5 4.97"/><path d="M18.85 9.14001L18.2 19.21C18.09 20.78 18 22 15.21 22H8.79C6 22 5.91 20.78 5.8 19.21L5.15 9.14001"/></svg>
                        </button>
                    </div>
                `).join('');
            }

            // Update totals
            if (footer) footer.style.display = '';
            if (badge) { badge.textContent = data.total_items; badge.dataset.count = data.total_items; }
            if (count) count.textContent = data.total_items;
            if (total) total.textContent = data.total_formatted;
        } catch (err) {
            // Silent fail for cart refresh
        }
    }

    // Global cart functions
    window.addToCart = async function (productId, quantity, size, color) {
        try {
            const data = await apiRequest(`${SITE_URL}/api/cart-add.php`, {
                body: JSON.stringify({ product_id: productId, quantity, size, color }),
            });
            showToast(data.message || 'Added to cart!', 'success');
            updateCartBadge(data.total_items);
            if (typeof window.openCart === 'function') {
                window.openCart();
            } else {
                refreshCartSidebar();
            }
        } catch (err) {
            // Error handled in apiRequest
        }
    };

    window.updateCartQty = async function (key, quantity) {
        if (quantity < 1) {
            return removeFromCart(key);
        }
        let ok = false;
        try {
            await apiRequest(`${SITE_URL}/api/cart-update.php`, {
                body: JSON.stringify({ key, quantity }),
            });
            ok = true;
        } catch (err) {
            // Error toast already shown (e.g. item no longer available)
        }
        refreshCartSidebar();
        return ok;
    };

    window.removeFromCart = async function (key) {
        try {
            await apiRequest(`${SITE_URL}/api/cart-remove.php`, {
                body: JSON.stringify({ key }),
            });
            showToast('Item removed from cart', 'info');
            refreshCartSidebar();
            return true;
        } catch (err) {
            return false;
        }
    };

    function updateCartBadge(count) {
        const badge = $('#cart-badge');
        if (badge) {
            badge.textContent = count > 0 ? count : '';
            badge.dataset.count = count;
        }
    }

    // ──────────────────────────────────────────────────────────
    // Toast Notifications
    // ──────────────────────────────────────────────────────────
    window.showToast = function (message, type = 'success', duration = 3000) {
        const container = $('#toast-container');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast toast--${type}`;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
        toast.innerHTML = `
            <span class="toast__message">${escapeHtml(message)}</span>
            <button type="button" class="toast__close" aria-label="Close notification">&times;</button>
        `;

        container.appendChild(toast);

        // Close button
        toast.querySelector('.toast__close')?.addEventListener('click', () => {
            toast.remove();
        });

        // Auto-dismiss
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    };

    // ──────────────────────────────────────────────────────────
    // Announcement Bar
    // ──────────────────────────────────────────────────────────
    function initAnnouncementBar() {
        const bar = $('#announcement-bar');
        const closeBtn = $('#close-announcement');

        if (!bar || !closeBtn) return;

        // Check if dismissed (storage can throw in restricted contexts)
        try {
            if (localStorage.getItem('announcement_dismissed') === 'true') {
                bar.classList.add('hidden');
                return;
            }
        } catch (err) {}

        closeBtn.addEventListener('click', () => {
            bar.classList.add('hidden');
            try { localStorage.setItem('announcement_dismissed', 'true'); } catch (err) {}
        });
    }

    // ──────────────────────────────────────────────────────────
    // Exit Intent Popup
    // ──────────────────────────────────────────────────────────
    function initExitPopup() {
        const popup = $('#exit-popup');
        const closeBtn = $('#popup-close');
        const declineBtn = $('#popup-decline');

        if (!popup) return;

        // Only show once per session and after 30 seconds
        try {
            if (sessionStorage.getItem('exit_popup_shown') === 'true') return;
        } catch (err) {}

        let lastFocused = null;
        let hasShown = false;

        function showPopup() {
            if (hasShown) return;
            hasShown = true;
            lastFocused = document.activeElement;
            popup.classList.add('active');
            popup.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            try { sessionStorage.setItem('exit_popup_shown', 'true'); } catch (err) {}
            if (closeBtn) setTimeout(() => closeBtn.focus(), 50);
        }

        function closePopup() {
            popup.classList.remove('active');
            popup.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && popup.classList.contains('active')) {
                closePopup();
            }
        });

        // Show on mouse leaving viewport (desktop exit intent)
        document.addEventListener('mouseout', (e) => {
            if (e.clientY <= 0 && !hasShown) {
                // Wait 30 seconds from page load before allowing popup
                if (performance.now() > 30000) {
                    showPopup();
                }
            }
        });

        if (closeBtn) closeBtn.addEventListener('click', closePopup);
        if (declineBtn) declineBtn.addEventListener('click', closePopup);

        popup.addEventListener('click', (e) => {
            if (e.target === popup) closePopup();
        });
    }

    // ──────────────────────────────────────────────────────────
    // Scroll Reveal Animation
    // ──────────────────────────────────────────────────────────
    function initScrollReveal() {
        const reveals = $$('.reveal');
        if (reveals.length === 0) return;

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            reveals.forEach(el => el.classList.add('revealed'));
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px',
        });

        reveals.forEach(el => observer.observe(el));
    }

    // ──────────────────────────────────────────────────────────
    // Utility: HTML Escape (for XSS prevention in JS)
    // ──────────────────────────────────────────────────────────
    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const div = document.createElement('div');
        div.textContent = String(text);
        return div.innerHTML;
    }
    window.escapeHtml = escapeHtml;

    // ──────────────────────────────────────────────────────────
    // Initialize Everything
    // ──────────────────────────────────────────────────────────
    document.addEventListener('DOMContentLoaded', () => {
        initNav();
        initMobileMenu();
        initSearch();
        initCartSidebar();
        initAnnouncementBar();
        initExitPopup();
        initScrollReveal();
    });

})();
