# Magento 2 Admin Login Alert

Free Magento 2 module from M-Connect Media. It emails you when an admin account signs in from a new IP address or browser, or when someone keeps failing to sign in to your admin, and it keeps a login history you can read in the admin.

- Product page: [mconnectmedia.com/magento-2-admin-login-alert.html](https://www.mconnectmedia.com/magento-2-admin-login-alert.html)
- Background and setup notes: [Magento admin login alerts](https://www.mconnectmedia.com/blog/magento-admin-login-alert/)

## The problem

Magento does not tell anyone when an admin signs in. If a password leaks, through phishing, a reused password or an old developer laptop, the attacker can sign in and you find out only when something breaks. The admin also gives no warning when a bot tries hundreds of passwords against it. Magento locks the account after several failures, but nobody is told that it happened.

Magento also keeps no list of past admin logins in Open Source. When you suspect a problem, there is nothing to check.

## What this module does

- Records every admin sign-in attempt in the table `mconnect_admin_login_log`: username, admin user ID (successful logins only), IP address, browser string, result and time.
- **New login email.** When an admin signs in successfully, the module looks for a successful login by the same admin from the same IP address with the same browser string in the last 90 days. If there is none, it sends a "New admin login" email.
- **Failed logins email.** After each failed sign-in, it counts the failures for that username and the failures from that IP address in the last 15 minutes. When either count reaches 5, it sends a "Failed admin logins" email. After an email, the same username from the same IP address sends no more for an hour. A new username from that address, or a new address for that username, can send another one when it reaches the limit itself.
- Shows the history under **System > Admin Login History**, newest first, 50 rows per page, with a filter for successful or failed logins.
- A daily cron job deletes history older than 90 days, 1,000 rows at a time.
- Each email shows the username, IP address, browser string and time in your store time zone, and ends with "If this was not you, change the password and check System > Admin Login History."

**First login after install.** Right after install the table is empty, so every admin would look new and you would get one "new login" email per admin. To avoid that, when an admin has no successful login on record yet (by user ID or username), the module records the login and sends no email. Failed attempts before that do not count. From the second login on, the normal rule applies. The same thing happens when an admin hasn't signed in for longer than "Keep History For" (90 days by default): their old logins are deleted, so the next one is recorded without an email. Raise that number if you have accounts that are rarely used.

All errors are caught and written to `var/log/admin_login_alert.log`. A broken mail server or a database problem never stops an admin from signing in.

## What it does not do

- It does not block anyone. Magento's own lockout (Stores > Configuration > Advanced > Admin > Security) still decides when an account is locked. Use it together with two-factor authentication, a custom admin URL and an IP allow list where you can.
- It does not record logins through the REST admin token endpoint (`/V1/integration/admin/token`), because Magento does not fire the same events there.
- A wrong CAPTCHA on the admin sign-in page counts as a failed login, because Magento reports it through the same event.
- The browser check compares the full browser string. A browser update changes that string, so you can get a "new login" email after a browser update on a known computer.
- If the admin sits behind a proxy or CDN that Magento is not set up to trust, every login shows the proxy IP address. Configure the real client IP header for your setup first. When you set the client IP header, also pass the exact IP addresses of your proxies as `trustedProxies` to `Magento\Framework\HTTP\PhpEnvironment\RemoteAddress` (ranges are not supported). With only `alternativeHeaders` set, Magento uses the first address in `X-Forwarded-For`, which any visitor can fake, so the login alert can show a false address. Block direct access to the web server too, or a visitor can skip the proxy and send the header themselves.
- The "once per hour" limit for failed login emails uses the Magento cache. Flushing the cache resets it.
- Nothing is sent to any outside server. Emails go only to the addresses you set.

## Settings

Stores > Configuration > M-Connect Media > Admin Login Alert. All settings are global (default scope).

| Setting | Config path | Default |
|---|---|---|
| Enabled | `mconnect_admin_login_alert/general/enabled` | `1` |
| Send Alerts To (comma separated) | `mconnect_admin_login_alert/general/recipients` | empty, uses the General Contact email (`trans_email/ident_general/email`) |
| Email Sender | `mconnect_admin_login_alert/general/sender` | `general` |
| New Login Alert: Enabled | `mconnect_admin_login_alert/new_device/enabled` | `1` |
| Remember Known Logins For (Days) | `mconnect_admin_login_alert/new_device/days` | `90` |
| Failed Login Alert: Enabled | `mconnect_admin_login_alert/failed/enabled` | `1` |
| Failed Logins Threshold | `mconnect_admin_login_alert/failed/threshold` | `5` |
| Time Window (Minutes) | `mconnect_admin_login_alert/failed/window_minutes` | `15` |
| Keep History For (Days) | `mconnect_admin_login_alert/log/retention_days` | `90` |

With Enabled set to No, nothing is recorded, no email is sent and the cleanup cron does nothing. Keep the history at least as long as the "Remember Known Logins" days, or known logins are deleted early and you get extra emails, or none for an admin whose history is all gone.

The email templates are "Admin Login Alert: New Login" and "Admin Login Alert: Failed Logins". You can load them in Marketing > Email Templates to read them.

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9 |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Backend`, `Magento_User`, `Magento_Email`, `Magento_Config`, `Magento_Store` |

Magento cron must run for the history cleanup. Magento must be able to send email for the alerts.

<!-- mcm-screenshots:start -->
## Video guide

[![Admin Login Alert for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Admin Login Alert for Magento 2: Admin login history](docs/login-history.png)
*Admin login history* Every admin sign-in attempt is listed with the username, result, IP address and browser, newest first, so you can check who got into the admin and from where.

![Admin Login Alert for Magento 2: Failed sign-ins in one view](docs/failed-logins.png)
*Failed sign-ins in one view* The Failed filter shows only refused sign-ins. Here a script tried the username administrator six times in a row, which is the pattern of a password-guessing bot.

![Admin Login Alert for Magento 2: Email for a sign-in from a new browser](docs/new-login-email.png)
*Email for a sign-in from a new browser* When an admin signs in from an IP address and browser they have not used in the last 90 days (you can change the number), you get this email with the username, IP, browser and time.

![Admin Login Alert for Magento 2: Email for repeated failed sign-ins](docs/failed-logins-email.png)
*Email for repeated failed sign-ins* Five failed sign-ins for one username or one IP address within 15 minutes trigger this email. You get at most one per username or IP each hour, so a long attack does not flood your inbox.

![Admin Login Alert for Magento 2: Settings](docs/settings.png)
*Settings* Choose who gets the alerts, how long a known device is remembered, the failed sign-in threshold and time window, and how many days of history to keep.

![Admin Login Alert for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## Install with Composer

```bash
composer config repositories.magento2-admin-login-alert vcs https://github.com/mcsventures/magento2-admin-login-alert
composer require mconnect/module-admin-login-alert:^1.0
bin/magento module:enable Mconnect_AdminLoginAlert
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/AdminLoginAlert`, then run the same `bin/magento` commands as above.

## Check that it works

1. Confirm the module and its table:

```bash
bin/magento module:status Mconnect_AdminLoginAlert
mysql -e "SHOW CREATE TABLE mconnect_admin_login_log\G" your_database
```

2. Sign out of the admin and sign in again. The first login of each admin is recorded without an email. Then sign in from a different browser or another network. You get a "New admin login" email.

3. On the admin sign-in page, enter a wrong password 5 times for any username. You get one "Failed admin logins" email. More failures for that username from the same address send no more email within the hour.

4. Open **System > Admin Login History** and look for your attempts, or query the table:

```bash
mysql -e "SELECT created_at, username, ip, result FROM mconnect_admin_login_log ORDER BY entity_id DESC LIMIT 10" your_database
```

Times in the table are stored in UTC. The admin page and the emails show them in your store time zone. Sent emails and errors are logged in `var/log/admin_login_alert.log`.

## Uninstall

```bash
bin/magento module:disable Mconnect_AdminLoginAlert
composer remove mconnect/module-admin-login-alert
bin/magento setup:upgrade
bin/magento cache:flush
```

If the `mconnect_admin_login_log` table is still there afterwards and you do not need the history, drop it with `DROP TABLE mconnect_admin_login_log;`. Export it first if you want to keep it.

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-admin-login-alert/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions. If you want someone to check how your admin is protected, or to look after the store month to month, see our [Magento security audit](https://www.mconnectmedia.com/magento-security-audit), [Magento support plans](https://www.mconnectmedia.com/magento-support-services) or [contact us](https://www.mconnectmedia.com/contact).

Want the alerts in Slack or another tool instead of email? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can add that.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Store Health Check: [GitHub](https://github.com/mcsventures/magento2-store-health-check), [product page](https://www.mconnectmedia.com/magento-2-store-health-check.html)
- Spam Registration Blocker: [GitHub](https://github.com/mcsventures/magento2-spam-registration-blocker), [product page](https://www.mconnectmedia.com/magento-2-spam-registration-blocker.html)

- Cron Watchdog: [GitHub](https://github.com/mcsventures/magento2-cron-watchdog) | [Product page](https://www.mconnectmedia.com/magento-2-cron-watchdog.html)

- Security Headers: [GitHub](https://github.com/mcsventures/magento2-security-headers) | [Product page](https://www.mconnectmedia.com/magento-2-security-headers.html)

- Log and DB Cleaner: [GitHub](https://github.com/mcsventures/magento2-log-db-cleaner) | [Product page](https://www.mconnectmedia.com/magento-2-log-db-cleaner.html)

- Layered Navigation Noindex: [GitHub](https://github.com/mcsventures/magento2-layered-nav-noindex) | [Product page](https://www.mconnectmedia.com/magento-2-layered-nav-noindex.html)

- CMS Script Watch: [GitHub](https://github.com/mcsventures/magento2-cms-script-watch) | [Product page](https://www.mconnectmedia.com/magento-2-cms-script-watch.html)

- Admin Account Alert: [GitHub](https://github.com/mcsventures/magento2-admin-account-alert) | [Product page](https://www.mconnectmedia.com/magento-2-admin-account-alert.html)

- CSP Report Collector: [GitHub](https://github.com/mcsventures/magento2-csp-report-collector) | [Product page](https://www.mconnectmedia.com/magento-2-csp-report-collector.html)

- Failed Payment Log: [GitHub](https://github.com/mcsventures/magento2-failed-payment-log) | [Product page](https://www.mconnectmedia.com/magento-2-failed-payment-log.html)

- Pending Order Cancel: [GitHub](https://github.com/mcsventures/magento2-pending-order-cancel) | [Product page](https://www.mconnectmedia.com/magento-2-pending-order-cancel.html)

- Email Log: [GitHub](https://github.com/mcsventures/magento2-email-log) | [Product page](https://www.mconnectmedia.com/magento-2-email-log.html)

- CMS Revision History: [GitHub](https://github.com/mcsventures/magento2-cms-revision-history) | [Product page](https://www.mconnectmedia.com/magento-2-cms-revision-history.html)

- Low Stock Digest: [GitHub](https://github.com/mcsventures/magento2-low-stock-digest) | [Product page](https://www.mconnectmedia.com/magento-2-low-stock-digest.html)

- Guest Cart Guard: [GitHub](https://github.com/mcsventures/magento2-guest-cart-guard) | [Product page](https://www.mconnectmedia.com/magento-2-guest-cart-guard.html)

- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log) | [Product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)

- Admin Session Manager: [GitHub](https://github.com/mcsventures/magento2-admin-session-manager) | [Product page](https://www.mconnectmedia.com/magento-2-admin-session-manager.html)

- Category Mass Assign: [GitHub](https://github.com/mcsventures/magento2-category-mass-assign) | [Product page](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)

- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold) | [Product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit) | [Product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)

- Order Comment Author: [GitHub](https://github.com/mcsventures/magento2-order-comment-author) | [Product page](https://www.mconnectmedia.com/magento-2-order-comment-author.html)

- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order) | [Product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: https://www.mconnectmedia.com/magento-2-extensions.html

## License

MIT. See [LICENSE](LICENSE).
