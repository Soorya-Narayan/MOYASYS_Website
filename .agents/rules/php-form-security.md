---
trigger: glob
globs: wp-theme/moyasys/inc/**/*.php, wp-theme/moyasys/templates/**/*.php
description: Security rules for the Moyasys theme PHP (form, admin screens, settings)
---

# PHP and security rules

- Every admin action: `current_user_can()` + nonce (`check_admin_referer` / `wp_verify_nonce`). Every saved value goes through a sanitiser (`moy_sanitize_field`, `sanitize_text_field`, `sanitize_email`, `wp_kses_post`, `absint`).
- Every output is escaped at the point of output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`). Use `// phpcs:ignore` only for static SVG or already-escaped helpers, with a reason.
- Never store or print secrets in the repository. SMTP and Turnstile secrets come from `wp-config.php` constants (`MOY_SMTP_PASS`, `MOY_TURNSTILE_SECRET`) or Settings.
- Inquiry form order must stay: origin → honeypot → min time → rate limit → validation → Turnstile → save inquiry → email. The inquiry is saved before any email attempt.
- Store visitor IPs only as the salted hash; never log message bodies or personal data to the PHP error log.
- Inquiries are private: post type not public, not in REST. Keep it that way.
- Use WordPress APIs (`wp_remote_post`, `wp_mail`, `WP_Query`/`get_posts`, `$wpdb->prepare` if ever needed); no raw SQL with user input, no `eval`, no file writes in the theme.
- Run `php -l` on changed files and `python wp-theme/tools/check_wp.py …` (it tests the form end to end).
