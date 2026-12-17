# Moyasys Controls website

Bilingual (English / Arabic) corporate website for Moyasys Controls (moyasys.com), built by MEX AI.
Stage 1 = Home + Contact. Stage 2 = remaining pages of the Essential package (up to 8 in total).

## What is in this folder

| Folder | What it is |
|---|---|
| `wp-theme/moyasys/` | **The website**: a custom WordPress theme. This is what goes live. |
| `dist/moyasys-theme-1.0.10.zip` | The same theme, zipped, ready for Appearance → Themes → Add New → Upload. |
| `wp-theme/tools/check_wp.py` | Automated test (pages, both languages, mobile, form, admin editing). |
| `docs/CLIENT-EDITING-GUIDE.md` | How MOYASYS edits their website (hand over at launch). |
| `static-prototype/` | The approved HTML prototype (design reference only, not deployed). |
| `AGENTS.md`, `.agents/rules/` | Instructions for AI coding agents (Antigravity, Claude, Gemini…). |

Licence: proprietary. See LICENSE and THIRD-PARTY-NOTICES.md.

## Requirements on the hosting

- WordPress 6.4+ (tested on 6.8), PHP 8.0+ (8.2/8.3 recommended), MySQL 8 / MariaDB 10.6+, HTTPS.
- **No plugins are required.** The theme itself provides the two languages, editable fields, inquiry form,
  inquiry inbox, SEO tags and sitemap. Optional: a backup plugin and a security plugin (see below).

## Deploying to the live server

1. Install WordPress on the hosting (most hosts have a one-click installer). Use a strong admin password and
   an admin email on the client's domain. Language: English (the theme handles Arabic itself).
2. **Appearance → Themes → Add New → Upload Theme** → choose `dist/moyasys-theme-1.0.10.zip` → Activate.
3. **Appearance → Moyasys setup** → *Install default content*. This creates Home, Contact, 6 Solutions,
   6 Industries and fills all English + Arabic text.
4. **Settings → Moyasys**: real phone, WhatsApp, email, address, hours, map; inquiry recipients;
   SMTP; GA4 ID; Turnstile keys. Then click **Send test email**.
5. Put secrets in `wp-config.php` instead of the database (recommended):
   ```php
   define( 'MOY_SMTP_HOST', 'email-smtp.me-central-1.amazonaws.com' );
   define( 'MOY_SMTP_PORT', '587' );
   define( 'MOY_SMTP_USER', '…' );
   define( 'MOY_SMTP_PASS', '…' );
   define( 'MOY_TURNSTILE_SECRET', '…' );
   define( 'DISALLOW_FILE_EDIT', true );   // no code editing from the admin
   ```
   Any `Settings → Moyasys` key can be fixed this way: `MOY_` + the key in capitals.
6. **Appearance → Customize → Site Identity**: logo, white footer logo, site icon.
7. Add photos: Pages → Home (hero slides), Solutions / Industries (Featured image), Pages → Contact (header).
8. DNS for email: SPF, DKIM and DMARC records for the SMTP provider (Technical Specification §05).
9. Cloudflare in front (DNS, SSL Full-strict, CDN). Block `/xmlrpc.php` at the firewall or web server.
10. Google Search Console + Bing Webmaster Tools: submit `https://moyasys.com/sitemap.xml`.
11. Run the checks against the live site:
    `python wp-theme/tools/check_wp.py --url https://moyasys.com --no-form` (add `--user/--password` for the admin test).
12. Submit one real inquiry in English and one in Arabic and confirm both emails arrive.

### URLs

`/` redirects to `/en/` or `/ar/` (remembered choice, otherwise browser language).
`/en/` and `/ar/` = Home, `/en/contact/` and `/ar/contact/` = Contact, `/sitemap.xml`, `/robots.txt`.
`/lander` (the old parking page) can be redirected to `/` in the host's redirect settings or Cloudflare.

### Recommended (optional) plugins

- Backups: UpdraftPlus (or the host's daily backups).
- Security / login protection: Wordfence or the host's equivalent; limit login attempts.
- Do **not** install a multilingual plugin (Polylang/WPML) or page builder; the theme already handles both languages.

## Developing locally

Easiest: [Local](https://localwp.com) (Windows/Mac) → create a site → copy or symlink `wp-theme/moyasys` into
`wp-content/themes/` → activate → Appearance → Moyasys setup. Then:

```bash
pip install playwright && python -m playwright install chromium     # once
python wp-theme/tools/check_wp.py --url http://moyasys.local --user admin --password '…'
```

Theme version: bump `Version` in `style.css` and `MOY_VERSION` in `functions.php` together (cache-busting),
then rebuild the zip: `cd wp-theme && zip -r ../dist/moyasys-theme-X.Y.Z.zip moyasys`.
