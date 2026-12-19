/**
 * Rachaita — Product Page JavaScript
 * Gallery, size/color selectors, quantity, sticky CTA.
 */
(function () {
    'use strict';

    let selectedSize = '';
    let selectedColor = '';

    // ── Gallery Image Switcher ──
    window.changeGalleryImage = function (thumbBtn, imgUrl) {
        const mainImg = document.getElementById('gallery-main-image');
        if (mainImg) {
            mainImg.src = imgUrl;
        }

        // Update active thumb
        document.querySelectorAll('.product-gallery__thumb').forEach(btn => {
            btn.style.borderColor = 'var(--clr-border)';
            btn.classList.remove('active');
        });
        thumbBtn.style.borderColor = 'var(--clr-accent)';
        thumbBtn.classList.add('active');
    };

    // ── Size Guide Modal ──
    window.openSizeGuide = function () {
        const modal = document.getElementById('size-guide-modal');
        if (modal) {
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }
    };
    
    window.closeSizeGuide = function () {
        const modal = document.getElementById('size-guide-modal');
        if (modal) {
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }
    };

    // Close size guide on outside click
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('size-guide-modal');
        if (modal && e.target === modal) {
            closeSizeGuide();
        }
    });

    // ── Size Selector ──
    window.selectSize = function (btn) {
        document.querySelectorAll('.size-btn').forEach(b => {
            b.style.borderColor = 'var(--clr-border)';
            b.style.background = 'transparent';
            b.style.color = 'var(--clr-text)';
        });
        btn.style.borderColor = 'var(--clr-primary)';
        btn.style.background = 'var(--clr-primary)';
        btn.style.color = '#fff';
        selectedSize = btn.dataset.size;
    };

    // ── Color Selector ──
    window.selectColor = function (btn) {
        document.querySelectorAll('.color-btn').forEach(b => {
            b.style.borderColor = 'var(--clr-border)';
            b.style.background = 'transparent';
            b.style.color = 'var(--clr-text)';
        });
        btn.style.borderColor = 'var(--clr-accent)';
        btn.style.background = 'var(--clr-accent)';
        btn.style.color = '#fff';
        selectedColor = btn.dataset.color;

        const nameSpan = document.getElementById('selected-color-name');
        if (nameSpan) nameSpan.textContent = selectedColor;
    };

    // ── Quantity Control ──
    window.changeQty = function (delta) {
        const input = document.getElementById('product-qty');
        if (!input) return;
        let val = parseInt(input.value) + delta;
        val = Math.max(1, Math.min(10, val));
        input.value = val;
    };

    // ── Add Product to Cart ──
    window.addProductToCart = function () {
        const data = window.productData;
        if (!data || !data.inStock) return;

        // Validate size selection if required
        if (data.hasSizes && !selectedSize) {
            showToast('Please select a size', 'error');
            return;
        }
        if (data.hasColors && !selectedColor) {
            showToast('Please select a color', 'error');
            return;
        }

        const qty = parseInt(document.getElementById('product-qty')?.value) || 1;
        addToCart(data.id, qty, selectedSize, selectedColor);
    };

    // ── Order on WhatsApp ──
    window.orderOnWhatsApp = function () {
        const data = window.productData;
        if (!data) return;

        if (data.hasSizes && !selectedSize) {
            showToast('Please select a size first', 'error');
            return;
        }
        if (data.hasColors && !selectedColor) {
            showToast('Please select a color first', 'error');
            return;
        }

        const qty = parseInt(document.getElementById('product-qty')?.value) || 1;
        
        // Build the message
        let message = `🛒 *New Inquiry from Rachaita Website*\n\n`;
        message += `I'm interested in:\n*${data.name}* (ID: RC-${String(data.id).padStart(4, '0')})\n`;
        message += `Price: ${data.price}\n`;
        message += `Quantity: ${qty}\n`;
        
        if (selectedSize) message += `Size: ${selectedSize}\n`;
        if (selectedColor) message += `Color: ${selectedColor}\n`;
        
        message += `\nPlease share more details.`;

        // Format number (remove any non-digits except +)
        let phone = data.whatsappNumber.replace(/[^\d+]/g, '');
        
        const url = `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
        window.open(url, '_blank', 'noopener');
    };

    // ── Sticky Mobile CTA ──
    function initStickyCTA() {
        const stickyEl = document.getElementById('sticky-cta');
        const addBtn = document.getElementById('add-to-cart-btn');
        if (!stickyEl || !addBtn) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (window.innerWidth < 768) {
                    stickyEl.classList.toggle('visible', !entry.isIntersecting);
                }
            });
        }, { threshold: 0 });

        observer.observe(addBtn);
    }

    document.addEventListener('DOMContentLoaded', initStickyCTA);
})();
