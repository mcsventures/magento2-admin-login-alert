# Changelog

## 1.0.0 (2026-12-05)
- First release.
- Record every admin login, successful and failed, in the `mconnect_admin_login_log` table (username, user ID, IP address, browser string and its SHA-256 hash, result, time).
- Email when an admin signs in from an IP address and browser that user has not used with a successful login in the last 90 days (configurable). The first recorded login of each admin after install is stored without an email.
- Email when one username or one IP address reaches 5 failed logins within 15 minutes (both configurable). At most one email per username or IP address per hour.
- Configurable recipients (falls back to the General Contact email) and sender identity.
- Admin page System > Admin Login History, newest first, filter by result, 50 rows per page.
- Daily cron job that deletes history older than 90 days (configurable), in batches.
- Errors are written to `var/log/admin_login_alert.log` and never block an admin login.
