# Contributing to Rachaita E-Commerce

Thanks for contributing! Please follow these conventions to keep changes safe, readable, and consistent with the existing PHP + MySQL codebase.

## Local Setup

1. Copy `includes/config.example.php` to `includes/config.php` and configure local database credentials (`APP_ENV = 'development'`).
2. Import `database/schema.sql` into a local MySQL database after replacing `REPLACE_WITH_BCRYPT_HASH` with a bcrypt hash (cost `12`).
3. Ensure `logs/` and `uploads/products/` are writable by your local PHP process.
4. Keep `includes/config.php`, SQL dumps, archives, and uploaded product images untracked — they are ignored by `.gitignore`.

## Code & Security Conventions

- **Database queries:** Always use the PDO prepared-statement helpers in `includes/db.php` (`dbFetchAll`, `dbFetchOne`, `dbExecute`, `dbInsert`). Never concatenate user input into SQL strings.
- **CSRF protection:** Call `requireCsrf()` on every state-changing `POST` endpoint and return a fresh token when required by the frontend.
- **Authentication:** Include `admin/includes/admin-auth.php` (or call `requireAdminAuth()`) at the top of every protected admin page and admin API handler.
- **Validation & escaping:** Validate inputs with the helpers in `includes/security.php` and escape dynamic HTML output with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **File uploads:** Always validate uploads with `validateImageUpload()` and re-encode images through `safeImageUpload()`.
- **Secrets:** Never commit credentials, phone numbers, real customer PII, or debug scripts (`test.php`).

## Before Opening a Pull Request

- Check `git status` and `git diff --cached` to confirm no secrets, logs, or media uploads are staged.
- Keep commits small and focused on one logical change.
- Run PHP syntax checks (`php -l <file>`) on every modified `.php` file.
- Test affected storefront flows (catalog, search, cart, contact form) and admin flows locally.
