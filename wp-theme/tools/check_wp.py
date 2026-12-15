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

        if form:
            ctx = await b.new_context(viewport={"width": 1280, "height": 900})
            await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
            pg = await ctx.new_page()
            await pg.goto(base + "/en/contact/?type=quote&area=control")
            if (await pg.input_value("#f-type"), await pg.input_value("#f-area")) != ("quote", "control"):
                problems.append("form: ?type=/&area= preselect failed")
            await pg.click("button[type=submit]")
            if await pg.eval_on_selector_all(".invalid", "e=>e.length") < 5:
                problems.append("form: empty submit did not flag required fields")
            await pg.fill("#f-name", "Automated Check")
            await pg.fill("#f-email", "check@example.com")
            await pg.fill("#f-phone", "+966 55 123 4567")
            await pg.fill("#f-msg", "Automated end-to-end test of the inquiry form.")
            await pg.check("#f-consent")
            await pg.wait_for_timeout(3500)
            await pg.click("button[type=submit]")
            try:
                await pg.wait_for_selector(".form-status.ok", timeout=10000)
            except Exception:
                problems.append(f"form: submit failed: {await pg.text_content('.form-status')!r}")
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
