# Deployment Guide — Rachaita E-Commerce

This guide covers deploying the application on Apache shared hosting (such as ProFreeHost / cPanel) or a standard LAMP server.

## Prerequisites

- **PHP** 8.0+ with `pdo_mysql`, `gd`, `fileinfo`, and `mbstring` extensions enabled
- **MySQL** 5.7+ or **MariaDB** 10.3+
- **Apache** with `mod_rewrite`, `mod_headers`, `mod_deflate`, and `mod_expires` enabled (`AllowOverride All` for `.htaccess`)
- **HTTPS** certificate configured on your live domain

## 1. Upload Application Files

Upload the tracked repository files to your web root (usually `public_html/`). Do **not** upload:

- Local debug scripts (`test.php`)
- Database dumps (`*.sql` other than `database/schema.sql` for setup)
- Archives (`*.zip`, `*.tar.gz`)

Keep `includes/.htaccess`, `.htaccess`, and `uploads/products/.htaccess` intact — note that some FTP clients hide dotfiles by default.

## 2. Create `includes/config.php`

Copy `includes/config.example.php` to `includes/config.php` and set production values:

```php
define('APP_ENV', 'production');
define('SITE_URL', 'https://your-domain.example'); // no trailing slash
define('DB_HOST', 'your_db_host');
define('DB_NAME', 'your_db_name');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('WHATSAPP_NUMBER', '91XXXXXXXXXX'); // country code + number, no +
```

Setting `APP_ENV` to `'production'` enables:

- `session.cookie_secure = 1` (HTTPS-only session cookies)
- `display_errors = 0` and `error_reporting(0)`
- Error logging to `logs/error.log`

> On dedicated or VPS hosting, move `config.php` outside `public_html` and update the `require_once` path. On shared hosting where that isn't possible, confirm `includes/.htaccess` blocks direct HTTP requests.

## 3. Initialize the Database

1. Create a MySQL database (`utf8mb4` / `utf8mb4_unicode_ci`) and a dedicated database user with privileges limited to that database.
2. Generate a bcrypt password hash (cost `12`) for your admin account:

   ```bash
   php -r "echo password_hash('ReplaceWithStrongUniquePassword', PASSWORD_BCRYPT, ['cost' => 12]), PHP_EOL;"
   ```

3. Edit `database/schema.sql` to replace:
   - `REPLACE_WITH_BCRYPT_HASH` with the generated hash
   - `91XXXXXXXXXX` with your real WhatsApp number
   - Default `admin` email/username and seed `site_settings` values
4. Import `database/schema.sql` via phpMyAdmin or the MySQL CLI:

   ```bash
   mysql -u your_db_user -p your_db_name < database/schema.sql
   ```

5. Delete or keep `database/schema.sql` outside public access (the root `.htaccess` already denies `/database/`).

## 4. Directory Permissions

Ensure PHP can write to runtime directories without granting unnecessary access:

- `logs/` — writable by PHP (`755` or `775` depending on PHP handler)
- `uploads/products/` — writable by PHP, with `uploads/products/.htaccess` blocking script execution

## 5. SEO & Live Domain Check

- Update the `Sitemap:` line in `robots.txt` to match your live domain.
- Verify HTTPS redirects HTTP requests cleanly at the hosting panel or reverse-proxy layer.

## 6. Post-Deploy Verification Checklist

- [ ] Visiting `/includes/config.php`, `/database/schema.sql`, and `/logs/error.log` returns `403` (or redirects via `ErrorDocument 403`).
- [ ] Directory listing is disabled on `/assets/` and `/uploads/products/`.
- [ ] Uploading a non-image or renamed `.php` file in admin is rejected, and valid JPG/PNG/WebP uploads succeed.
- [ ] Admin login works over HTTPS, and session cookies include `HttpOnly`, `Secure`, and `SameSite=Strict`.
- [ ] Contact form stores messages in `contact_messages` and rate-limits after 3 submissions per hour per IP.
- [ ] WhatsApp checkout redirect opens with the configured store number and cart summary.
- [ ] PHP errors write to `logs/error.log` instead of displaying in browser output.
- [ ] If using Nginx instead of Apache, translate all `.htaccess` rules into server `location` blocks before going live.
