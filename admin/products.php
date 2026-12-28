<?php
/**
 * Admin Panel — Products List
 */
require_once __DIR__ . '/includes/admin-auth.php';

$adminPage = 'products';
$adminTitle = 'Products';

$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = (int) ADMIN_ITEMS_PER_PAGE;
$offset = (int) (($page - 1) * $limit);

$total = (int) (dbFetchOne('SELECT COUNT(*) as cnt FROM products')['cnt'] ?? 0);
$totalPages = max(1, (int) ceil($total / $limit));

$products = dbFetchAll(
    "SELECT p.*, c.name AS category_name,
            (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS primary_image
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     ORDER BY p.created_at DESC
     LIMIT {$limit} OFFSET {$offset}"
);

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-card__header mb-5">
    <p class="text-muted"><?= $total ?> total products</p>
    <a href="<?= e(siteUrl('admin/product-add.php')) ?>" class="btn btn-primary btn--sm">
        <?= icon('plus', 16) ?> Add Product
    </a>
</div>

<div class="admin-card">
    <?php if (empty($products)): ?>
    <div class="empty-state">
        <p class="empty-state__text">No products yet.</p>
        <a href="<?= e(siteUrl('admin/product-add.php')) ?>" class="btn btn-primary">Add First Product</a>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <?php if ($p['primary_image']): ?>
                        <img src="<?= e(siteUrl('uploads/products/' . $p['primary_image'])) ?>" alt="" class="admin-table__thumb">
                        <?php else: ?>
                        <div style="width:48px;height:64px;background:var(--clr-bg-alt);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;"><?= icon('image', 20, 'text-muted') ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e($p['name']) ?></strong>
                        <br><span class="body-sm text-muted">ID: RC-<?= str_pad($p['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    </td>
                    <td><?= e($p['category_name'] ?? '—') ?></td>
                    <td>
                        <?php if ($p['sale_price']): ?>
                        <span style="text-decoration:line-through;color:var(--clr-text-light);"><?= formatPrice($p['price']) ?></span><br>
                        <strong style="color:var(--clr-primary);"><?= formatPrice($p['sale_price']) ?></strong>
                        <?php else: ?>
                        <?= formatPrice($p['price']) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $p['stock_quantity'] ?></td>
                    <td>
                        <span class="status <?= $p['is_active'] ? 'status--active' : 'status--inactive' ?>">
                            <?= $p['is_active'] ? 'Active' : 'Draft' ?>
                        </span>
                    </td>
                    <td>
                        <div class="admin-table__actions">
                            <a href="<?= e(siteUrl('admin/product-edit.php?id=' . $p['id'])) ?>" class="btn btn--sm btn-ghost" style="border:1px solid var(--clr-border);">
                                <?= icon('edit', 14) ?> Edit
                            </a>
                            <button type="button" class="btn btn--sm btn-ghost" style="border:1px solid var(--clr-border);color:var(--clr-error);"
                                    aria-label="Delete <?= e($p['name']) ?>"
                                    onclick="if(confirm('Delete this product?')) deleteProduct(<?= (int) $p['id'] ?>)">
                                <?= icon('trash', 14) ?>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="pagination mt-5" aria-label="Products pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="<?= e(siteUrl('admin/products.php?page=' . $i)) ?>"
           class="pagination__btn <?= $i === $page ? 'active' : '' ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </nav>
    <?php endif; ?>
    <?php endif; ?>
</div>

<script>
async function deleteProduct(id) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const siteUrl = document.querySelector('meta[name="site-url"]')?.content;
    try {
        const res = await fetch(`${siteUrl}/admin/api/product-delete.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({ id }),
        });
        const data = await res.json();
        // Always refresh CSRF token from response
        if (data.csrf_token) {
            const meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) meta.content = data.csrf_token;
        }
        if (data.success) {
            showToast('Product deleted', 'success');
            setTimeout(() => window.location.reload(), 500);
        } else {
            showToast(data.error || 'Failed to delete', 'error');
        }
    } catch (e) {
        showToast('Error deleting product', 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
