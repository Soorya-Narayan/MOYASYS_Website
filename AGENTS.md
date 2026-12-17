# AGENTS.md — Moyasys Controls website (WordPress theme)

Instructions for AI coding agents (Antigravity, Claude, Gemini, Cursor…). Read fully before changing anything.
Human setup and deployment: `README.md`. Client editing guide: `docs/CLIENT-EDITING-GUIDE.md`.

## 1. Project

- **Client:** Moyasys Controls (MOYASYS), Saudi Arabia: industrial automation, control systems, water / flow / marine / environmental monitoring.
- **Agency:** MEX AI (sales@mexautomation.in). **Domain:** https://moyasys.com
- **Audience:** engineers, consultants, contractors and procurement in Saudi Arabia / GCC. **Arabic and English are equal.**
- **Visual reference:** client asked for a look like https://enverawater.com. Match the style; never copy their text, images or logo.
- **Deliverable:** a custom WordPress theme in `wp-theme/moyasys/`. No page builder, **no plugins required** (the theme handles languages, fields, form, SEO).

### Scope (PO: Essential package, INR 72,000, two stages)

| Stage | Pages | Status |
|---|---|---|
| Stage 1 (INR 40,000) | Home + Contact, EN + AR, CMS editing, inquiry form, SEO basics, GA4 | Built (theme v1.0.10) |
| Stage 2 (INR 32,000) | Up to 8 pages total: About, Services/Solutions, Industries, Projects gallery, Certifications & partners, Downloads (brochure), Contact | Not started |

Not included (paid add-ons; confirm with the user before building): pages beyond 8, product catalog/datasheet library,
RFQ basket, news/blog, careers, newsletter, CRM, customer portal, parameter search tool, copywriting/translation.

## 2. Golden rules

1. **Both languages, always.** Every visible text exists in English and Arabic. Editable text = field with `lang => true`; interface labels = `inc/strings.php` (`en` and `ar` arrays with identical keys).
2. **Never hard-code marketing copy in templates.** Copy lives in fields (editable by the client) or `inc/default-content.json` (initial values). Templates only output.
3. **CSS logical properties only** (`margin-inline-start`, `inset-inline-end`, `text-align:start`…). Directional icons/gradients need an `html[dir="rtl"]` variant.
4. **Escape all output** (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`); sanitise all input (see `moy_sanitize_field`). Nonces + capability checks on every admin action.
5. **No new plugins, frameworks, build steps or CDNs** without the user's approval. Plain PHP, CSS, vanilla JS, self-hosted fonts.
6. **Never commit secrets.** SMTP/Turnstile secrets go in `wp-config.php` constants on the server (`MOY_SMTP_PASS` etc.).
7. **Don't invent client facts** (years, project counts, certifications, addresses). Leave placeholders and tell the user.
8. **Test before saying done:** `python wp-theme/tools/check_wp.py --url <local site> --user … --password …` and look at the screenshots (desktop + mobile, EN + AR).
9. Keep URLs stable: `/en/…` and `/ar/…` with the same slug in both languages.
10. **Contact map is click-to-load / consent-gated.** Never load Google Maps before cookie consent (PDPL/privacy); keep the click-to-load placeholder (auto-loading only when `moyasys_consent === "granted"`) alongside plain Apple Maps and Google Maps links.

## 3. Layout

```
AGENTS.md  README.md  docs/CLIENT-EDITING-GUIDE.md
.agents/rules/                  extra rules loaded for CSS and PHP work
dist/moyasys-theme-X.Y.Z.zip    installable theme (rebuild after changes)
wp-theme/
  moyasys/                      ← THE THEME
    style.css                   theme header (Version)
    functions.php               loads inc/*, theme supports, image sizes, MOY_VERSION
    header.php footer.php front-page.php page.php 404.php index.php
    templates/contact.php       "Contact" page template (form, consent-gated map + Apple/Google map links)
    inc/strings.php             interface labels EN/AR  ← edit labels here
    inc/lang.php                /en/ /ar/ rewrite rules, moy_lang(), moy_url(), moy_switch_url(), redirects, page_link filter
    inc/settings.php            Settings → Moyasys (moy_opt()), wp-config constant overrides, test email
    inc/post-types.php          moy_solution, moy_industry, moy_inquiry; moy_items()
    inc/fields.php              field schemas (moy_page_schemas, moy_post_schemas), getters, meta boxes, save + sanitise
    inc/template-tags.php       moy_icon, moy_brand, moy_nav_items, moy_contact_url, moy_link, moy_bg_style, moy_section_head
    inc/seo.php                 title/description/canonical/hreflang/OG/JSON-LD, /sitemap.xml, robots.txt
    inc/assets.php              enqueue main.css/main.js, window.SITE, font preload, security headers
    inc/form.php                REST POST /wp-json/moyasys/v1/inquiry, spam checks, Turnstile, SMTP (phpmailer_init), 24-month purge
    inc/inquiries-admin.php     Inquiries list/detail, Handled status, CSV export, menu badge
    inc/setup.php               Appearance → Moyasys setup; moy_install_defaults()
    inc/cleanup.php             disables blog/comments/emoji/XML-RPC, client dashboard widget
    inc/default-content.json    initial EN/AR content used by the installer
    assets/css/main.css         all front-end styles (tokens in :root)
    assets/css/admin.css  assets/js/admin.js   admin field UI (side-by-side EN/AR, image picker)
    assets/js/main.js           slider, menu, reveal, consent + GA4, click-to-load/consent-gated map (with skeleton handoff), Apple/Google map tracking, live language switch (fetch + DOM swap, word animation, FLIP buttons, scroll anchor, head sync, form state kept, reduced-motion respected), skeleton nav with queued popstate + URL-match reload safety net, debounced scroll restore across Back/Forward/reload and no minimum hold (150ms threshold, full-URL prefetch), rubber-band removed, form submit (button-to-progress bar without percentage)
    assets/fonts/  assets/img/  (art/*.svg = illustrations used when no photo)
  tools/check_wp.py             automated test against a running site
  tools/export_content.py       one-time migration from the prototype (don't re-run)
static-prototype/               approved HTML prototype (design reference only)
```

## 4. How content works

- **Languages:** `inc/lang.php` adds rewrite rules `^(en|ar)/?$` (front page) and `^(en|ar)/(.+?)/?$` (pages). `moy_lang()` returns the current code. `/` redirects by cookie `moy_lang` or browser language; un-prefixed page URLs 301 to `/en/…`. Admin is always English.
- **Fields:** each post stores one meta array `_moy` with keys like `hero.0.title.en`, `hero.0.title.ar`, `hero.0.image`. Read with `moy_field( 'hero.0.title' )` (current page) or `moy_post_field( $id, 'main.desc' )`. Fallback: requested language → English → neutral. For Solutions/Industries the English title is the WordPress post title; Arabic is `main.title.ar` (read via `moy_post_field( $id, 'title' )`).
- **Which boxes appear:** `moy_schema_for()` picks `front` (page set as front page), `contact` (template `templates/contact.php`), `page` (any other page: Arabic title + Arabic rich text + SEO), or the post-type schema.
- **Adding a field:** add it to the schema in `inc/fields.php` (label, type, lang, help), output it in the template, add default EN/AR values to `inc/default-content.json`. Types: `text`, `textarea`, `richtext`, `link`, `image`, `select:key=Label,…`.
- **Settings:** `moy_opt( 'phone_display' )`, bilingual keys resolve per language (`address`, `hours`, `location`, `region`, `footer_about`, `wa_text`). A constant `MOY_<KEY>` in wp-config overrides the stored value.
- **Navigation:** `moy_nav_items()` in `inc/template-tags.php` (Stage 1 uses anchors on the Home page). Stage 2: switch items to real pages, keep labels in `inc/strings.php`.

## 5. Stage 2 plan (only when asked)

1. Create pages (About, Solutions, Industries, Projects, Certifications, Downloads) as normal WordPress pages; the generic `page` schema already gives an Arabic title + Arabic content box. For richer layouts add a page template in `templates/` plus a schema chosen in `moy_schema_for()` by template slug.
2. Projects gallery → new post type `moy_project` (title, Arabic title, client, location, year, industry, gallery images) following the Solutions pattern.
3. Downloads → brochure/company profile PDFs via the Media Library, bilingual titles; track `brochure_download` with `window.moyasysTrack()`.
4. Update `moy_nav_items()`, `inc/strings.php` (new labels EN/AR), `inc/default-content.json`, `moy_install_defaults()`, the sitemap picks up pages automatically.
5. Add a Privacy Policy page (EN/AR) and link it in the footer and the form consent text.

## 6. Design system

Tokens in `:root` of `assets/css/main.css`: `--navy #062848` (header text, footer), `--ink #1e293b` (headings), `--text #334155`, `--blue #0d83bd` (buttons), `--blue-2 #1183bf` (kickers, rules), `--link #046bd2`, `--tint #f0f5fa` (alt sections), `--line #eaf2f6` (borders).
Fonts: Inter (EN), IBM Plex Sans Arabic (AR), self-hosted. Buttons: `.btn` + `.btn-primary|.btn-light|.btn-outline`, `.btn-sm`, `.btn-square`. Sections: `.section`, `.section-tint`, heading via `moy_section_head()`. Hero overlay gradient 135deg (#000509 → #387fc5), mirrored in RTL. Breakpoints: 980 / 900–1050 / 640 / 480px.

## 7. Form (inc/form.php)

Order: origin check → honeypot `website` → min fill time 3 s (`ts`) → rate limit 5/10 min per hashed IP (transient) → validation → Turnstile (if secret set) → **save `moy_inquiry` first** → email team (Reply-To visitor) → bilingual acknowledgement. JSON response `{ok, ref}` or `{ok:false, code, field}`; error texts are in `assets/js/main.js` (`T` object, EN + AR, keep in sync).
Adding a field: template input (labels in strings.php) → validate in main.js if required → whitelist/sanitise in `moy_handle_inquiry()` → add to `moy_inquiry_rows()` and the CSV export.

## 8. Testing

```bash
python wp-theme/tools/check_wp.py --url http://localhost:8090 --user admin --password '…'
```
It checks routing (/, /contact/, /en/, /ar/, sitemap, 404), every page EN/AR on desktop + mobile (console errors, failed requests, overflow, RTL), the form end to end (creates one inquiry named "Automated Check"; delete it afterwards), and editing a Home field in the admin. Screenshots: `wp-theme/tools/screenshots/`.
Also run `php -l` on changed PHP files and keep `WP_DEBUG_LOG` clean.

## 9. Release

Bump `Version` in `style.css` and `MOY_VERSION` in `functions.php`, then `cd wp-theme && zip -r ../dist/moyasys-theme-X.Y.Z.zip moyasys -x "*/.DS_Store"`. Upload via Appearance → Themes → Add New → Upload (replace current). Content is stored in the database and survives theme updates.

## 10. Open items from the client

The Riyadh office address and official Arabic company name (`شركة موياسيس كونترولز`) are now set; still to confirm: phone, WhatsApp, email, working hours, logo (+ white version), project photos, approval of all copy (Technologies/Markets, industries, highlight cards were written by MEX AI), native Arabic review, SMTP + Turnstile + GA4 accounts in the client's name, hosting.

## 11. Definition of done

- [ ] EN + AR updated (fields/strings/default content), RTL checked in screenshots
- [ ] Output escaped, input sanitised, nonces/capabilities on admin actions
- [ ] `check_wp.py` passes; debug log clean
- [ ] Version bumped and zip rebuilt if releasing
- [ ] Summary lists changes, assumptions, and text needing client or Arabic review
