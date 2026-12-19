<?php
/**
 * Admin Panel — Edit Product
 */
require_once __DIR__ . '/includes/admin-auth.php';

$adminPage = 'products';
$adminTitle = 'Edit Product';

$productId = (int) ($_GET['id'] ?? 0);
if (!$productId) redirect(siteUrl('admin/products.php'));

$product = dbFetchOne('SELECT * FROM products WHERE id = ?', [$productId]);
if (!$product) redirect(siteUrl('admin/products.php'));

$categories = dbFetchAll('SELECT * FROM categories WHERE is_active = 1 ORDER BY parent_id, sort_order');
$existingImages = dbFetchAll('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC', [$productId]);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $name = trim($_POST['name'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $price = (float) ($_POST['price'] ?? 0);
    $salePrice = !empty($_POST['sale_price']) ? (float) $_POST['sale_price'] : null;
    $shortDesc = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $fabric = trim($_POST['fabric'] ?? '');
    $occasion = trim($_POST['occasion'] ?? '');
    $sizes = trim($_POST['sizes'] ?? '');
    $colors = trim($_POST['colors'] ?? '');
    $stockQty = (int) ($_POST['stock_quantity'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $isNew = isset($_POST['is_new']) ? 1 : 0;

    if (empty($name)) $error = 'Product name is required.';
    elseif ($price <= 0) $error = 'Price must be greater than 0.';
    elseif ($salePrice !== null && $salePrice >= $price) $error = 'Sale price must be less than original price.';

    if (empty($error)) {
        $sizesJson = !empty($sizes) ? json_encode(array_map('trim', explode(',', $sizes))) : null;
        $colorsJson = !empty($colors) ? json_encode(array_map('trim', explode(',', $colors))) : null;

        dbExecute(
            'UPDATE products SET name=?, category_id=?, price=?, sale_price=?, short_description=?, description=?, fabric=?, occasion=?, sizes=?, colors=?, stock_quantity=?, is_active=?, is_featured=?, is_new=?, updated_at=NOW() WHERE id=?',
            [$name, $categoryId ?: null, $price, $salePrice, $shortDesc, $description, $fabric, $occasion, $sizesJson, $colorsJson, $stockQty, $isActive, $isFeatured, $isNew, $productId]
        );

        // Handle delete images
        if (!empty($_POST['delete_images'])) {
            foreach ($_POST['delete_images'] as $imgId) {
                $img = dbFetchOne('SELECT image_path FROM product_images WHERE id = ? AND product_id = ?', [(int) $imgId, $productId]);
                if ($img) {
                    $filePath = __DIR__ . '/../uploads/products/' . $img['image_path'];
                    if (file_exists($filePath)) unlink($filePath);
                    dbExecute('DELETE FROM product_images WHERE id = ?', [(int) $imgId]);
                }
            }
        }

        // Handle new image uploads
        if (!empty($_FILES['images']['name'][0])) {
            require_once __DIR__ . '/../includes/security.php';
            $uploadDir = __DIR__ . '/../uploads/products/';
            $sortOrder = count($existingImages);

            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;

                $fileInfo = [
                    'name' => $_FILES['images']['name'][$i],
                    'type' => $_FILES['images']['type'][$i],
                    'tmp_name' => $tmpName,
                    'error' => $_FILES['images']['error'][$i],
                    'size' => $_FILES['images']['size'][$i],
                ];

                $validation = validateImageUpload($fileInfo);
                if (!$validation['valid']) continue;

                $ext = strtolower(pathinfo($fileInfo['name'], PATHINFO_EXTENSION));
                $filename = $product['slug'] . '-' . ($sortOrder + $i + 1) . '-' . time() . '.' . $ext;
                $destPath = $uploadDir . $filename;

                if (move_uploaded_file($tmpName, $destPath)) {
                    // Re-encode through GD to strip any malicious payloads
                    if (safeImageUpload($destPath, $destPath)) {
                        dbInsert(
                            'INSERT INTO product_images (product_id, image_path, is_primary, sort_order) VALUES (?, ?, 0, ?)',
                            [$productId, $filename, $sortOrder + $i]
                        );
                    } else {
                        // GD re-encoding failed — remove the unsafe file
                        @unlink($destPath);
                    }
                }
            }
        }

        redirect(siteUrl('admin/product-edit.php?id=' . $productId . '&success=1'));
    }
}

$csrfToken = generateCsrfToken();

// Parse existing sizes/colors for display
$existingSizes = $product['sizes'] ? implode(', ', json_decode($product['sizes'], true) ?? []) : '';
$existingColors = $product['colors'] ? implode(', ', json_decode($product['colors'], true) ?? []) : '';

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (isset($_GET['success'])): ?>
<div style="background:rgba(45,106,79,0.08);color:var(--clr-success);padding:var(--sp-3) var(--sp-4);border-radius:var(--radius-md);margin-bottom:var(--sp-4);">Product updated successfully!</div>
<?php endif; ?>

<?php if ($error): ?>
<div style="background:rgba(193,41,46,0.08);color:var(--clr-error);padding:var(--sp-3) var(--sp-4);border-radius:var(--radius-md);margin-bottom:var(--sp-4);"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

    <div style="display:grid; grid-template-columns: 2fr 1fr; gap: var(--sp-5);">
        <div>
            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Product Details</h3>
                <div class="form-group">
                    <label class="form-label" for="name">Product Name *</label>
                    <input type="text" id="name" name="name" class="form-input" required value="<?= e($product['name']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="short_description">Short Description</label>
                    <input type="text" id="short_description" name="short_description" class="form-input" value="<?= e($product['short_description']) ?>" maxlength="200">
                </div>
                <div class="form-group">
                    <label class="form-label" for="description">Full Description</label>
                    <textarea id="description" name="description" class="form-textarea" rows="6"><?= e($product['description']) ?></textarea>
                </div>
            </div>

            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Pricing & Stock</h3>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--sp-4);">
                    <div class="form-group">
                        <label class="form-label" for="price">Price (₹) *</label>
                        <input type="number" id="price" name="price" class="form-input" required step="0.01" min="1" value="<?= e($product['price']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sale_price">Sale Price (₹)</label>
                        <input type="number" id="sale_price" name="sale_price" class="form-input" step="0.01" min="0" value="<?= e($product['sale_price']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="stock_quantity">Stock</label>
                        <input type="number" id="stock_quantity" name="stock_quantity" class="form-input" min="0" value="<?= e($product['stock_quantity']) ?>">
                    </div>
                </div>
            </div>

            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Variants & Details</h3>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--sp-4);">
                    <div class="form-group">
                        <label class="form-label" for="sizes">Sizes</label>
                        <input type="text" id="sizes" name="sizes" class="form-input" value="<?= e($existingSizes) ?>" placeholder="S, M, L, XL">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="colors">Colors</label>
                        <input type="text" id="colors" name="colors" class="form-input" value="<?= e($existingColors) ?>" placeholder="Red, Blue, Black">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="fabric">Fabric</label>
                        <input type="text" id="fabric" name="fabric" class="form-input" value="<?= e($product['fabric']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="occasion">Occasion</label>
                        <input type="text" id="occasion" name="occasion" class="form-input" value="<?= e($product['occasion']) ?>">
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <h3 class="admin-card__title mb-4">Images</h3>

                <?php if (!empty($existingImages)): ?>
                <p class="body-sm text-muted mb-3">Current images (check to delete):</p>
                <div class="image-preview-grid mb-4">
                    <?php foreach ($existingImages as $img): ?>
                    <div class="image-preview-item">
                        <img src="<?= e(siteUrl('uploads/products/' . $img['image_path'])) ?>" alt="">
                        <label style="position:absolute;top:4px;right:4px;">
                            <input type="checkbox" name="delete_images[]" value="<?= (int) $img['id'] ?>" style="accent-color:var(--clr-error);">
                        </label>
                        <?php if ($img['is_primary']): ?>
                        <span style="position:absolute;bottom:4px;left:4px;background:var(--clr-accent);color:#fff;font-size:9px;padding:1px 6px;border-radius:9px;">Primary</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <p class="body-sm text-muted mb-3">Upload additional images:</p>
                <input type="file" name="images[]" multiple accept="image/*" class="form-input">
            </div>
        </div>

        <div>
            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Organize</h3>
                <div class="form-group">
                    <label class="form-label" for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="form-select">
                        <option value="">— Select —</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (int) $product['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= $cat['parent_id'] ? '— ' : '' ?><?= e($cat['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="display:flex;flex-direction:column;gap:var(--sp-3);">
                    <label style="display:flex;align-items:center;gap:var(--sp-2);cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>>
                        <span class="body-sm">Active</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:var(--sp-2);cursor:pointer;">
                        <input type="checkbox" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>>
                        <span class="body-sm">Featured</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:var(--sp-2);cursor:pointer;">
                        <input type="checkbox" name="is_new" value="1" <?= $product['is_new'] ? 'checked' : '' ?>>
                        <span class="body-sm">New Arrival</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn--full btn--lg mb-3">
                <?= icon('check', 20) ?> Save Changes
            </button>
            <a href="<?= e(siteUrl('admin/products.php')) ?>" class="btn btn-ghost btn--full" style="border:1px solid var(--clr-border);">Cancel</a>

            <div class="admin-card mt-5">
                <p class="body-sm text-muted">Product ID: RC-<?= str_pad($product['id'], 4, '0', STR_PAD_LEFT) ?></p>
                <p class="body-sm text-muted">Slug: <?= e($product['slug']) ?></p>
                <p class="body-sm text-muted">Views: <?= (int) $product['views'] ?></p>
                <p class="body-sm text-muted">Created: <?= date('d M Y', strtotime($product['created_at'])) ?></p>
            </div>
        </div>
    </div>
</form>

<style>
@media (max-width: 767px) {
    form > div[style*="grid-template-columns"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
