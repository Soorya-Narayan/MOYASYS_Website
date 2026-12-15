---
trigger: glob
globs: site/api/**/*.php, site/.htaccess, deploy/nginx.conf
description: Security rules for the contact form backend and server config
---

# Form backend and server rules

- Never edit `site/api/lib/PHPMailer/*` (vendored library). Upgrade by replacing the files with a newer official release.
- Never put real credentials in any file in the repository. Only `config.php` (git-ignored, created on the server) holds them; `config.sample.php` keeps placeholders.
- Every POST field must be: read through `field()`, length-limited, whitelisted where it is a choice (type, area), and validated server-side even if the browser validates it.
- Escape all user data with `htmlspecialchars` in HTML emails. Only pass user data to PHPMailer via its setters (`addReplyTo`, `addAddress`); never build raw headers.
- Keep the order: spam checks → validation → CAPTCHA → save to storage → send email. The inquiry must be saved before any email attempt.
- Store IPs only as the salted hash; do not log full message bodies to the PHP error log.
- `api/storage/`, `api/lib/`, `api/config*.php` must stay unreachable over HTTP: keep `site/.htaccess`, `site/api/.htaccess` and `deploy/nginx.conf` consistent.
- Any new third-party domain (scripts, iframes, fetch) must be added to the Content-Security-Policy in both `site/.htaccess` and `deploy/nginx.conf`.
- Test with `python tools/check_site.py` (it runs the form end to end in `log` mode) and `php -l site/api/contact.php`.
