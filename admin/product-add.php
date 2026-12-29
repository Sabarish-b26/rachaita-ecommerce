<?php
/**
 * Admin Panel — Add Product
 */
require_once __DIR__ . '/includes/admin-auth.php';

$adminPage = 'product-add';
$adminTitle = 'Add Product';

$categories = dbFetchAll('SELECT * FROM categories WHERE is_active = 1 ORDER BY parent_id, sort_order');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $price = (float) ($_POST['price'] ?? 0);
    $salePrice = (isset($_POST['sale_price']) && $_POST['sale_price'] !== '') ? (float) $_POST['sale_price'] : null;
    $shortDesc = is_string($_POST['short_description'] ?? null) ? trim($_POST['short_description']) : '';
    $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
    $fabric = is_string($_POST['fabric'] ?? null) ? trim($_POST['fabric']) : '';
    $occasion = is_string($_POST['occasion'] ?? null) ? trim($_POST['occasion']) : '';
    $sizes = is_string($_POST['sizes'] ?? null) ? trim($_POST['sizes']) : '';
    $colors = is_string($_POST['colors'] ?? null) ? trim($_POST['colors']) : '';
    $stockQty = max(0, (int) ($_POST['stock_quantity'] ?? 0));
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $isNew = isset($_POST['is_new']) ? 1 : 0;

    // Validate
    if (empty($name)) $error = 'Product name is required.';
    elseif (mb_strlen($name) > 200) $error = 'Product name must be under 200 characters.';
    elseif ($price <= 0) $error = 'Price must be greater than 0.';
    elseif ($salePrice !== null && $salePrice < 0) $error = 'Sale price cannot be negative.';
    elseif ($salePrice !== null && $salePrice >= $price) $error = 'Sale price must be less than original price.';

    if (empty($error)) {
        $slug = generateSlug($name) ?: 'product-' . time();
        // Ensure unique slug
        $slug = uniqueSlug($slug, 'products');

        $sizeList = array_values(array_filter(array_map('trim', explode(',', $sizes)), fn($v) => $v !== ''));
        $colorList = array_values(array_filter(array_map('trim', explode(',', $colors)), fn($v) => $v !== ''));
        $sizesJson = !empty($sizeList) ? json_encode($sizeList) : null;
        $colorsJson = !empty($colorList) ? json_encode($colorList) : null;

        $productId = dbInsert(
            'INSERT INTO products (name, slug, category_id, price, sale_price, short_description, description, fabric, occasion, sizes, colors, stock_quantity, is_active, is_featured, is_new) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$name, $slug, $categoryId ?: null, $price, $salePrice, $shortDesc, $description, $fabric, $occasion, $sizesJson, $colorsJson, $stockQty, $isActive, $isFeatured, $isNew]
        );

        // Handle image uploads
        if (!empty($_FILES['images']['name'][0])) {
            require_once __DIR__ . '/../includes/security.php';
            $uploadDir = __DIR__ . '/../uploads/products/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }

            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;

                $fileInfo = [
                    'name'     => $_FILES['images']['name'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                    'tmp_name' => $tmpName,
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];

                $validation = validateImageUpload($fileInfo);
                if (!$validation['valid']) continue;

                $ext = strtolower(pathinfo($fileInfo['name'], PATHINFO_EXTENSION));
                $filename = $slug . '-' . ($i + 1) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = $uploadDir . $filename;

                // Re-encode directly from the temp file through GD (never store the raw upload)
                if (safeImageUpload($tmpName, $destPath, MAX_IMAGE_WIDTH)) {
                    dbInsert(
                        'INSERT INTO product_images (product_id, image_path, is_primary, sort_order) VALUES (?, ?, ?, ?)',
                        [$productId, $filename, $i === 0 ? 1 : 0, $i]
                    );
                }
            }
        }

        redirect(siteUrl('admin/products.php?success=1'));
    }
}

$csrfToken = generateCsrfToken();

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if ($error): ?>
<div role="alert" style="background:rgba(193,41,46,0.08);color:var(--clr-error);padding:var(--sp-3) var(--sp-4);border-radius:var(--radius-md);margin-bottom:var(--sp-4);"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

    <div style="display:grid; grid-template-columns: 2fr 1fr; gap: var(--sp-5);">
        <!-- Main Column -->
        <div>
            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Product Details</h3>

                <div class="form-group">
                    <label class="form-label" for="name">Product Name *</label>
                    <input type="text" id="name" name="name" class="form-input" required
                           value="<?= e($_POST['name'] ?? '') ?>" placeholder="e.g. Embroidered Silk Kurta">
                </div>

                <div class="form-group">
                    <label class="form-label" for="short_description">Short Description</label>
                    <input type="text" id="short_description" name="short_description" class="form-input"
                           value="<?= e($_POST['short_description'] ?? '') ?>" placeholder="One-line description (shown in cards)" maxlength="200">
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Full Description</label>
                    <textarea id="description" name="description" class="form-textarea" rows="6"
                              placeholder="Detailed product description..."><?= e($_POST['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Pricing & Stock</h3>

                <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap: var(--sp-4);">
                    <div class="form-group">
                        <label class="form-label" for="price">Price (₹) *</label>
                        <input type="number" id="price" name="price" class="form-input" required
                               step="0.01" min="1" value="<?= e($_POST['price'] ?? '') ?>" placeholder="999">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sale_price">Sale Price (₹)</label>
                        <input type="number" id="sale_price" name="sale_price" class="form-input"
                               step="0.01" min="0" value="<?= e($_POST['sale_price'] ?? '') ?>" placeholder="Leave empty if no sale">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="stock_quantity">Stock</label>
                        <input type="number" id="stock_quantity" name="stock_quantity" class="form-input"
                               min="0" value="<?= e($_POST['stock_quantity'] ?? '50') ?>" placeholder="50">
                    </div>
                </div>
            </div>

            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Variants & Details</h3>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap: var(--sp-4);">
                    <div class="form-group">
                        <label class="form-label" for="sizes">Sizes (comma-separated)</label>
                        <input type="text" id="sizes" name="sizes" class="form-input"
                               value="<?= e($_POST['sizes'] ?? '') ?>" placeholder="S, M, L, XL, XXL">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="colors">Colors (comma-separated)</label>
                        <input type="text" id="colors" name="colors" class="form-input"
                               value="<?= e($_POST['colors'] ?? '') ?>" placeholder="Red, Blue, Black">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="fabric">Fabric</label>
                        <input type="text" id="fabric" name="fabric" class="form-input"
                               value="<?= e($_POST['fabric'] ?? '') ?>" placeholder="Cotton, Silk, etc.">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="occasion">Occasion</label>
                        <input type="text" id="occasion" name="occasion" class="form-input"
                               value="<?= e($_POST['occasion'] ?? '') ?>" placeholder="Casual, Festive, Party, etc.">
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <h3 class="admin-card__title mb-4">Images</h3>
                <p class="body-sm text-muted mb-3">Upload up to 5 product images. First image will be the primary image. Accepts JPG, PNG, WebP (max 2MB each).</p>

                <div class="image-upload-area" id="upload-area" role="button" tabindex="0" aria-label="Upload product images"
                     onclick="document.getElementById('images').click()"
                     onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();document.getElementById('images').click();}">
                    <div style="color:var(--clr-text-light);"><?= icon('image', 48) ?></div>
                    <p class="mt-2 body-sm text-muted">Click to upload or drag & drop</p>
                    <p class="caption mt-1">JPG, PNG, WebP — Max 2MB each</p>
                </div>
                <input type="file" id="images" name="images[]" multiple accept="image/*" style="display:none"
                       onchange="previewImages(this)">
                <div class="image-preview-grid" id="image-previews"></div>
            </div>
        </div>

        <!-- Sidebar Column -->
        <div>
            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Organize</h3>

                <div class="form-group">
                    <label class="form-label" for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="form-select">
                        <option value="">— Select Category —</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (isset($_POST['category_id']) && (int) $_POST['category_id'] === (int) $cat['id']) ? 'selected' : '' ?>>
                            <?= $cat['parent_id'] ? '— ' : '' ?><?= e($cat['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="display:flex;flex-direction:column;gap:var(--sp-3);">
                    <label style="display:flex;align-items:center;gap:var(--sp-2);cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1" <?= ($_POST['is_active'] ?? '1') ? 'checked' : '' ?>>
                        <span class="body-sm">Active (visible on store)</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:var(--sp-2);cursor:pointer;">
                        <input type="checkbox" name="is_featured" value="1" <?= !empty($_POST['is_featured']) ? 'checked' : '' ?>>
                        <span class="body-sm">Featured Product</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:var(--sp-2);cursor:pointer;">
                        <input type="checkbox" name="is_new" value="1" <?= ($_POST['is_new'] ?? '1') ? 'checked' : '' ?>>
                        <span class="body-sm">New Arrival</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn--full btn--lg">
                <?= icon('plus', 20) ?> Add Product
            </button>
        </div>
    </div>
</form>

<script>
function previewImages(input) {
    const container = document.getElementById('image-previews');
    container.textContent = '';
    const files = Array.from(input.files).slice(0, 5);
    files.forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.className = 'image-preview-item';

            const img = document.createElement('img');
            img.src = String(e.target.result);
            img.alt = `Preview ${i + 1}`;
            div.appendChild(img);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'image-preview-item__remove';
            removeBtn.setAttribute('aria-label', `Remove preview ${i + 1}`);
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', () => div.remove());
            div.appendChild(removeBtn);

            if (i === 0) {
                const badge = document.createElement('span');
                badge.style.cssText = 'position:absolute;bottom:4px;left:4px;background:var(--clr-accent);color:#fff;font-size:9px;padding:1px 6px;border-radius:9px;';
                badge.textContent = 'Primary';
                div.appendChild(badge);
            }
            container.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
}

// Drag & drop
const uploadArea = document.getElementById('upload-area');
if (uploadArea) {
    ['dragenter', 'dragover'].forEach(e => uploadArea.addEventListener(e, (ev) => { ev.preventDefault(); uploadArea.classList.add('dragover'); }));
    ['dragleave', 'drop'].forEach(e => uploadArea.addEventListener(e, (ev) => { ev.preventDefault(); uploadArea.classList.remove('dragover'); }));
    uploadArea.addEventListener('drop', (ev) => {
        const input = document.getElementById('images');
        input.files = ev.dataTransfer.files;
        previewImages(input);
    });
}
</script>

<style>
@media (max-width: 767px) {
    form > div[style*="grid-template-columns"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
