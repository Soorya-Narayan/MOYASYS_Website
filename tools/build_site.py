"""Generates the Moyasys Controls Phase 1 website (Home + Contact, English + Arabic).
Run:  python3 tools/build_site.py      (from the project folder)"""
import json
import os
import html
from content import SITE, T, SOLUTION_KEYS, INDUSTRY_KEYS
import art

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "site")
IMG = os.path.join(ROOT, "assets", "img")
VER = "2.0.0"
E = html.escape


def w(path, text):
    full = os.path.join(ROOT, path)
    os.makedirs(os.path.dirname(full), exist_ok=True)
    with open(full, "w", encoding="utf-8") as f:
        f.write(text)


def photo(name):
    """CSS custom property for an optional real photo (only if the file exists)."""
    for ext in ("webp", "jpg", "jpeg", "png"):
        if os.path.exists(os.path.join(IMG, "photos", f"{name}.{ext}")):
            return f"--photo:url(/assets/img/photos/{name}.{ext});"
    return ""


# ------------------------------------------------------------ icons
I = {
    "phone": '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
    "mail": '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
    "pin": '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
    "clock": '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    "building": '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
    "arrow": '<path d="M5 12h14M13 6l6 6-6 6"/>',
    "chev": '<path d="m9 18 6-6-6-6"/>',
    "chevl": '<path d="m15 18-6-6 6-6"/>',
    "menu": '<path d="M3 6h18M3 12h18M3 18h18"/>',
    "shield": '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
    "target": '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
    "spark": '<path d="M12 2v4M12 18v4M4.9 4.9l2.8 2.8M16.3 16.3l2.8 2.8M2 12h4M18 12h4M4.9 19.1l2.8-2.8M16.3 7.7l2.8-2.8"/>',
}
WA = ('<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16 3C9 3 3.3 8.6 3.3 15.6c0 2.2.6 4.4 1.7 6.3L3.2 28.8l7.1-1.8c1.8 1 3.8 1.5 5.8 1.5 7 0 12.7-5.7 12.7-12.6C28.8 8.6 23 3 16 3zm0 23.1c-1.9 0-3.8-.5-5.4-1.5l-.4-.2-4.2 1.1 1.1-4.1-.3-.4c-1.1-1.7-1.6-3.6-1.6-5.5C5.2 9.7 10 4.9 16 4.9s10.8 4.8 10.8 10.7S21.9 26.1 16 26.1zm5.9-8c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.4.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.8 5 .8.4 1.4.6 1.9.7.8.3 1.5.2 2.1.1.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4z"/></svg>')


def ic(name, cls=""):
    return (f'<svg class="{cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
            f'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{I[name]}</svg>')


# ------------------------------------------------------------ shared parts
def url(lang, page):
    return f"/{lang}/" + ("contact/" if page == "contact" else "")


def wa_link(t):
    from urllib.parse import quote
    return f"https://wa.me/{SITE['whatsapp']}?text={quote(t['wa_text'])}"


def head(lang, page, title, desc):
    t = T[lang]
    canon = SITE["domain"] + url(lang, page)
    alt_en = SITE["domain"] + url("en", page)
    alt_ar = SITE["domain"] + url("ar", page)
    og_locale = "en_US" if lang == "en" else "ar_SA"
    ld = {
        "@context": "https://schema.org",
        "@graph": [
            {"@type": "Organization", "@id": SITE["domain"] + "/#org", "name": SITE["brand"], "url": SITE["domain"] + "/",
             "logo": SITE["domain"] + "/assets/img/logo.svg", "email": SITE["email"],
             "contactPoint": {"@type": "ContactPoint", "telephone": SITE["phone_tel"], "contactType": "sales",
                              "areaServed": "SA", "availableLanguage": ["English", "Arabic"]}},
            {"@type": "WebSite", "@id": SITE["domain"] + "/#site", "url": SITE["domain"] + "/", "name": SITE["brand"],
             "inLanguage": ["en", "ar"], "publisher": {"@id": SITE["domain"] + "/#org"}},
            {"@type": "ContactPage" if page == "contact" else "WebPage", "url": canon, "name": title,
             "description": desc, "inLanguage": lang, "isPartOf": {"@id": SITE["domain"] + "/#site"}},
        ]}
    if page == "contact":
        ld["@graph"].append({"@type": "BreadcrumbList", "itemListElement": [
            {"@type": "ListItem", "position": 1, "name": t["crumb_home"], "item": SITE["domain"] + url(lang, "home")},
            {"@type": "ListItem", "position": 2, "name": t["contact_h1"], "item": canon}]})
    site_js = json.dumps({"ga4": SITE["ga4"], "turnstile": SITE["turnstile"]})
    font_pre = ("inter-400", "inter-700") if lang == "en" else ("plex-arabic-400", "plex-arabic-700")
    return f"""<!doctype html>
<html lang="{lang}" dir="{t['dir']}" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{E(title)}</title>
<meta name="description" content="{E(desc)}">
<link rel="canonical" href="{canon}">
<link rel="alternate" hreflang="en" href="{alt_en}">
<link rel="alternate" hreflang="ar" href="{alt_ar}">
<link rel="alternate" hreflang="x-default" href="{alt_en}">
<meta name="theme-color" content="#0d2540">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{SITE['brand']}">
<meta property="og:title" content="{E(title)}">
<meta property="og:description" content="{E(desc)}">
<meta property="og:url" content="{canon}">
<meta property="og:image" content="{SITE['domain']}/assets/img/og-image.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="{og_locale}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
<link rel="preload" href="/assets/fonts/{font_pre[0]}.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/{font_pre[1]}.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/style.css?v={VER}">
<script>window.SITE={site_js};</script>
<script type="application/ld+json">{json.dumps(ld, ensure_ascii=False)}</script>
</head>
<body>
<a class="skip-link" href="#main">{t['skip']}</a>
"""


def brand(lang, footer=False):
    t = T[lang]
    mark = art.logo_mark(44, "#ffffff" if footer else "#062848", "#7fc3ea" if footer else "#1183bf")
    return (f'<a class="brand" href="{url(lang, "home")}" aria-label="{SITE["brand"]} – {t["nav"][0][1]}">{mark}'
            f'<span class="brand-text" dir="ltr">MOYASYS<small>Controls</small></span></a>')


def nav_href(lang, page, href):
    if href.startswith("#"):
        return href if page == "home" else url(lang, "home") + href
    return f"/{lang}/{href}"


def header(lang, page):
    t = T[lang]
    items = []
    for key, label, href in t["nav"]:
        cur = ' aria-current="page"' if key == page else ""
        items.append(f'<li><a href="{nav_href(lang, page, href)}"{cur}>{label}</a></li>')
    other = t["other"]
    return f"""<header class="site-header">
  <div class="container header-inner">
    {brand(lang)}
    <nav class="main-nav" id="main-nav" aria-label="{t['menu']}">
      <ul>{''.join(items)}</ul>
    </nav>
    <div class="header-tools">
      <a class="lang-switch" href="{url(other, page or 'home')}" hreflang="{other}" lang="{other}" aria-label="{t['other_label_aria']}">{t['other_label']}</a>
      <a class="btn btn-primary btn-sm" href="{url(lang, 'contact')}?type=quote">{t['quote_btn']}</a>
    </div>
    <button class="nav-toggle" type="button" aria-controls="main-nav" aria-expanded="false" aria-label="{t['menu']}">{ic('menu')}</button>
  </div>
</header>
"""


def footer(lang, page="home"):
    t = T[lang]
    links = "".join(f'<li><a href="{nav_href(lang, "footer", href)}">{label}</a></li>' for key, label, href in t["nav"][1:])
    return f"""<footer class="site-footer">
  <div class="container footer-top">
    <div>
      {brand(lang, footer=True)}
      <p>{t['footer_about']}</p>
    </div>
    <div>
      <h3>{t['explore']}</h3>
      <ul>{links}</ul>
    </div>
    <div>
      <h3>{t['connect']}</h3>
      <ul>
        <li><a href="{url(lang, 'contact')}">{t['nav'][-1][1]}</a></li>
        <li><a href="mailto:{SITE['email']}">{SITE['email']}</a></li>
        <li><a href="{wa_link(t)}" target="_blank" rel="noopener">WhatsApp ↗</a></li>
      </ul>
    </div>
    <div>
      <h3>{t['lbl_phone']}</h3>
      <ul>
        <li><a href="tel:{SITE['phone_tel']}" class="ltr">{SITE['phone_display']}</a></li>
        <li><span>{t['hours']}</span></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© {SITE['year']} {SITE['brand']}. {t['rights']} · <button type="button" data-open-consent>{t['cookie_settings']}</button></span>
    <span>{t['credit']} <a href="https://www.mexautomation.in" rel="noopener" target="_blank">MEX AI</a></span>
  </div>
</footer>
<button class="to-top" type="button" aria-label="{t['to_top']}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg></button>
<a class="wa-float" href="{wa_link(t)}" target="_blank" rel="noopener" aria-label="{t['wa_float']}">{WA}<span>{t['wa_float']}</span></a>
<div class="consent-bar" role="dialog" aria-live="polite" aria-label="{t['cookie_settings']}">
  <p>{t['consent_text']}</p>
  <div class="consent-actions">
    <button class="btn btn-primary" type="button" data-consent="granted">{t['accept']}</button>
    <button class="btn btn-outline" type="button" data-consent="denied">{t['reject']}</button>
  </div>
</div>
<script src="/assets/js/main.js?v={VER}" defer></script>
</body>
</html>
"""


def sec_head(kicker, title, lead, hid):
    return (f'<div class="section-head reveal"><span class="kicker">{kicker}</span>'
            f'<h2 class="h2" id="{hid}">{title}</h2><hr class="rule">'
            + (f'<p class="lead">{lead}</p>' if lead else "") + '</div>')


# ------------------------------------------------------------ pages
def home(lang):
    t = T[lang]
    out = [head(lang, "home", t["home_title"], t["home_desc"]), header(lang, "home"), '<main id="main">']
    # hero slider
    slides, dots = [], []
    for i, s in enumerate(t["slides"], 1):
        tag = "h1" if i == 1 else "h2"
        p1, p2 = s["primary"], s["secondary"]
        h1 = f"/{lang}/{p1[1]}" if not p1[1].startswith("#") else p1[1]
        slides.append(f"""<div class="slide{' active' if i == 1 else ''}" role="group" aria-roledescription="slide" aria-label="{i} / {len(t['slides'])}">
  <div class="slide-bg" style="--art:url(/assets/img/art/hero-{i}.svg);{photo(f'hero-{i}')}"></div>
  <div class="container"><div class="slide-content">
    <span class="eyebrow">{s['eyebrow']}</span>
    <{tag}>{s['title']}</{tag}>
    <p>{s['text']}</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="{h1}">{p1[0]}</a>
      <a class="btn btn-light" href="{p2[1]}">{p2[0]}</a>
    </div>
  </div></div>
</div>""")
        dots.append(f'<button type="button" aria-label="{t["goto"]} {i}"{" aria-current=\"true\"" if i == 1 else ""}></button>')
    out.append(f"""<section class="hero" data-slider aria-roledescription="carousel" aria-label="{t['slider_label']}">
<div class="slides">
{''.join(slides)}
</div>
<div class="slider-controls"><div class="container">
  <div class="slider-dots">{''.join(dots)}</div>
  <div class="slider-arrows">
    <button class="slider-arrow prev" type="button" aria-label="{t['prev']}">{ic('chevl')}</button>
    <button class="slider-arrow next" type="button" aria-label="{t['next']}">{ic('chev')}</button>
  </div>
</div></div>
</section>""")
    # about + stats
    paras = "".join(f"<p>{p}</p>" for p in t["about_p"])
    stats = "".join(f'<div class="stat reveal"><b>{a}</b><span>{b}</span></div>' for a, b in t["stats"])
    out.append(f"""<section class="section" id="about" aria-labelledby="about-h">
  <div class="container">
    <div class="about-grid">
      <div class="reveal"><span class="kicker">{t['about_kicker']}</span><h2 class="h2" id="about-h">{t['about_h2']}</h2></div>
      <div class="about-text reveal">{paras}</div>
    </div>
    <div class="stats">{stats}</div>
  </div>
</section>""")
    # solutions
    cards = []
    for k in SOLUTION_KEYS:
        name, desc = t["solutions"][k]
        tech, markets = t["sol_detail"][k]
        cards.append(f"""<article class="card reveal">
  <div class="card-media" style="--art:url(/assets/img/art/card-{k}.svg);{photo(f'card-{k}')}" role="img" aria-label="{name}"></div>
  <div class="card-body">
    <h3>{name}</h3>
    <p>{desc}</p>
    <hr>
    <h4>{t['tech_h']}</h4>
    <p class="tags">{tech}</p>
    <hr>
    <h4>{t['markets_h']}</h4>
    <p class="tags">{markets}</p>
    <a class="text-link" href="{url(lang, 'contact')}?type=expert&amp;area={k}">{t['sol_link']} {ic('arrow')}<span class="visually-hidden">: {name}</span></a>
  </div>
</article>""")
    out.append(f"""<section class="section section-tint" id="solutions" aria-labelledby="sol-h">
  <div class="container">
    {sec_head(t['sol_kicker'], t['sol_title2'], t['sol_lead'], 'sol-h')}
    <div class="cards">{''.join(cards)}</div>
  </div>
</section>""")
    # industries
    inds = []
    for key, artkey in INDUSTRY_KEYS:
        name, desc = t["industries"][key]
        inds.append(f"""<div class="industry reveal">
  <div class="circle" style="--art:url(/assets/img/art/card-{artkey}.svg);{photo(f'industry-{key}')}" role="img" aria-label="{name}"></div>
  <h3>{name}</h3><div class="bar"></div><p>{desc}</p>
</div>""")
    out.append(f"""<section class="section" id="industries" aria-labelledby="ind-h">
  <div class="container">
    {sec_head(t['ind_kicker'], t['ind_title'], t['ind_lead'], 'ind-h')}
    <div class="industries">{''.join(inds)}</div>
  </div>
</section>""")
    # why us
    tick = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>'
    checks = "".join(f'<li><span class="tick">{tick}</span><div><strong>{a}</strong><span>{b}</span></div></li>' for a, b in t["why"])
    out.append(f"""<section class="section section-tint" aria-labelledby="why-h">
  <div class="container why-grid">
    <div class="reveal">
      <span class="kicker">{t['why_kicker']}</span>
      <h2 class="h2" id="why-h">{t['why_h']}</h2>
      <p>{t['why_p']}</p>
      <a class="btn btn-primary" href="{url(lang, 'contact')}?type=expert">{t['cta_primary']}</a>
    </div>
    <ul class="checks reveal">{checks}</ul>
  </div>
</section>""")
    # CTA
    out.append(f"""<section class="section" aria-labelledby="cta-h">
  <div class="container">
    <div class="cta-band reveal" style="--art:url(/assets/img/art/hero-2.svg)">
      <div><h2 id="cta-h">{t['cta_h2']}</h2><p>{t['cta_p']}</p></div>
      <div class="hero-actions">
        <a class="btn btn-primary" href="{url(lang, 'contact')}?type=expert">{t['cta_primary']}</a>
        <a class="btn btn-light" href="{wa_link(t)}" target="_blank" rel="noopener">{t['cta_wa']}</a>
      </div>
    </div>
  </div>
</section>""")
    out.append("</main>")
    out.append(footer(lang))
    return "\n".join(out)


def contact(lang):
    t = T[lang]
    out = [head(lang, "contact", t["contact_title"], t["contact_desc"]), header(lang, "contact"), '<main id="main">']
    out.append(f"""<section class="page-hero" style="--art:url(/assets/img/art/hero-1.svg);{photo('contact-hero')}">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{url(lang, 'home')}">{t['crumb_home']}</a> / <span aria-current="page">{t['contact_h1']}</span></nav>
    <h1>{t['contact_h1']}</h1>
    <p>{t['contact_sub']}</p>
  </div>
</section>""")
    addr = "<br>".join(t["address"])
    types = "".join(f'<option value="{v}">{l}</option>' for v, l in t["types"])
    areas = "".join(f'<option value="{k}">{t["solutions"][k][0]}</option>' for k in SOLUTION_KEYS)
    areas += f'<option value="other">{t["areas_other"]}</option>'
    countries = "".join(f'<option>{c}</option>' for c in t["countries"])
    req = f'<span class="req" aria-hidden="true">*</span><span class="visually-hidden"> ({t["required"]})</span>'
    out.append(f"""<section class="section section-tint">
  <div class="container contact-grid">
    <div class="contact-info">
      <span class="kicker">{t['contact_kicker']}</span>
      <h2 class="h2">{t['cta_h2']}</h2>
      <p>{t['contact_intro']}</p>
      <dl class="details">
        <dt>{ic('pin')}{t['lbl_location']}</dt><dd>{addr}<br>{t['location']}</dd>
        <dt>{ic('building')}{t['lbl_region']}</dt><dd>{t['region']}</dd>
        <dt>{ic('phone')}{t['lbl_phone']}</dt><dd><a href="tel:{SITE['phone_tel']}" class="ltr">{SITE['phone_display']}</a> · <a href="{wa_link(t)}" target="_blank" rel="noopener">{t['lbl_chat']} ↗</a></dd>
        <dt>{ic('mail')}{t['lbl_email']}</dt><dd><a href="mailto:{SITE['email']}">{SITE['email']}</a></dd>
        <dt>{ic('clock')}{t['lbl_hours']}</dt><dd>{t['hours']}</dd>
      </dl>
      <div class="map-box">
        <button type="button" class="map-placeholder" data-map="{E(SITE['map_query'])}" data-title="{E(t['lbl_location'])}">
          <span>{ic('pin', 'pin')}<b>{t['map_btn']}</b><small>{t['map_note']}</small></span>
        </button>
      </div>
    </div>
    <div class="form-card">
      <h2 class="h2">{t['form_h']}</h2>
      <p>{t['form_p']}</p>
      <form id="inquiry-form" action="/api/contact.php" method="post" novalidate>
        <input type="hidden" name="lang" value="{lang}">
        <input type="hidden" name="ts" value="">
        <div class="hp" aria-hidden="true"><label for="f-website">Website</label><input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
        <div class="form-grid">
          <div class="field full">
            <label for="f-type">{t['f_type']}</label>
            <select id="f-type" name="type">{types}</select>
          </div>
          <div class="field">
            <label for="f-name">{t['f_name']} {req}</label>
            <input id="f-name" name="name" type="text" required maxlength="120" autocomplete="name" placeholder="{t['ph_name']}">
            <div class="err" role="alert"></div>
          </div>
          <div class="field">
            <label for="f-company">{t['f_company']}</label>
            <input id="f-company" name="company" type="text" maxlength="160" autocomplete="organization" placeholder="{t['ph_company']}">
          </div>
          <div class="field">
            <label for="f-email">{t['f_email']} {req}</label>
            <input id="f-email" name="email" type="email" required maxlength="160" autocomplete="email" placeholder="{t['ph_email']}">
            <div class="err" role="alert"></div>
          </div>
          <div class="field">
            <label for="f-phone">{t['f_phone']} {req}</label>
            <input id="f-phone" name="phone" type="tel" required maxlength="25" autocomplete="tel" placeholder="{t['ph_phone']}">
            <div class="err" role="alert"></div>
          </div>
          <div class="field">
            <label for="f-country">{t['f_country']}</label>
            <select id="f-country" name="country">{countries}</select>
          </div>
          <div class="field">
            <label for="f-area">{t['f_area']}</label>
            <select id="f-area" name="area"><option value="">{t['area_ph']}</option>{areas}</select>
          </div>
          <div class="field full">
            <label for="f-msg">{t['f_msg']} {req}</label>
            <textarea id="f-msg" name="message" required maxlength="4000" placeholder="{t['ph_msg']}"></textarea>
            <div class="err" role="alert"></div>
          </div>
        </div>
        <div class="consent">
          <input id="f-consent" name="consent" type="checkbox" value="1" required>
          <div><label for="f-consent">{t['consent']}</label>
            <details><summary>{t['privacy_link']}</summary><p style="margin:6px 0 0">{t['privacy_text']}</p></details>
            <div class="err" role="alert"></div></div>
        </div>
        <div class="cf-turnstile" data-theme="light"></div>
        <div class="form-actions">
          <button class="btn btn-primary btn-square" type="submit">{t['submit']}</button>
          <p class="form-note">{t['form_note']}</p>
        </div>
        <div class="form-status" role="status" tabindex="-1"></div>
      </form>
    </div>
  </div>
</section>""")
    out.append("</main>")
    out.append(footer(lang))
    return "\n".join(out)


def not_found():
    t = T["en"]
    ta = T["ar"]
    body = (f'<main id="main"><section class="notfound"><div class="container"><b>404</b>'
            f'<h1>{t["nf_h"]}</h1><p>{t["nf_p"]}</p>'
            f'<p lang="ar" dir="rtl" style="font-family:\'Plex Arabic\',sans-serif">{ta["nf_p"]}</p>'
            f'<a class="btn btn-primary" href="/en/">{t["nf_btn"]}</a> '
            f'<a class="btn btn-outline" href="/ar/" lang="ar" style="font-family:\'Plex Arabic\',sans-serif">{ta["nf_btn"]}</a>'
            f'</div></section></main>')
    page = head("en", "home", t["nf_title"], t["nf_p"]).replace("<head>", '<head>\n<meta name="robots" content="noindex">')
    page = page.replace(f'<link rel="canonical" href="{SITE["domain"]}/en/">\n', "")
    return page + header("en", "") + body + footer("en")


def root_index():
    return f"""<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{SITE['brand']}</title>
<link rel="canonical" href="{SITE['domain']}/en/">
<link rel="alternate" hreflang="en" href="{SITE['domain']}/en/">
<link rel="alternate" hreflang="ar" href="{SITE['domain']}/ar/">
<link rel="alternate" hreflang="x-default" href="{SITE['domain']}/en/">
<script>
(function(){{var l="en";try{{var s=localStorage.getItem("moyasys_lang");if(s){{l=s}}else if((navigator.language||"").toLowerCase().indexOf("ar")===0){{l="ar"}}}}catch(e){{}}location.replace("/"+l+"/")}})();
</script>
<noscript><meta http-equiv="refresh" content="0; url=/en/"></noscript>
<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
</head>
<body style="font-family:system-ui;text-align:center;padding:60px">
<p><a href="/en/">English</a> · <a href="/ar/" lang="ar">العربية</a></p>
</body>
</html>
"""


def build():
    os.makedirs(os.path.join(IMG, "art"), exist_ok=True)
    os.makedirs(os.path.join(IMG, "photos"), exist_ok=True)
    for i in range(1, 5):
        w(f"assets/img/art/hero-{i}.svg", art.hero_art(i))
    for k in SOLUTION_KEYS:
        w(f"assets/img/art/card-{k}.svg", art.card_art(k))
    mark = art.logo_mark(40)
    w("assets/img/favicon.svg", mark.replace('width="40" height="40" aria-hidden="true" focusable="false"', 'xmlns="http://www.w3.org/2000/svg"'))
    w("assets/img/logo.svg", art.logo_mark(40).replace('width="40" height="40" aria-hidden="true" focusable="false"', 'xmlns="http://www.w3.org/2000/svg" width="200" height="200"'))
    for lang in ("en", "ar"):
        w(f"{lang}/index.html", home(lang))
        w(f"{lang}/contact/index.html", contact(lang))
    w("index.html", root_index())
    w("404.html", not_found())
    d = SITE["domain"]
    urls = []
    for page in ("home", "contact"):
        for lang in ("en", "ar"):
            urls.append(f"""  <url>
    <loc>{d}{url(lang, page)}</loc>
    <xhtml:link rel="alternate" hreflang="en" href="{d}{url('en', page)}"/>
    <xhtml:link rel="alternate" hreflang="ar" href="{d}{url('ar', page)}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{d}{url('en', page)}"/>
    <changefreq>monthly</changefreq>
    <priority>{'1.0' if page == 'home' else '0.8'}</priority>
  </url>""")
    w("sitemap.xml", '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" '
      'xmlns:xhtml="http://www.w3.org/1999/xhtml">\n' + "\n".join(urls) + "\n</urlset>\n")
    w("robots.txt", f"User-agent: *\nAllow: /\nDisallow: /api/\n\nSitemap: {d}/sitemap.xml\n")
    print("built")


if __name__ == "__main__":
    build()
