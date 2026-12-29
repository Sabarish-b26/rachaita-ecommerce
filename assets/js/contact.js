/**
 * Rachaita — Contact Page JavaScript
 * AJAX form submission with inline validation.
 */
(function () {
    'use strict';

    const SITE_URL = document.querySelector('meta[name="site-url"]')?.content || '';

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('contact-form');
        const submitBtn = document.getElementById('contact-submit');
        const successDiv = document.getElementById('contact-success');
        const charCount = document.getElementById('char-count');
        const messageInput = document.getElementById('contact-message');

        if (!form) return;

        // Character counter
        if (messageInput && charCount) {
            messageInput.addEventListener('input', () => {
                charCount.textContent = messageInput.value.length;
            });
        }

        // Form submission
        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            // Clear previous errors
            form.querySelectorAll('.form-group').forEach(g => g.classList.remove('has-error'));
            form.querySelectorAll('.form-error').forEach(el => {
                el.textContent = '';
                el.style.display = 'none';
            });
            form.querySelectorAll('[aria-invalid]').forEach(el => el.removeAttribute('aria-invalid'));

            // Client-side validation
            const name = document.getElementById('contact-name')?.value.trim();
            const email = document.getElementById('contact-email')?.value.trim();
            const phone = document.getElementById('contact-phone')?.value.trim();
            const message = messageInput?.value.trim();

            let hasErrors = false;

            if (!name || name.length < 2) {
                showFieldError('name', 'Please enter your name');
                hasErrors = true;
            }
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showFieldError('email', 'Please enter a valid email');
                hasErrors = true;
            }
            if (!message || message.length < 10) {
                showFieldError('message', 'Message must be at least 10 characters');
                hasErrors = true;
            }
            if (phone && !/^[\d\s\-\(\)\+]{10,15}$/.test(phone)) {
                showFieldError('phone', 'Please enter a valid phone number');
                hasErrors = true;
            }

            if (hasErrors) return;

            // Disable button
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

                const response = await fetch(`${SITE_URL}/api/contact.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({ name, email, phone, message }),
                });

                let data = {};
                try { data = await response.json(); } catch (err) { data = {}; }

                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (data.csrf_token && csrfMeta) {
                    csrfMeta.content = data.csrf_token;
                }

                if (response.ok && data.success) {
                    form.style.display = 'none';
                    if (successDiv) {
                        successDiv.style.display = 'block';
                        successDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        successDiv.setAttribute('role', 'status');
                        successDiv.setAttribute('tabindex', '-1');
                        successDiv.focus({ preventScroll: true });
                    }
                    showToast(data.message || 'Message sent!', 'success');
                } else if (data.errors) {
                    Object.keys(data.errors).forEach(field => {
                        showFieldError(field, data.errors[field]);
                    });
                } else {
                    showToast(data.error || 'Something went wrong', 'error');
                }
            } catch (err) {
                showToast('Network error. Please try again.', 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Message';
            }
        });

        function showFieldError(field, message) {
            const inputEl = document.getElementById(`contact-${field}`);
            const group = inputEl?.closest('.form-group');
            const errorEl = document.getElementById(`error-${field}`);
            if (inputEl) inputEl.setAttribute('aria-invalid', 'true');
            if (group) group.classList.add('has-error');
            if (errorEl) {
                errorEl.textContent = message;
                errorEl.style.display = 'block';
            }
        }
    });
})();
