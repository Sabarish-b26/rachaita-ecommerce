<?php
/**
 * Admin Panel — Categories Management
 */
require_once __DIR__ . '/includes/admin-auth.php';

$adminPage = 'categories';
$adminTitle = 'Categories';

$error = '';
$success = '';

/**
 * Validate, sanitize and save a category image upload.
 * Returns the stored filename or null when no (valid) image was provided.
 */
function saveCategoryImage(?string &$error): ?string
{
    if (empty($_FILES['image']['name']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $validation = validateImageUpload($_FILES['image']);
    if (!$validation['valid']) {
        $error = $validation['error'];
        return null;
    }

    $uploadDir = __DIR__ . '/../uploads/categories/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $imageName = 'cat_' . bin2hex(random_bytes(8)) . '.' . $ext;

    if (!safeImageUpload($_FILES['image']['tmp_name'], $uploadDir . $imageName, MAX_IMAGE_WIDTH)) {
        $error = 'Failed to process category image.';
        return null;
    }

    return $imageName;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $action = $_POST['action'] ?? '';
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $parentId = (int) ($_POST['parent_id'] ?? 0) ?: null;
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if (empty($name)) {
        $error = 'Category name is required.';
    } else {
        $slug = generateSlug($name) ?: 'category-' . time();

        if ($action === 'add') {
            $existing = dbFetchOne('SELECT id FROM categories WHERE slug = ?', [$slug]);
            if ($existing) {
                $error = 'A category with this name already exists.';
            } else {
                $imageName = saveCategoryImage($error);
                if (empty($error)) {
                    $sortOrder = (int) (dbFetchOne('SELECT MAX(sort_order) as max_sort FROM categories')['max_sort'] ?? 0) + 1;
                    dbInsert(
                        'INSERT INTO categories (name, slug, parent_id, is_active, sort_order, image) VALUES (?, ?, ?, ?, ?, ?)',
                        [$name, $slug, $parentId, $isActive, $sortOrder, $imageName]
                    );
                    $success = 'Category added!';
                }
            }
        } elseif ($action === 'edit') {
            $catId = (int) ($_POST['category_id'] ?? 0);
            if ($catId) {
                if ($parentId === $catId) {
                    $parentId = null; // Prevent self-parenting
                }
                $oldCat = dbFetchOne('SELECT image FROM categories WHERE id = ?', [$catId]);
                $newImage = saveCategoryImage($error);

                if (empty($error)) {
                    $imageUpdateSql = '';
                    $params = [$name, $parentId, $isActive];

                    if ($newImage !== null) {
                        $imageUpdateSql = ', image=?';
                        $params[] = $newImage;
                    }

                    $params[] = $catId;

                    dbExecute(
                        "UPDATE categories SET name=?, parent_id=?, is_active=? {$imageUpdateSql} WHERE id=?",
                        $params
                    );

                    // Remove the replaced image file
                    if ($newImage !== null && !empty($oldCat['image'])) {
                        $oldPath = __DIR__ . '/../uploads/categories/' . basename($oldCat['image']);
                        if (is_file($oldPath)) @unlink($oldPath);
                    }

                    $success = 'Category updated!';
                }
            }
        } elseif ($action === 'delete') {
            $catId = (int) ($_POST['category_id'] ?? 0);
            if ($catId) {
                // Move children to parent
                $cat = dbFetchOne('SELECT parent_id, image FROM categories WHERE id = ?', [$catId]);
                dbExecute('UPDATE categories SET parent_id = ? WHERE parent_id = ?', [$cat['parent_id'] ?? null, $catId]);
                dbExecute('UPDATE products SET category_id = NULL WHERE category_id = ?', [$catId]);
                dbExecute('DELETE FROM categories WHERE id = ?', [$catId]);
                if (!empty($cat['image'])) {
                    $imgPath = __DIR__ . '/../uploads/categories/' . basename($cat['image']);
                    if (is_file($imgPath)) @unlink($imgPath);
                }
                $success = 'Category deleted.';
            }
        }
    }
}

$categories = dbFetchAll('SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count FROM categories c ORDER BY c.parent_id, c.sort_order');
$parentCategories = array_filter($categories, fn($c) => !$c['parent_id']);

$csrfToken = generateCsrfToken();

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if ($error): ?>
<div role="alert" style="background:rgba(193,41,46,0.08);color:var(--clr-error);padding:var(--sp-3) var(--sp-4);border-radius:var(--radius-md);margin-bottom:var(--sp-4);"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div role="status" style="background:rgba(45,106,79,0.08);color:var(--clr-success);padding:var(--sp-3) var(--sp-4);border-radius:var(--radius-md);margin-bottom:var(--sp-4);"><?= e($success) ?></div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: 1fr 380px; gap: var(--sp-5);">
    <!-- Categories List -->
    <div class="admin-card">
        <h3 class="admin-card__title mb-4">All Categories</h3>
        <?php if (empty($categories)): ?>
        <p class="text-muted body-sm">No categories yet.</p>
        <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr><th>Name</th><th>Parent</th><th>Products</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><strong><?= e($cat['name']) ?></strong><br><span class="body-sm text-muted">/<?= e($cat['slug']) ?></span></td>
                    <td><?php
                        if ($cat['parent_id']) {
                            $parent = array_filter($categories, fn($c) => (int) $c['id'] === (int) $cat['parent_id']);
                            echo e(reset($parent)['name'] ?? '—');
                        } else echo '—';
                    ?></td>
                    <td><?= (int) $cat['product_count'] ?></td>
                    <td><span class="status <?= $cat['is_active'] ? 'status--active' : 'status--inactive' ?>"><?= $cat['is_active'] ? 'Active' : 'Hidden' ?></span></td>
                    <td>
                        <button type="button" class="btn btn--sm btn-ghost" style="border:1px solid var(--clr-border);" aria-label="Edit <?= e($cat['name']) ?>" onclick="editCategory(<?= (int) $cat['id'] ?>, <?= e(json_encode($cat['name'])) ?>, <?= (int) $cat['parent_id'] ?>, <?= $cat['is_active'] ? 'true' : 'false' ?>)">
                            <?= icon('edit', 14) ?>
                        </button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this category?')">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                            <button type="submit" class="btn btn--sm btn-ghost" style="color:var(--clr-error);border:1px solid var(--clr-border);" aria-label="Delete <?= e($cat['name']) ?>">
                                <?= icon('trash', 14) ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Add Category Form -->
    <div class="admin-card" style="align-self:start;">
        <h3 class="admin-card__title mb-4" id="form-title">Add Category</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" id="form-action" value="add">
            <input type="hidden" name="category_id" id="form-category-id" value="">
            <div class="form-group">
                <label class="form-label" for="cat-name">Name *</label>
                <input type="text" id="cat-name" name="name" class="form-input" required placeholder="Category name">
            </div>
            <div class="form-group">
                <label class="form-label" for="cat-image">Category Image</label>
                <input type="file" id="cat-image" name="image" class="form-input" accept="image/*">
            </div>
            <div class="form-group">
                <label class="form-label" for="cat-parent">Parent Category</label>
                <select id="cat-parent" name="parent_id" class="form-select">
                    <option value="">— Top Level —</option>
                    <?php foreach ($parentCategories as $pc): ?>
                    <option value="<?= (int) $pc['id'] ?>"><?= e($pc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label style="display:flex;align-items:center;gap:var(--sp-2);margin-bottom:var(--sp-4);cursor:pointer;">
                <input type="checkbox" name="is_active" value="1" checked>
                <span class="body-sm">Active</span>
            </label>
            <button type="submit" id="submit-btn" class="btn btn-primary btn--full">
                <?= icon('plus', 16) ?> Add Category
            </button>
        </form>
    </div>
</div>

<script>
function editCategory(id, name, parentId, isActive) {
    document.getElementById('form-title').innerText = 'Edit Category';
    document.getElementById('form-action').value = 'edit';
    document.getElementById('form-category-id').value = id;
    document.getElementById('cat-name').value = name;
    const parentSelect = document.getElementById('cat-parent');
    Array.from(parentSelect.options).forEach(opt => {
        opt.disabled = opt.value !== '' && String(opt.value) === String(id);
    });
    parentSelect.value = parentId || '';
    document.querySelector('input[name="is_active"]').checked = isActive;
    document.getElementById('submit-btn').innerHTML = '<?= icon('save', 16) ?> Update Category';
    
    let cancelBtn = document.getElementById('cancel-edit-btn');
    if (!cancelBtn) {
        cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.id = 'cancel-edit-btn';
        cancelBtn.className = 'btn btn-ghost btn--full';
        cancelBtn.style.marginTop = 'var(--sp-2)';
        cancelBtn.innerText = 'Cancel Edit';
        cancelBtn.onclick = function() {
            document.getElementById('form-title').innerText = 'Add Category';
            document.getElementById('form-action').value = 'add';
            document.getElementById('form-category-id').value = '';
            document.getElementById('cat-name').value = '';
            Array.from(parentSelect.options).forEach(opt => { opt.disabled = false; });
            parentSelect.value = '';
            document.querySelector('input[name="is_active"]').checked = true;
            document.getElementById('submit-btn').innerHTML = '<?= icon('plus', 16) ?> Add Category';
            this.remove();
        };
        document.getElementById('submit-btn').parentNode.appendChild(cancelBtn);
    }
}
</script>

<style>
@media (max-width: 767px) {
    div[style*="grid-template-columns: 1fr 380px"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
