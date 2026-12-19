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

- `includes/config.php`, SQL dumps, archives (`*.zip`), runtime logs, and uploaded product images are excluded via `.gitignore`.
- Set `APP_ENV` to `'production'` on live hosting so errors are logged rather than displayed and cookies require HTTPS.
