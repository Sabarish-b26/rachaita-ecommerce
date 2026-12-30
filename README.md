# Rachaita E-Commerce

PHP + MySQL e-commerce catalog with an admin dashboard, cart, search, contact form, and WhatsApp order redirect.

## Local & Production Setup

1. **Create config file:** Copy `includes/config.example.php` to `includes/config.php` and fill in `SITE_URL`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `WHATSAPP_NUMBER`.
2. **Generate an admin password hash:**
   ```bash
   php -r "echo password_hash('ReplaceWithStrongPassword', PASSWORD_BCRYPT, ['cost' => 12]), PHP_EOL;"
   ```
3. **Import database schema:** Replace `REPLACE_WITH_BCRYPT_HASH` (and `91XXXXXXXXXX`) in `database/schema.sql`, then import it into MySQL.
4. **Permissions:** Ensure `logs/` and `uploads/products/` are writable by PHP.

## Security Notes

- `includes/config.php`, SQL dumps, archives (`*.zip`), runtime logs, and uploaded product/category images are excluded via `.gitignore`.
- Set `APP_ENV` to `'production'` on live hosting so errors are logged rather than displayed and cookies require HTTPS.

## Documentation & CI

- **[SECURITY.md](SECURITY.md)** — Vulnerability reporting, implemented security controls, and production hardening checklist.
- **[DEPLOYMENT.md](DEPLOYMENT.md)** — Step-by-step Apache / shared-hosting and LAMP deployment guide.
- **[CONTRIBUTING.md](CONTRIBUTING.md)** — Local setup, coding conventions, and PR checklist.
- **`.github/workflows/php-lint.yml`** — Runs `php -l` syntax checks across tracked PHP files on PHP 8.2.
