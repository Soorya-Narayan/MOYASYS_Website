# AGENTS.md — Moyasys Controls website

Instructions for AI coding agents (Antigravity, Claude, Gemini, Cursor, etc.) working on this project.
Read this file fully before making changes. Human-facing setup notes are in `README.md`.

## 1. What this project is

- **Client:** Moyasys Controls (MOYASYS), Saudi Arabia: industrial automation, control systems and water / flow / marine / environmental monitoring.
- **Agency:** MEX AI (sales@mexautomation.in, www.mexautomation.in).
- **Domain:** https://moyasys.com (canonical host has no `www`; `/lander` was the registrar's parking page and redirects to `/`).
- **Audience:** engineers, consultants, contractors and procurement teams in Saudi Arabia and the GCC. **Arabic and English are equally important.**
- **Visual reference:** the client asked for a look similar to https://enverawater.com (clean corporate style: white header, full-height photo hero with dark-to-blue gradient, pill buttons, cards with "Technologies" / "Markets served", circular industry images, navy footer). Match the *style*, never copy their text, images or logo.

### Commercial scope (do not exceed without the user's approval)

| Phase | Scope | Status |
|---|---|---|
| **Phase 1** (INR 40,000) | 2 pages, **Home + Contact**, each in English + Arabic; contact form with SMTP + CAPTCHA; SEO basics; GA4 with consent | Built (static HTML, v2 design). Awaiting client content, logo, photos, accounts |
| **Phase 2** (Essential package, INR 32,000 after credit) | Up to 8 pages total, easy CMS, brochure download, training | Not started |

Adding a new **page**, a CMS, or features such as the Envera-style parameter search is Phase 2 or a paid add-on. If a request would add one, build it only if the user confirms, and say it changes scope.

## 2. Golden rules

1. **Never hand-edit generated HTML.** `site/index.html`, `site/en/**`, `site/ar/**`, `site/404.html`, `site/sitemap.xml`, `site/robots.txt` and `site/assets/img/art/*.svg` are **generated** by `tools/build_site.py`. Edit the generator or `tools/content.py`, then rebuild.
2. **Every text change happens in both languages.** All visible text lives in `tools/content.py` under `T["en"]` and `T["ar"]` with identical keys. Adding a key to one language without the other breaks the build (KeyError), which is intended.
3. **Never write physical left/right CSS.** Use logical properties (`margin-inline-start`, `padding-inline-end`, `inset-inline-start`, `border-inline-start`, `text-align:start`). Directional icons/arrows must flip in RTL (`html[dir="rtl"] … {transform:scaleX(-1)}`).
4. **No frameworks, build tools or CDNs.** Plain HTML/CSS/vanilla JS, self-hosted fonts, PHP for the form. No jQuery, Tailwind, React, npm bundlers or Google Fonts links. Third-party scripts allowed: GA4 (after consent), Cloudflare Turnstile, Google Maps embed (on click only).
5. **Run `python tools/check_site.py` after every change** and fix everything it reports before saying a task is done.
6. **Never commit or print secrets.** `site/api/config.php` holds SMTP passwords and is git-ignored. Only edit `config.sample.php` with placeholder values.
7. **Placeholders stay visibly placeholders.** Do not invent facts about the client (years in business, project counts, certifications, client names, office address). Mark unknowns `CONFIRM` in `content.py` and tell the user.
8. **Keep the site fast and accessible:** WCAG 2.1 AA contrast, keyboard access, alt text / aria-labels, `prefers-reduced-motion` respected, no layout shift, pages < 1 MB.

## 3. Project layout

```
AGENTS.md                 ← you are here
README.md                 human setup / go-live checklist
.agents/rules/            focused rules Antigravity loads for CSS and PHP work
deploy/nginx.conf         Nginx server block (Apache uses site/.htaccess)
tools/
  content.py              ALL page text (EN + AR), contact details, keys  ← edit content here
  build_site.py           HTML generator: head/SEO, header, footer, home(), contact(), 404, sitemap
  art.py                  SVG placeholder artwork: logo mark, hero scenes, card/industry art
  check_site.py           automated test: screenshots, console errors, overflow, form E2E
  screenshots/            output of check_site.py (git-ignored)
site/                     ← the web root that gets deployed
  index.html              language redirect (browser language / remembered choice)
  en/ , ar/               generated pages (index.html, contact/index.html)
  404.html sitemap.xml robots.txt .htaccess
  assets/css/style.css    single stylesheet (hand-written, design tokens in :root)
  assets/js/main.js       single script (hand-written, no dependencies)
  assets/fonts/           Inter (Latin) + IBM Plex Sans Arabic, woff2, self-hosted
  assets/img/             favicon.svg, logo.svg, og-image.jpg, apple-touch-icon.png
  assets/img/art/         generated SVG illustrations
  assets/img/photos/      real photos go here (see §7)
  api/contact.php         form handler (PHP 8.1+, PHPMailer)
  api/config.sample.php   settings template → copy to config.php on the server
  api/lib/PHPMailer/      vendored PHPMailer 6.9.3 (do not edit)
  api/storage/            inquiry log + rate-limit data (private, git-ignored contents)
```

## 4. Everyday workflow

```bash
# 1. edit tools/content.py, tools/build_site.py, tools/art.py, site/assets/css/style.css or site/assets/js/main.js
python tools/build_site.py          # regenerate pages (needed after editing anything in tools/)
python tools/check_site.py          # test everything; screenshots in tools/screenshots/
# preview manually:
php -S localhost:8080 -t site       # then open http://localhost:8080/en/ and /ar/
```

- Requirements: Python 3.10+, PHP 8.1+ (with curl, mbstring, openssl), Playwright for checks (`pip install playwright && python -m playwright install chromium`).
- CSS/JS are not generated: edit them directly. After changing them, bump `VER` in `build_site.py` (cache-busting `?v=`) and rebuild.
- Look at the screenshots in `tools/screenshots/` (desktop + mobile, EN + AR) to confirm visual changes, especially Arabic.

## 5. Page structure (generator functions)

**Home (`home()` in build_site.py)**, in order:
1. Hero slider `[data-slider]`: 4 slides from `T[lang]["slides"]`; slide 1 title is the page `<h1>`, others `<h2>`. Auto-advances every 6.5 s, pauses on hover/focus, swipe on touch (direction-aware), dots + arrows.
2. About `#about`: kicker + H2 / two paragraphs + 4 highlight cards (`stats`).
3. Solutions `#solutions`: 6 cards (`SOLUTION_KEYS`) each with description, Technologies, Markets served, "Enquire" link → `/xx/contact/?type=expert&area=<key>`.
4. Industries `#industries`: 6 circles (`INDUSTRY_KEYS` = (industry key, artwork key)).
5. Why Moyasys: 5 ✓ items (`why`).
6. CTA band → contact + WhatsApp.

**Contact (`contact()`):** page hero + breadcrumb; details list + click-to-load map; inquiry form.

**Shared:** `head()` (meta, canonical, hreflang en/ar/x-default, Open Graph, JSON-LD Organization/WebSite/WebPage/Breadcrumb), `header()`, `footer()` (also outputs back-to-top, floating WhatsApp, cookie consent bar, script tag).

Section heading pattern: use `sec_head(kicker, title, lead, id)`, which outputs kicker, `.h2`, blue `.rule`, lead.

## 6. Design system (keep consistent)

Tokens are in `:root` of `style.css`. Use the variables, not new hex values.

| Token | Value | Use |
|---|---|---|
| `--navy` | #062848 | header links, footer background, logo |
| `--ink` | #1e293b | headings |
| `--text` | #334155 | body text |
| `--blue` | #0d83bd | primary buttons, ticks |
| `--blue-2` | #1183bf | kickers, section rules, card sub-headings |
| `--link` | #046bd2 | links |
| `--tint` | #f0f5fa | alternate section background (`.section-tint`) |
| `--line` | #eaf2f6 | card borders, dividers |

- Typography: Inter (EN) / IBM Plex Sans Arabic (AR), headings weight 600 (700 in Arabic), H1 hero up to 76px, `.h2` 28–36px.
- Buttons: `.btn` + `.btn-primary` (blue), `.btn-light` (white on dark), `.btn-outline`; pill radius by default, `.btn-square` for forms; `.btn-sm` in header.
- Sections alternate white / `.section-tint`. Padding 100px desktop, 64px mobile. Container max 1240px.
- Cards: white, 2px `--line` border, radius 10px. Highlight cards: radius 20px + soft shadow.
- Hero overlay: `linear-gradient(135deg,#000509 45%,#387fc5 100%)` at .72 opacity (mirrored to 225deg in RTL).
- Breakpoints used: 980px (mobile nav), 900–1050px (grids collapse), 640/560/480px (single column).
- Animations: `.reveal` fades in on scroll via IntersectionObserver; keep them subtle.

## 7. Images and logo

- Real photos replace illustrations automatically: put files in `site/assets/img/photos/` named
  `hero-1..4` (1920×900), `contact-hero` (1920×600), `card-<solution key>` (1280×720), `industry-<industry key>` (600×600), as `.webp` or `.jpg` (< 250 KB each), then rebuild. `photo(name)` in build_site.py adds them as `--photo` CSS variables layered over the SVG art.
- The current logo is a **placeholder gear** (`art.logo_mark`). When the client supplies a logo, add it as SVG in `site/assets/img/`, update `brand()` in build_site.py, `favicon.svg`, `logo.svg`, the JSON-LD logo, and regenerate `og-image.jpg` (1200×630).
- Never use photos of real people or competitor imagery without the client's rights to them.

## 8. Languages and RTL

- URLs: `/en/…` and `/ar/…`; same structure. The language switch links to the same page in the other language and remembers the choice (`localStorage.moyasys_lang`).
- `<html lang="ar" dir="rtl">` on Arabic pages; Arabic font sizes are slightly larger (body 17px).
- Keep these LTR inside Arabic: phone numbers (`class="ltr"`), emails, the brand name "MOYASYS Controls", product codes (PLC, SCADA). Email and phone inputs are `direction:ltr` but right-aligned in RTL.
- Gradients and directional icons are mirrored for RTL. When adding a component, check the Arabic screenshot.
- Arabic copy must be Modern Standard Arabic, professional tone, reviewed by a native speaker before launch (flag new Arabic text for review in your summary).

## 9. Contact form (site/api/contact.php)

Flow: browser validation (main.js) → POST `/api/contact.php` (FormData) → origin check → honeypot (`website`) → minimum fill time (`ts`) → rate limit (5 / 10 min per hashed IP) → server validation → Turnstile verify → **save to `storage/inquiries-YYYY-MM.jsonl` first** → email team via SMTP (Reply-To = visitor) → bilingual auto-reply with reference → JSON `{ok:true, ref}`.

- Fields: `type` (expert|quote|general|partner), `name`*, `company`, `email`*, `phone`*, `country`, `area` (solution key|other), `message`*, `consent`*.
- Adding a field: add it in `contact()` (both languages via content.py), validate in main.js if required, whitelist/sanitise and include in the email table + record in contact.php.
- Errors return `{ok:false, field, code}`; main.js maps codes to localised messages (`T` object inside main.js; keep EN and AR in sync there too).
- `transport => 'log'` in config.php writes emails to `storage/mail-log.txt` instead of sending (used by check_site.py).
- Security: keep strict input whitelists, `htmlspecialchars` on all output in emails, no user input in mail headers except via PHPMailer setters, keep the IP hashed, never expose `storage/`, `lib/`, `config.php` (blocked by .htaccess and nginx.conf; keep both in sync).

## 10. SEO, analytics, privacy

- Each page: unique `<title>` (≤ 60 chars) and meta description (140–160 chars) in **both** languages, from content.py.
- Keep canonical + hreflang + sitemap entries in sync when pages are added (sitemap is generated in `build()`).
- GA4 ID and Turnstile site key live in `SITE` in content.py (`G-XXXXXXXXXX` / `XXXX-SITE-KEY` placeholders = disabled). GA4 loads only after the visitor accepts analytics (Consent Mode v2). Events tracked: `generate_lead`, `whatsapp_click`, `phone_click`, `email_click`, `language_switch`, `map_open`. Add new conversion events through `window.moyasysTrack(name, params)`.
- Saudi PDPL: keep the consent checkbox, privacy explanation, cookie choice (footer "Cookie settings" reopens it), 24-month retention statement. Do not add trackers without consent gating.
- If you add a third-party domain, update the Content-Security-Policy in **both** `site/.htaccess` and `deploy/nginx.conf`.

## 11. Open items (client must supply / confirm)

- Real phone, WhatsApp, email, office address, map location, working hours (currently from the mockup: +91 813 585 9939, solutions@moyasys.com; hours set to Sun–Thu).
- Logo, official Arabic company name, project photos.
- Approval of all copy, especially Technologies / Markets lists, industries, highlight cards (written by MEX AI as a starting point).
- SMTP account, Turnstile keys, GA4 property (create under the client's own accounts), hosting.

## 12. Likely Phase 2 work (only when the user asks)

- Convert to a **WordPress** custom theme (no page builder) so the client can edit content: map `content.py` keys to ACF fields / options, bilingual via Polylang, keep this design system and the same URLs (`/en/…`, `/ar/…`) to preserve SEO.
- Extra pages (up to 8 total in Essential): About, Solutions detail, Industries, Projects, Downloads (brochure), plus Privacy Policy.
- Possible add-ons: parameter search tool like enverawater.com, product catalog, CRM integration.

## 13. Definition of done (every task)

- [ ] Changes made in the generator/content, not in generated HTML; `python tools/build_site.py` run.
- [ ] English **and** Arabic updated; RTL checked in screenshots.
- [ ] `python tools/check_site.py` passes (no console errors, 404s, overflow; form test passes).
- [ ] No secrets, no new external dependencies without approval, CSP updated if a domain was added.
- [ ] Summary to the user lists what changed, anything assumed, and any text needing client or Arabic review.
