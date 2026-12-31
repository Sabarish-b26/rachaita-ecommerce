## Summary

<!-- Briefly describe what changed and why. -->

## Security & Quality Checklist

- [ ] No credentials, SQL dumps, logs, or uploaded media staged
- [ ] Database queries use prepared-statement helpers from `includes/db.php`
- [ ] State-changing `POST` endpoints call `requireCsrf()`
- [ ] Protected admin pages/APIs call `requireAdminAuth()`
- [ ] Dynamic HTML output is escaped with `e()`
- [ ] PHP syntax lint (`php -l`) passes via CI
