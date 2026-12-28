<?php
/**
 * Admin Panel — Site Settings
 */
require_once __DIR__ . '/includes/admin-auth.php';

$adminPage = 'settings';
$adminTitle = 'Settings';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $contactPhone   = is_string($_POST['contact_phone'] ?? null) ? trim($_POST['contact_phone']) : '';
    $contactEmail   = is_string($_POST['contact_email'] ?? null) ? trim($_POST['contact_email']) : '';
    $whatsappNumber = is_string($_POST['whatsapp_number'] ?? null) ? preg_replace('/\D+/', '', $_POST['whatsapp_number']) : '';
    $instagramUrl   = is_string($_POST['instagram_url'] ?? null) ? trim($_POST['instagram_url']) : '';
    $address        = is_string($_POST['address'] ?? null) ? trim($_POST['address']) : '';
    $siteTagline    = is_string($_POST['site_tagline'] ?? null) ? trim($_POST['site_tagline']) : '';
    $newPassword    = is_string($_POST['new_password'] ?? null) ? trim($_POST['new_password']) : '';

    $errors = [];

    if ($contactEmail !== '' && validateEmail($contactEmail) === false) {
        $errors[] = 'Please enter a valid contact email address.';
    }

    if ($whatsappNumber !== '' && !preg_match('/^\d{7,15}$/', $whatsappNumber)) {
        $errors[] = 'WhatsApp number must contain 7 to 15 digits (country code + number).';
    }

    if ($instagramUrl !== '') {
        $scheme = strtolower((string) parse_url($instagramUrl, PHP_URL_SCHEME));
        if (!filter_var($instagramUrl, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            $errors[] = 'Instagram URL must be a valid http:// or https:// URL.';
        }
    }

    if (empty($errors)) {
        $settings = [
            'contact_phone'   => $contactPhone,
            'contact_email'   => $contactEmail,
            'whatsapp_number' => $whatsappNumber,
            'instagram_url'   => $instagramUrl,
            'address'         => $address,
            'site_tagline'    => $siteTagline,
        ];

        foreach ($settings as $key => $value) {
            setSetting($key, $value);
        }

        // Handle password change
        if ($newPassword !== '') {
            $passwordValidation = validateAdminPassword($newPassword);
            if (!$passwordValidation['valid']) {
                $error = implode(' ', $passwordValidation['errors']);
            } else {
                $hashedPassword = hashPassword($newPassword);
                dbExecute('UPDATE admin_users SET password_hash = ? WHERE id = ?', [$hashedPassword, $_SESSION['admin']['id']]);
                regenerateSession();
                $success = 'Settings and password updated!';
            }
        } else {
            $success = 'Settings saved!';
        }
    } else {
        $error = implode(' ', $errors);
    }
}

$csrfToken = generateCsrfToken();

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (!empty($success)): ?>
<div role="status" style="background:rgba(45,106,79,0.08);color:var(--clr-success);padding:var(--sp-3) var(--sp-4);border-radius:var(--radius-md);margin-bottom:var(--sp-4);"><?= e($success) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
<div role="alert" style="background:rgba(193,41,46,0.08);color:var(--clr-error);padding:var(--sp-3) var(--sp-4);border-radius:var(--radius-md);margin-bottom:var(--sp-4);"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: var(--sp-5);">
        <div class="admin-card">
            <h3 class="admin-card__title mb-4">Contact Information</h3>

            <div class="form-group">
                <label class="form-label" for="contact_phone">Phone Number</label>
                <input type="text" id="contact_phone" name="contact_phone" class="form-input"
                       value="<?= e(getSetting('contact_phone', '')) ?>" placeholder="+91 XXXXX XXXXX">
            </div>

            <div class="form-group">
                <label class="form-label" for="whatsapp_number">WhatsApp Number (with country code)</label>
                <input type="text" id="whatsapp_number" name="whatsapp_number" class="form-input"
                       value="<?= e(getSetting('whatsapp_number', '')) ?>" placeholder="91XXXXXXXXXX">
                <span class="form-hint">Format: country code + number, no spaces or +</span>
            </div>

            <div class="form-group">
                <label class="form-label" for="contact_email">Email</label>
                <input type="email" id="contact_email" name="contact_email" class="form-input"
                       value="<?= e(getSetting('contact_email', '')) ?>" placeholder="hello@rachaita.com">
            </div>

            <div class="form-group">
                <label class="form-label" for="address">Business Address</label>
                <textarea id="address" name="address" class="form-textarea" rows="3"
                          placeholder="Your business address"><?= e(getSetting('address', '')) ?></textarea>
            </div>
        </div>

        <div>
            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Social & Branding</h3>

                <div class="form-group">
                    <label class="form-label" for="site_tagline">Site Tagline</label>
                    <input type="text" id="site_tagline" name="site_tagline" class="form-input"
                           value="<?= e(getSetting('site_tagline', 'Style for Every Generation')) ?>"
                           placeholder="Style for Every Generation">
                </div>

                <div class="form-group">
                    <label class="form-label" for="instagram_url">Instagram URL</label>
                    <input type="url" id="instagram_url" name="instagram_url" class="form-input"
                           value="<?= e(getSetting('instagram_url', '')) ?>" placeholder="https://instagram.com/rachaita">
                </div>
            </div>

            <div class="admin-card mb-5">
                <h3 class="admin-card__title mb-4">Change Password</h3>
                <div class="form-group">
                    <label class="form-label" for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-input"
                           placeholder="Leave blank to keep current" minlength="8" autocomplete="new-password">
                    <span class="form-hint">Minimum 8 characters</span>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn--full btn--lg">
                <?= icon('check', 20) ?> Save Settings
            </button>
        </div>
    </div>
</form>

<style>
@media (max-width: 767px) {
    div[style*="grid-template-columns: 1fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
