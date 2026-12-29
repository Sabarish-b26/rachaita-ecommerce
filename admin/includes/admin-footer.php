        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container" aria-live="polite"></div>

    <script src="<?= e(siteUrl('assets/js/app.js')) ?>"></script>
    <script>
        // Sidebar toggle
        (function () {
            const toggle = document.getElementById('sidebar-toggle');
            const sidebar = document.getElementById('admin-sidebar');
            if (!toggle || !sidebar) return;

            toggle.setAttribute('aria-expanded', sidebar.classList.contains('open') ? 'true' : 'false');
            toggle.addEventListener('click', () => {
                const isOpen = sidebar.classList.toggle('open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && sidebar.classList.contains('open')) {
                    sidebar.classList.remove('open');
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.focus();
                }
            });
        })();
    </script>
    <?php if (!empty($adminScripts)): ?>
    <?php foreach ((array) $adminScripts as $script): ?>
    <script src="<?= e(siteUrl($script)) ?>"></script>
    <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
