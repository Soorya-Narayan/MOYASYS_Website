"""Automated checks for the Moyasys WordPress theme on a running site.

  python check_wp.py --url http://localhost:8090 --user admin --password '...'

Checks: every page in English + Arabic at desktop (1366px) and mobile (390px) widths
(console errors, failed requests, horizontal overflow, screenshots to ./screenshots/),
language routing, sitemap, and the inquiry form end to end (creates one test inquiry).
With --user/--password it also edits a Home page field in the admin and checks that
the change appears on the site, then restores it.
Exit code 0 = all checks passed.
"""
import argparse, asyncio, os, sys, urllib.request

HERE = os.path.dirname(os.path.abspath(__file__))
SHOTS = os.path.join(HERE, "screenshots")
PAGES = ["/en/", "/ar/", "/en/contact/", "/ar/contact/", "/en/this-page-does-not-exist/"]


def status(url):
    class NoRedirect(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *a, **k):
            return None
    op = urllib.request.build_opener(NoRedirect)
    try:
        r = op.open(url)
        return r.status, ""
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location", "")


async def run(base, user, pw, form):
    from playwright.async_api import async_playwright
    problems = []
    for path, want in (("/", 302), ("/contact/", 301), ("/en/", 200), ("/ar/", 200), ("/sitemap.xml", 200), ("/en/this-page-does-not-exist/", 404)):
        code, loc = status(base + path)
        if code != want:
            problems.append(f"routing: {path} returned {code} (expected {want}) {loc}")
    os.makedirs(SHOTS, exist_ok=True)
    async with async_playwright() as p:
        b = await p.chromium.launch()
        for name, w, h, mob in (("desktop", 1366, 860, False), ("mobile", 390, 844, True)):
            ctx = await b.new_context(viewport={"width": w, "height": h}, is_mobile=mob)
            await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
            for path in PAGES:
                pg = await ctx.new_page()
                pg.on("console", lambda m, path=path: problems.append(f"[{name}] {path} console: {m.text}") if m.type == "error" and "404" not in m.text else None)
                pg.on("pageerror", lambda e, path=path: problems.append(f"[{name}] {path} JS error: {e}"))
                pg.on("response", lambda r, path=path: problems.append(f"[{name}] {path} HTTP {r.status} {r.url}") if r.status >= 400 and r.url.rstrip("/") != (base + path).rstrip("/") else None)
                await pg.goto(base + path, wait_until="networkidle")
                await pg.evaluate("document.querySelectorAll('.reveal').forEach(e=>e.classList.add('in'))")
                await pg.wait_for_timeout(300)
                ov = await pg.evaluate("document.documentElement.scrollWidth - window.innerWidth")
                if ov > 0:
                    problems.append(f"[{name}] {path} horizontal overflow {ov}px")
                if path.startswith("/ar/") and await pg.evaluate("document.documentElement.dir") != "rtl":
                    problems.append(f"[{name}] {path} is not right-to-left")
                await pg.screenshot(path=os.path.join(SHOTS, name + path.replace("/", "_") + ".png"), full_page=True)
                await pg.close()
            await ctx.close()

        # Consent-gated map check (empty localStorage: zero google.com requests before click/consent)
        for path, want_hl in (("/en/contact/", "hl=en"), ("/ar/contact/", "hl=ar")):
            ctx = await b.new_context(viewport={"width": 1366, "height": 860})
            pg = await ctx.new_page()
            google_reqs = []
            pg.on("request", lambda r: google_reqs.append(r.url) if "google.com" in r.url else None)
            await pg.goto(base + path, wait_until="networkidle")
            if google_reqs:
                problems.append(f"map: {path} made google.com request(s) before consent: {google_reqs}")
            if await pg.locator(".map-box iframe").count() != 0:
                problems.append(f"map: {path} rendered iframe before consent/click")
            if await pg.locator(".map-placeholder[data-map]").count() != 1:
                problems.append(f"map: {path} missing .map-placeholder[data-map] button")
            if await pg.locator(".map-links a[href*='maps.apple.com']").count() != 1:
                problems.append(f"map: {path} missing Apple Maps link")
            if await pg.locator(".map-links a[href*='google.com/maps']").count() != 1:
                problems.append(f"map: {path} missing Google Maps link")
            # Click placeholder -> iframe loads with matching hl=
            await pg.click(".map-placeholder[data-map]")
            await pg.wait_for_selector(".map-box iframe", timeout=4000)
            src = await pg.get_attribute(".map-box iframe", "src") or ""
            if "google.com/maps" not in src or "output=embed" not in src or want_hl not in src:
                problems.append(f"map: {path} clicked iframe src unexpected: {src!r}")
            await ctx.close()

        # Accepting cookies on Contact page auto-loads the map immediately
        ctx = await b.new_context(viewport={"width": 1366, "height": 860})
        pg = await ctx.new_page()
        google_reqs = []
        pg.on("request", lambda r: google_reqs.append(r.url) if "google.com" in r.url else None)
        await pg.goto(base + "/en/contact/", wait_until="networkidle")
        if google_reqs:
            problems.append(f"map: /en/contact/ loaded google.com before clicking Accept: {google_reqs}")
        await pg.click('[data-consent="granted"]')
        await pg.wait_for_selector(".map-box iframe", timeout=4000)
        await ctx.close()

        # Live language switch checks: scroll anchor + full <head> sync, both directions, desktop + mobile
        for name, w, h, mob in (("desktop", 1366, 860, False), ("mobile", 390, 844, True)):
            ctx = await b.new_context(viewport={"width": w, "height": h}, is_mobile=mob)
            await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
            pg = await ctx.new_page()
            pg.on("console", lambda m, name=name: problems.append(f"[{name}] lang-switch console: {m.text}") if m.type == "error" else None)
            pg.on("pageerror", lambda e, name=name: problems.append(f"[{name}] lang-switch JS error: {e}"))
            await pg.goto(base + "/en/", wait_until="networkidle")
            en_head = await pg.evaluate("""() => ({
                locale: document.querySelector('meta[property="og:locale"]')?.content || '',
                desc: document.querySelector('meta[name="description"]')?.content || '',
                canon: document.querySelector('link[rel="canonical"]')?.href || '',
                hreflangs: Array.from(document.querySelectorAll('link[rel="alternate"][hreflang]')).map(e => e.getAttribute('hreflang')).sort(),
                ld: document.querySelector('script[type="application/ld+json"]')?.textContent || ''
            })""")
            await pg.evaluate("() => { document.documentElement.style.scrollBehavior = 'auto'; window.scrollTo(0, 900); document.documentElement.style.scrollBehavior = ''; }")
            await pg.wait_for_timeout(150)
            before_en = await pg.evaluate("""() => {
                const headerH = document.querySelector('.site-header')?.getBoundingClientRect().height || 84;
                const secs = Array.from(document.querySelectorAll('main section[id]'));
                const sec = secs.find(s => { const r = s.getBoundingClientRect(); return r.bottom > headerH + 24 && r.top < window.innerHeight - 20; });
                return sec ? { id: sec.id, top: sec.getBoundingClientRect().top, y: window.scrollY } : null;
            }""")
            if not before_en:
                problems.append(f"[{name}] lang-switch: could not find visible section[id] at scrollY=900 on /en/")
            else:
                await pg.click("a.lang-switch")
                await pg.wait_for_function("() => document.documentElement.lang === 'ar' && document.documentElement.dir === 'rtl'", timeout=6000)
                await pg.wait_for_function("() => !document.documentElement.classList.contains('lang-switching')", timeout=6000)
                await pg.wait_for_timeout(120)
                after_ar = await pg.evaluate("""(id) => {
                    const el = document.getElementById(id);
                    return {
                        top: el ? el.getBoundingClientRect().top : null,
                        y: window.scrollY,
                        overflow: document.documentElement.scrollWidth - window.innerWidth,
                        locale: document.querySelector('meta[property="og:locale"]')?.content || '',
                        desc: document.querySelector('meta[name="description"]')?.content || '',
                        ogUrl: document.querySelector('meta[property="og:url"]')?.content || '',
                        canon: document.querySelector('link[rel="canonical"]')?.href || '',
                        hreflangs: Array.from(document.querySelectorAll('link[rel="alternate"][hreflang]')).map(e => e.getAttribute('hreflang')).sort(),
                        ld: document.querySelector('script[type="application/ld+json"]')?.textContent || ''
                    };
                }""", before_en["id"])
                if after_ar["top"] is None or abs(after_ar["top"] - before_en["top"]) > 40:
                    problems.append(f"[{name}] lang-switch EN->AR drift on #{before_en['id']}: before top={before_en['top']:.1f}px (y={before_en['y']}), after top={after_ar['top']}px (y={after_ar['y']})")
                if after_ar["overflow"] > 0:
                    problems.append(f"[{name}] lang-switch EN->AR horizontal overflow {after_ar['overflow']}px")
                if after_ar["locale"] != "ar_SA":
                    problems.append(f"[{name}] lang-switch EN->AR og:locale={after_ar['locale']!r}, expected 'ar_SA'")
                if not after_ar["desc"] or after_ar["desc"] == en_head["desc"] or not any('\u0600' <= c <= '\u06ff' for c in after_ar["desc"]):
                    problems.append(f"[{name}] lang-switch EN->AR meta description not updated to Arabic: {after_ar['desc']!r}")
                if not after_ar["canon"].endswith("/ar/") or not after_ar["ogUrl"].endswith("/ar/"):
                    problems.append(f"[{name}] lang-switch EN->AR canonical/og:url not updated: {after_ar['canon']!r} / {after_ar['ogUrl']!r}")
                if after_ar["hreflangs"] != ["ar", "en", "x-default"]:
                    problems.append(f"[{name}] lang-switch EN->AR hreflangs unexpected: {after_ar['hreflangs']}")
                if '"inLanguage":"ar"' not in after_ar["ld"].replace(" ", ""):
                    problems.append(f"[{name}] lang-switch EN->AR JSON-LD inLanguage not updated to 'ar'")

                # Now switch back AR -> EN from the same scrolled position
                before_ar_top = after_ar["top"]
                await pg.click("a.lang-switch")
                await pg.wait_for_function("() => document.documentElement.lang === 'en' && document.documentElement.dir === 'ltr'", timeout=6000)
                await pg.wait_for_function("() => !document.documentElement.classList.contains('lang-switching')", timeout=6000)
                await pg.wait_for_timeout(120)
                after_en = await pg.evaluate("""(id) => {
                    const el = document.getElementById(id);
                    return {
                        top: el ? el.getBoundingClientRect().top : null,
                        y: window.scrollY,
                        overflow: document.documentElement.scrollWidth - window.innerWidth,
                        locale: document.querySelector('meta[property="og:locale"]')?.content || '',
                        desc: document.querySelector('meta[name="description"]')?.content || '',
                        ogUrl: document.querySelector('meta[property="og:url"]')?.content || '',
                        canon: document.querySelector('link[rel="canonical"]')?.href || '',
                        hreflangs: Array.from(document.querySelectorAll('link[rel="alternate"][hreflang]')).map(e => e.getAttribute('hreflang')).sort(),
                        ld: document.querySelector('script[type="application/ld+json"]')?.textContent || ''
                    };
                }""", before_en["id"])
                if after_en["top"] is None or abs(after_en["top"] - before_ar_top) > 40:
                    problems.append(f"[{name}] lang-switch AR->EN drift on #{before_en['id']}: before top={before_ar_top:.1f}px, after top={after_en['top']}px (y={after_en['y']})")
                if after_en["overflow"] > 0:
                    problems.append(f"[{name}] lang-switch AR->EN horizontal overflow {after_en['overflow']}px")
                if after_en["locale"] != "en_US":
                    problems.append(f"[{name}] lang-switch AR->EN og:locale={after_en['locale']!r}, expected 'en_US'")
                if after_en["desc"] != en_head["desc"]:
                    problems.append(f"[{name}] lang-switch AR->EN meta description did not restore to English: {after_en['desc']!r}")
                if not after_en["canon"].endswith("/en/") or not after_en["ogUrl"].endswith("/en/"):
                    problems.append(f"[{name}] lang-switch AR->EN canonical/og:url not updated: {after_en['canon']!r} / {after_en['ogUrl']!r}")
                if after_en["hreflangs"] != ["ar", "en", "x-default"]:
                    problems.append(f"[{name}] lang-switch AR->EN hreflangs unexpected: {after_en['hreflangs']}")
                if '"inLanguage":"en"' not in after_en["ld"].replace(" ", ""):
                    problems.append(f"[{name}] lang-switch AR->EN JSON-LD inLanguage not updated to 'en'")
            await ctx.close()

        # Skeleton navigation check: slow network shows .sk-stage (>150ms) and hands off cleanly
        ctx = await b.new_context(viewport={"width": 1366, "height": 860})
        await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
        pg = await ctx.new_page()
        pg.on("console", lambda m: problems.append(f"skeleton console: {m.text}") if m.type == "error" else None)
        pg.on("pageerror", lambda e: problems.append(f"skeleton JS error: {e}"))
        async def delay_contact(route):
            await asyncio.sleep(0.24)
            await route.continue_()
        await pg.route("**/contact/**", delay_contact)
        await pg.goto(base + "/en/", wait_until="networkidle")
        await pg.click(".header-tools a.btn")
        await pg.wait_for_selector(".sk-stage", timeout=2000)
        await pg.wait_for_selector("#inquiry-form", timeout=5000)
        await pg.wait_for_function("() => !document.querySelector('.sk-stage')", timeout=4000)
        if await pg.input_value("#f-type") != "quote":
            problems.append("skeleton handoff: ?type=quote preselect failed after slow skeleton navigation")
        if await pg.locator("button.btn-progress .btn-prog-fill").count() != 1:
            problems.append("submit progress: missing .btn-progress .btn-prog-fill markup")
        await ctx.close()

        # Back/Forward scroll restoration on skeleton navigation (EN + AR, desktop + mobile)
        for lang in ("en", "ar"):
            for name, w, h, mob in (("desktop", 1366, 860, False), ("mobile", 390, 844, True)):
                ctx = await b.new_context(viewport={"width": w, "height": h}, is_mobile=mob)
                await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
                pg = await ctx.new_page()
                pg.on("console", lambda m, lang=lang, name=name: problems.append(f"[{name}/{lang}] nav-scroll console: {m.text}") if m.type == "error" else None)
                pg.on("pageerror", lambda e, lang=lang, name=name: problems.append(f"[{name}/{lang}] nav-scroll JS error: {e}"))
                try:
                    await pg.goto(f"{base}/{lang}/", wait_until="networkidle")
                    await pg.evaluate("() => { document.documentElement.style.scrollBehavior='auto'; window.scrollTo(0, 1800); document.documentElement.style.scrollBehavior=''; }")
                    await pg.wait_for_timeout(120)
                    if mob:
                        await pg.click(".nav-toggle")
                        await pg.click('#main-nav a[href*="contact"]')
                        want_type = "expert"
                    else:
                        await pg.click(".header-tools a.btn")
                        want_type = "quote"
                    await pg.wait_for_selector("#inquiry-form", timeout=5000)
                    await pg.wait_for_function("() => !document.documentElement.classList.contains('lang-switching')", timeout=4000)
                    await pg.wait_for_timeout(80)
                    if await pg.input_value("#f-type") != want_type:
                        problems.append(f"[{name}/{lang}] nav forward: expected #f-type={want_type!r}, got {await pg.input_value('#f-type')!r}")
                    # Back -> Home restored near 1800px
                    await pg.go_back()
                    await pg.wait_for_selector("[data-slider]", timeout=5000)
                    await pg.wait_for_function("() => !document.documentElement.classList.contains('lang-switching')", timeout=4000)
                    await pg.wait_for_timeout(120)
                    back_y = await pg.evaluate("() => window.scrollY")
                    if abs(back_y - 1800) > 50:
                        problems.append(f"[{name}/{lang}] nav back: expected scrollY within 50px of 1800, got {back_y}")
                    # Forward again -> Contact opens at top with ?type= still preselected
                    await pg.go_forward()
                    await pg.wait_for_selector("#inquiry-form", timeout=5000)
                    await pg.wait_for_function("() => !document.documentElement.classList.contains('lang-switching')", timeout=4000)
                    await pg.wait_for_timeout(120)
                    fwd_y = await pg.evaluate("() => window.scrollY")
                    fwd_type = await pg.input_value("#f-type")
                    if fwd_y > 40:
                        problems.append(f"[{name}/{lang}] nav forward again: expected Contact at top (<=40px), got scrollY={fwd_y}")
                    if fwd_type != want_type:
                        problems.append(f"[{name}/{lang}] nav forward again: expected #f-type={want_type!r}, got {fwd_type!r}")
                except Exception as exc:
                    problems.append(f"[{name}/{lang}] nav back/forward failed: {exc}")
                await ctx.close()

        # Fast Back pressed 0ms and 80ms after Contact appears (during active skeleton handoff), EN + AR, desktop + mobile
        for back_delay_ms in (0, 80):
            for lang in ("en", "ar"):
                for name, w, h, mob in (("desktop", 1366, 860, False), ("mobile", 390, 844, True)):
                    ctx = await b.new_context(viewport={"width": w, "height": h}, is_mobile=mob)
                    await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
                    pg = await ctx.new_page()
                    pg.on("console", lambda m, lang=lang, name=name, d=back_delay_ms: problems.append(f"[{name}/{lang}/back-{d}ms] console: {m.text}") if m.type == "error" else None)
                    pg.on("pageerror", lambda e, lang=lang, name=name, d=back_delay_ms: problems.append(f"[{name}/{lang}/back-{d}ms] JS error: {e}"))
                    try:
                        # Delay contact fetch past 150ms so .sk-stage handoff (switching=true) is active when Back fires
                        async def slow_contact(route):
                            await asyncio.sleep(0.22)
                            await route.continue_()
                        await pg.route("**/contact/**", slow_contact)
                        await pg.goto(f"{base}/{lang}/", wait_until="networkidle")
                        await pg.evaluate("() => { document.documentElement.style.scrollBehavior='auto'; window.scrollTo(0, 1800); document.documentElement.style.scrollBehavior=''; }")
                        await pg.wait_for_timeout(100)
                        if mob:
                            await pg.click(".nav-toggle")
                            await pg.click('#main-nav a[href*="contact"]')
                        else:
                            await pg.click(".header-tools a.btn")
                        await pg.wait_for_selector("#inquiry-form", timeout=5000)
                        if back_delay_ms > 0:
                            await pg.wait_for_timeout(back_delay_ms)
                        await pg.go_back()
                        await pg.wait_for_selector("[data-slider]", timeout=5000)
                        await pg.wait_for_function("() => !document.querySelector('#inquiry-form') && !document.documentElement.classList.contains('lang-switching')", timeout=4000)
                        await pg.wait_for_timeout(120)
                        st = await pg.evaluate("() => ({ path: location.pathname, y: window.scrollY, slider: document.querySelectorAll('[data-slider]').length, form: document.querySelectorAll('#inquiry-form').length })")
                        if st["path"] != f"/{lang}/":
                            problems.append(f"[{name}/{lang}/back-{back_delay_ms}ms] expected path '/{lang}/', got {st['path']!r}")
                        if st["slider"] != 1 or st["form"] != 0:
                            problems.append(f"[{name}/{lang}/back-{back_delay_ms}ms] expected slider=1 & form=0, got {st}")
                        if abs(st["y"] - 1800) > 50:
                            problems.append(f"[{name}/{lang}/back-{back_delay_ms}ms] expected scrollY within 50px of 1800, got {st['y']}")
                    except Exception as exc:
                        problems.append(f"[{name}/{lang}/back-{back_delay_ms}ms] failed: {exc}")
                    await ctx.close()

        # Reload scroll restoration: scroll Home to 1500 -> reload -> scrollY within 50px of 1500
        for lang in ("en", "ar"):
            ctx = await b.new_context(viewport={"width": 1366, "height": 860})
            await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
            pg = await ctx.new_page()
            try:
                await pg.goto(f"{base}/{lang}/", wait_until="networkidle")
                await pg.evaluate("() => { document.documentElement.style.scrollBehavior='auto'; window.scrollTo(0, 1500); document.documentElement.style.scrollBehavior=''; }")
                await pg.wait_for_timeout(220)
                await pg.reload(wait_until="networkidle")
                await pg.wait_for_function("() => !document.documentElement.classList.contains('lang-switching')", timeout=4000)
                await pg.wait_for_timeout(120)
                reloaded_y = await pg.evaluate("() => window.scrollY")
                if abs(reloaded_y - 1500) > 50:
                    problems.append(f"[{lang}] reload scroll restore: expected within 50px of 1500, got {reloaded_y}")
            except Exception as exc:
                problems.append(f"[{lang}] reload scroll restore failed: {exc}")
            await ctx.close()

        if form:
            ctx = await b.new_context(viewport={"width": 1280, "height": 900})
            await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
            pg = await ctx.new_page()
            await pg.goto(base + "/en/contact/?type=quote&area=control")
            if (await pg.input_value("#f-type"), await pg.input_value("#f-area")) != ("quote", "control"):
                problems.append("form: ?type=/&area= preselect failed")
            if await pg.get_attribute("button[type=submit]", "aria-live") is not None:
                problems.append("form: submit button must not have aria-live attribute")
            await pg.click("button[type=submit]")
            if await pg.eval_on_selector_all(".invalid", "e=>e.length") < 5:
                problems.append("form: empty submit did not flag required fields")
            await pg.fill("#f-name", "Automated Check")
            await pg.fill("#f-email", "check@example.com")
            await pg.fill("#f-phone", "+966 55 123 4567")
            await pg.fill("#f-msg", "Automated end-to-end test of the inquiry form.")
            await pg.check("#f-consent")
            await pg.evaluate("""() => {
                window.__moySawPct = false;
                const btn = document.querySelector('button[type=submit]');
                const check = () => { if (btn && btn.textContent.includes('%')) window.__moySawPct = true; };
                check();
                new MutationObserver(check).observe(btn, { subtree: true, childList: true, characterData: true });
            }""")
            await pg.wait_for_timeout(3500)
            await pg.click("button[type=submit]")
            try:
                await pg.wait_for_selector("button.btn-progress.is-done", timeout=10000)
                await pg.wait_for_selector(".form-status.ok", timeout=10000)
            except Exception:
                problems.append(f"form: submit failed: {await pg.text_content('.form-status')!r}")
            if await pg.evaluate("() => Boolean(window.__moySawPct)"):
                problems.append("form: submit button showed '%' during submission")
            await ctx.close()

        if user and pw:
            ctx = await b.new_context(viewport={"width": 1366, "height": 900})
            pg = await ctx.new_page()
            await pg.goto(base + "/wp-login.php")
            await pg.fill("#user_login", user)
            await pg.fill("#user_pass", pw)
            await pg.click("#wp-submit")
            await pg.wait_for_load_state()
            await pg.goto(base + "/wp-admin/edit.php?post_type=page")
            link = await pg.get_attribute("a.row-title:text-is('Home')", "href")
            await pg.goto(link)
            box = pg.locator("input[name='moy[about.title.ar]']")
            old = await box.input_value()
            await box.fill("اختبار التعديل")
            await pg.click("#publish")
            await pg.wait_for_load_state()
            await pg.screenshot(path=os.path.join(SHOTS, "admin_home_edit.png"), full_page=False)
            await pg.goto(base + "/ar/")
            if "اختبار التعديل" not in await pg.content():
                problems.append("admin: edited Arabic field did not appear on /ar/")
            await pg.goto(link)
            await pg.locator("input[name='moy[about.title.ar]']").fill(old)
            await pg.click("#publish")
            await pg.wait_for_load_state()
            await pg.goto(base + "/wp-admin/edit.php?post_type=moy_inquiry")
            await pg.screenshot(path=os.path.join(SHOTS, "admin_inquiries.png"), full_page=False)
            if form and "Automated Check" not in await pg.content():
                problems.append("admin: test inquiry not listed under Inquiries")
            await ctx.close()
        await b.close()
    return problems


def main():
    a = argparse.ArgumentParser()
    a.add_argument("--url", default="http://localhost:8090")
    a.add_argument("--user")
    a.add_argument("--password")
    a.add_argument("--no-form", action="store_true")
    args = a.parse_args()
    problems = asyncio.run(run(args.url.rstrip("/"), args.user, args.password, not args.no_form))
    print("Screenshots in", SHOTS)
    if problems:
        print(f"{len(problems)} problem(s):")
        for p in problems:
            print("  -", p)
        sys.exit(1)
    print("All checks passed.")


if __name__ == "__main__":
    main()
