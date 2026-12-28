# Security Policy

## Supported Versions

Only the latest commit on the `main` branch receives security fixes.

| Branch / Version | Supported |
| ---------------- | --------- |
| `main` (latest)  | Yes       |
| Older commits    | No        |

## Reporting a Vulnerability

Please **do not** report security vulnerabilities through public GitHub issues, discussions, or pull requests.

Instead, report vulnerabilities privately using **GitHub Security Advisories** ("Report a vulnerability" under the repository's **Security** tab).

Include as much of the following as you can:

- Description of the issue and potential impact
- Affected file(s), endpoint(s), or configuration
- Steps to reproduce (or a minimal proof of concept)
- Any suggested fix or mitigation

Please allow reasonable time to verify, patch, and test a fix before disclosing details publicly.

## Handling Secrets & Sensitive Files

The following files must never be committed to version control (enforced via `.gitignore`):

- `includes/config.php` (database credentials, `SITE_URL`, and `WHATSAPP_NUMBER`)
- Environment and key files (`.env`, `.env.*`, `*.pem`, `*.key`, `*.p12`, `*.pfx`)
- Raw database dumps and archives (`*.sql` except sanitized `database/schema.sql`, `*.zip`, `*.tar.gz`, `*.rar`, `*.bak`)
- Runtime logs (`logs/*` except `logs/.gitkeep`)
- Uploaded product and category media (`uploads/products/*`, `uploads/categories/*`, except each directory's `.htaccess`)
- Local debug scripts (`test.php`)

If a secret is ever committed accidentally, rotate the credential immediately and purge it from repository history.

## Implemented Security Controls

The repository implements the following baseline protections:

### Database Access (`includes/db.php`)
- Singleton PDO connection with `PDO::ATTR_EMULATE_PREPARES => false` (native prepared statements)
- `PDO::MYSQL_ATTR_MULTI_STATEMENTS => false` to block stacked queries
- Parameterized query helpers (`dbFetchAll`, `dbFetchOne`, `dbExecute`, `dbInsert`)
- Generic database error message when `APP_DEBUG` is `false` (detailed error written to `error_log`)

### Authentication & Sessions (`includes/auth.php`, `includes/config.example.php`, `admin/includes/admin-auth.php`)
- Password hashing with `PASSWORD_BCRYPT` at cost `12` (`BCRYPT_COST`)
- Password strength checks requiring at least 8 characters, uppercase, lowercase, and a digit
- Constant-time `password_verify()` check (including a dummy verification when a username is not found)
- Brute-force lockout after `5` failed login attempts (`MAX_LOGIN_ATTEMPTS`) for `15` minutes (`LOCKOUT_DURATION`)
- Session ID regeneration via `session_regenerate_id(true)` (and CSRF token rotation) on login, logout, timeout, and fingerprint mismatch
- Admin inactivity timeout (`SESSION_TIMEOUT` = 30 minutes) and IP + User-Agent fingerprint binding via `requireAdminAuth()`
- Session cookie settings: custom name `RACHAITA_SID`, `HttpOnly`, `SameSite=Strict`, `use_strict_mode=1`, `use_only_cookies=1`, `use_trans_sid=0`, `sid_length=48`, `sid_bits_per_character=6`, and `Secure` enabled when `APP_ENV === 'production'`

### CSRF, Validation & Rate Limiting (`includes/security.php`, `api/contact.php`)
- Per-session CSRF tokens generated with `random_bytes(32)`, compared using timing-safe `hash_equals()` (`verifyCsrfToken` / `requireCsrf`), accepted via form field or `X-CSRF-Token` header, and rotated on authentication changes (`regenerateSession()` / `generateCsrfToken(true)`)
- Server-side input validators with explicit string type checks for names, emails, Indian 10-digit phone numbers, prices, quantities (`1–10`), and slugs
- Proxy/CDN IP headers (`CF-Connecting-IP`, `X-Forwarded-For`) ignored unless `TRUST_PROXY_HEADERS` is explicitly set to `true` in `config.php`; validated with `filter_var(..., FILTER_VALIDATE_IP)`
- Database-backed IP rate limiting for the contact form (`CONTACT_RATE_LIMIT` = `3` submissions per `CONTACT_RATE_WINDOW` = `3600` seconds)

### Upload Protection (`includes/security.php`, `uploads/products/.htaccess`, `uploads/categories/.htaccess`)
- Upload checks covering PHP upload error codes, `MAX_UPLOAD_SIZE` (2 MB), allowed extensions (`jpg`, `jpeg`, `png`, `webp`), `finfo(FILEINFO_MIME_TYPE)`, and `getimagesize()`
- Image re-encoding directly from the upload temp file through GD (`safeImageUpload()`) with resizing to `MAX_IMAGE_WIDTH` to strip embedded metadata and polyglot payloads
- Apache rules in `uploads/products/.htaccess` and `uploads/categories/.htaccess` blocking script execution (`Options -ExecCGI`, `RemoveHandler`, denying `.php`/`.phtml`/`.phar`/`.cgi`/`.pl`/`.py`/`.jsp`/`.asp`/`.sh`, and allowing only `jpg|jpeg|png|webp|gif` files)

### HTTP & Apache Hardening (`.htaccess`, `includes/.htaccess`, `includes/security.php`, `includes/seo.php`)
- Direct HTTP access denied for `includes/` and sensitive root PHP include filenames
- Dotfiles (except `.well-known`), `database/`, and `logs/` blocked via `mod_rewrite`
- Directory listing disabled (`Options -Indexes`)
- Canonical and Open Graph URLs built from configured `SITE_URL` instead of `$_SERVER['HTTP_HOST']` to prevent Host header injection
- Response headers from `sendSecurityHeaders()`: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, and a `Content-Security-Policy` with `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, and `frame-ancestors 'self'`
- Apache `mod_headers` fallback sets `X-Content-Type-Options: nosniff` and `X-Frame-Options: SAMEORIGIN`

## Production Hardening Checklist

Before deploying publicly:

- [ ] Copy `includes/config.example.php` to `includes/config.php` and set `APP_ENV` to `'production'` so `display_errors` is disabled, errors log to `logs/error.log`, and session cookies require HTTPS.
- [ ] Move `config.php` outside `public_html` when your host supports it; otherwise verify `.htaccess` overrides are active.
- [ ] Serve the entire site over HTTPS only (redirect HTTP to HTTPS at the host or proxy layer).
- [ ] Replace `REPLACE_WITH_BCRYPT_HASH` (using `password_hash(..., PASSWORD_BCRYPT, ['cost' => 12])`) and `91XXXXXXXXXX` in `database/schema.sql` before importing, and use a strong unique admin password.
- [ ] Grant the database user least-privilege access limited to this application's database.
- [ ] Confirm `logs/` and `uploads/products/` are writable by PHP, non-world-writable where hosting permits, and that script execution is blocked in `uploads/products/`.
- [ ] If running on Nginx or Apache with `AllowOverride None`, replicate all `.htaccess` deny rules in the server configuration.

## Known Considerations

- **Proxy IP headers:** Leave `TRUST_PROXY_HEADERS` set to `false` in `includes/config.php` unless the app sits strictly behind a reverse proxy/CDN that overwrites `CF-Connecting-IP` and `X-Forwarded-For`.
- **Content Security Policy:** The current CSP allows `'unsafe-inline'` for `script-src` and `style-src`. Consider moving inline scripts/styles to external files or nonces to tighten XSS defense.
- **Delete path hygiene:** Keep `product_images.image_path` strictly validated as safe basenames without directory traversal segments before filesystem deletion in `admin/api/product-delete.php` (category image deletion already uses `basename()`).
