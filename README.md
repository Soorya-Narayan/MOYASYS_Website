# Moyasys Controls website — Phase 1

Two pages (Home + Contact), each in English and Arabic, built by MEX AI.
Version 2: corporate layout in the style of enverawater.com, as requested by the client.

| Page | English | Arabic |
|---|---|---|
| Home | `/en/` | `/ar/` |
| Contact | `/en/contact/` | `/ar/contact/` |

`/` sends visitors to Arabic or English based on their browser language (and remembers their choice).

## Folder layout

```
site/                  ← upload this folder as the web root
  en/  ar/             pages
  assets/css|js|fonts|img
  api/contact.php      form handler (PHP 8.1+)
  api/config.sample.php  copy to config.php on the server
  api/lib/PHPMailer    SMTP library (v6.9.3, LGPL)
  api/storage/         inquiry log + rate-limit data (private)
  sitemap.xml  robots.txt  404.html  .htaccess
deploy/nginx.conf      Nginx server block
tools/                 page generator (edit content.py, run build_site.py) + check_site.py tests
AGENTS.md              instructions for AI coding agents (Antigravity, Claude, Gemini…)
.agents/rules/         extra agent rules for CSS/RTL and the PHP form
```

## Before go-live — checklist

0. **Confirm the solution 'Technologies' and 'Markets served' lists, the industries and the four highlight cards** in `content.py` — they were written by MEX AI as a starting point.
1. **Confirm contact details** in `tools/content.py` (`SITE` and `address` / `hours`), then run `python3 tools/build_site.py`.
   The phone number, email, office address, working hours and map location are placeholders from the mockup.
2. **Logo**: replace the gear mark in `tools/art.py` (`logo_mark`) or swap in the client's SVG logo.
3. **Photos** (optional): save JPG/WebP files in `site/assets/img/photos/` with these names and rebuild —
   `hero-1` … `hero-4` (1920×900), `contact-hero` (1920×600), `card-water`, `card-flow`, `card-marine`,
   `card-industrial`, `card-control`, `card-environmental` (1280×720), and `industry-oilgas`, `industry-utilities`, `industry-power`, `industry-ports`, `industry-environment`, `industry-infrastructure` (600×600, shown as circles). Each photo automatically replaces its illustration.
4. **Arabic text**: have a native speaker review `content.py` → `T["ar"]`. Add the official Arabic company name if there is one.
5. **Server config**: copy `site/api/config.sample.php` → `site/api/config.php` and fill in:
   SMTP host/user/password, recipient mailboxes, Turnstile secret. Move `storage_dir` outside the web root if possible.
6. **Keys in the page**: set `ga4` (GA4 Measurement ID) and `turnstile` (Turnstile site key) in `content.py`, rebuild.
7. **DNS / email**: add SPF, DKIM and DMARC records for the SMTP provider (see Technical Specification, section 05).
8. **SSL**: issue a certificate, then test `https://moyasys.com` and that `www` and `http` redirect to it.
9. Submit `https://moyasys.com/sitemap.xml` in Google Search Console and Bing Webmaster Tools.

## Hosting requirements

- Apache 2.4 (uses `.htaccess`) **or** Nginx (`deploy/nginx.conf`), PHP 8.1+ with `curl`, `mbstring`, `openssl`.
- `site/api/storage/` must be writable by the web server user.

## Form behaviour

- Validation in the browser and again on the server; honeypot, minimum fill time, 5 posts / 10 min per IP, origin check, Cloudflare Turnstile.
- Every inquiry is saved to `storage/inquiries-YYYY-MM.jsonl` **before** emailing, so nothing is lost if email fails.
- Team email goes to the mailbox for the inquiry type, with Reply-To set to the visitor; the visitor gets a bilingual acknowledgement with a reference number.
- Set `'transport' => 'log'` in config.php to test without sending email.

## Analytics & privacy

GA4 loads only after the visitor accepts analytics in the cookie banner (Google Consent Mode v2).
Tracked events: `generate_lead`, `whatsapp_click`, `phone_click`, `email_click`, `language_switch`, `map_open`.
Google Maps loads only when the visitor clicks the map.

## Developing with an AI agent (Antigravity, Claude, Gemini)

Open this folder (the one containing `AGENTS.md`) as the workspace. Antigravity loads `AGENTS.md`
and `.agents/rules/*.md` automatically, so the agent knows the structure, the bilingual/RTL rules,
the design system, the Phase 1 scope and how to test.

Typical loop: ask for a change → the agent edits `tools/content.py` / `tools/build_site.py` / CSS →
runs `python tools/build_site.py` → runs `python tools/check_site.py` → you review the screenshots
in `tools/screenshots/`.

One-time setup on your computer: Python 3.10+, PHP 8.1+, then
`pip install playwright && python -m playwright install chromium`.
