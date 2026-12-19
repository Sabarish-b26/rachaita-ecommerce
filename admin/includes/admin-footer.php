        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container" aria-live="polite"></div>

    <script src="<?= e(siteUrl('assets/js/app.js')) ?>"></script>
    <script>
        // Sidebar toggle
        document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
            document.getElementById('admin-sidebar')?.classList.toggle('open');
        });
    </script>
    <?php if (!empty($adminScripts)): ?>
    <?php foreach ((array) $adminScripts as $script): ?>
    <script src="<?= e(siteUrl($script)) ?>"></script>
    <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
