<?php
/**
 * Admin Panel — Dashboard
 */
require_once __DIR__ . '/includes/admin-auth.php';

$adminPage = 'dashboard';
$adminTitle = 'Dashboard';

// Stats
$totalProducts = (int) (dbFetchOne('SELECT COUNT(*) as cnt FROM products WHERE is_active = 1')['cnt'] ?? 0);
$totalCategories = (int) (dbFetchOne('SELECT COUNT(*) as cnt FROM categories WHERE is_active = 1')['cnt'] ?? 0);
$totalMessages = (int) (dbFetchOne('SELECT COUNT(*) as cnt FROM contact_messages')['cnt'] ?? 0);
$unreadMessages = (int) (dbFetchOne('SELECT COUNT(*) as cnt FROM contact_messages WHERE is_read = 0')['cnt'] ?? 0);

// Recent messages
$recentMessages = dbFetchAll(
    'SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5'
);

// Recent products
$recentProducts = dbFetchAll(
    "SELECT p.*, 
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     ORDER BY p.created_at DESC
     LIMIT 5"
);

require_once __DIR__ . '/includes/admin-header.php';
?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card__icon" style="background:rgba(var(--clr-primary-rgb),0.1);color:var(--clr-primary);">
            <?= icon('tag', 24) ?>
        </div>
        <div>
            <div class="stat-card__value"><?= $totalProducts ?></div>
            <div class="stat-card__label">Products</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon" style="background:rgba(var(--clr-accent-rgb),0.1);color:var(--clr-accent-dark);">
            <?= icon('sort', 24) ?>
        </div>
        <div>
            <div class="stat-card__value"><?= $totalCategories ?></div>
            <div class="stat-card__label">Categories</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon" style="background:rgba(var(--clr-whatsapp-rgb),0.1);color:var(--clr-whatsapp-dark);">
            <?= icon('message', 24) ?>
        </div>
        <div>
            <div class="stat-card__value"><?= $totalMessages ?></div>
            <div class="stat-card__label">Messages</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon" style="background:rgba(193,41,46,0.1);color:var(--clr-error);">
            <?= icon('email', 24) ?>
        </div>
        <div>
            <div class="stat-card__value"><?= $unreadMessages ?></div>
            <div class="stat-card__label">Unread</div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap: var(--sp-5);">
    <!-- Recent Messages -->
    <div class="admin-card">
        <div class="admin-card__header">
            <h2 class="admin-card__title">Recent Messages</h2>
            <a href="<?= e(siteUrl('admin/messages.php')) ?>" class="btn btn--sm btn-ghost">View All</a>
        </div>
        <?php if (empty($recentMessages)): ?>
        <p class="text-muted body-sm">No messages yet.</p>
        <?php else: ?>
        <?php foreach ($recentMessages as $msg): ?>
        <div style="padding:var(--sp-3) 0;border-bottom:1px solid var(--clr-border-light);display:flex;justify-content:space-between;align-items:start;">
            <div>
                <strong style="font-size:var(--fs-sm);"><?= e($msg['name']) ?></strong>
                <?php if (!$msg['is_read']): ?><span class="status status--unread">New</span><?php endif; ?>
                <p class="body-sm text-muted mt-1" style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    <?= e(truncate($msg['message'], 80)) ?>
                </p>
            </div>
            <span class="body-sm text-muted"><?= timeAgo($msg['created_at']) ?></span>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Recent Products -->
    <div class="admin-card">
        <div class="admin-card__header">
            <h2 class="admin-card__title">Recent Products</h2>
            <a href="<?= e(siteUrl('admin/products.php')) ?>" class="btn btn--sm btn-ghost">View All</a>
        </div>
        <?php if (empty($recentProducts)): ?>
        <p class="text-muted body-sm">No products yet. <a href="<?= e(siteUrl('admin/product-add.php')) ?>">Add your first product</a></p>
        <?php else: ?>
        <?php foreach ($recentProducts as $prod): ?>
        <div style="padding:var(--sp-3) 0;border-bottom:1px solid var(--clr-border-light);display:flex;gap:var(--sp-3);align-items:center;">
            <?php if ($prod['primary_image']): ?>
            <img src="<?= e(siteUrl('uploads/products/' . $prod['primary_image'])) ?>" alt="" class="admin-table__thumb">
            <?php else: ?>
            <div style="width:48px;height:64px;background:var(--clr-bg-alt);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;"><?= icon('image', 20, 'text-muted') ?></div>
            <?php endif; ?>
            <div style="flex:1;min-width:0;">
                <strong style="font-size:var(--fs-sm);"><?= e($prod['name']) ?></strong>
                <div class="body-sm text-muted"><?= formatPrice($prod['sale_price'] ?: $prod['price']) ?></div>
            </div>
            <span class="status <?= $prod['is_active'] ? 'status--active' : 'status--inactive' ?>">
                <?= $prod['is_active'] ? 'Active' : 'Draft' ?>
            </span>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<style>
@media (max-width: 767px) {
    div[style*="grid-template-columns: 1fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
