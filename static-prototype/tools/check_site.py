"""Automated checks for the Moyasys Controls site.

Starts a local PHP server, then uses Playwright (Chromium) to:
  * load every page in English and Arabic at desktop (1366px) and mobile (390px) widths
  * fail on console errors, failed requests (4xx/5xx) or horizontal overflow
  * save full-page screenshots to  tools/screenshots/
  * test the contact form end to end (validation, preselect from URL, successful submit)

Usage (from the project folder):
    pip install playwright && python -m playwright install chromium   # first time only
    python tools/check_site.py            # all checks + screenshots
    python tools/check_site.py --no-form  # skip the form submission test

The form test uses a temporary api/config.php in 'log' mode (no email is sent) and
removes it, and the test inquiries, afterwards. Exit code 0 = all checks passed.
"""
import asyncio
import os
import shutil
import socket
import subprocess
import sys
import time

HERE = os.path.dirname(os.path.abspath(__file__))
SITE = os.path.normpath(os.path.join(HERE, "..", "site"))
SHOTS = os.path.join(HERE, "screenshots")
PORT = 8080
BASE = f"http://localhost:{PORT}"
PAGES = ["/en/", "/ar/", "/en/contact/", "/ar/contact/", "/404.html"]
VIEWPORTS = [("desktop", 1366, 860, False), ("mobile", 390, 844, True)]


def port_free(port):
    with socket.socket() as s:
        return s.connect_ex(("127.0.0.1", port)) != 0


def make_test_config():
    """Temporary config: log mode, localhost allowed. Returns True if we created it."""
    cfg = os.path.join(SITE, "api", "config.php")
    if os.path.exists(cfg):
        return False
    src = open(os.path.join(SITE, "api", "config.sample.php"), encoding="utf-8").read()
    src = (src.replace("'transport' => 'smtp'", "'transport' => 'log'")
              .replace("'allowed_origins' => [", f"'allowed_origins' => ['{BASE}', ")
              .replace("'min_seconds'     => 3", "'min_seconds'     => 2"))
    open(cfg, "w", encoding="utf-8").write(src)
    return True


def clean_test_data(created_cfg):
    store = os.path.join(SITE, "api", "storage")
    for f in os.listdir(store):
        if f.startswith("inquiries-") or f in ("mail-log.txt", "rate.json"):
            os.remove(os.path.join(store, f))
    if created_cfg:
        os.remove(os.path.join(SITE, "api", "config.php"))


async def run(test_form):
    from playwright.async_api import async_playwright
    problems = []
    os.makedirs(SHOTS, exist_ok=True)
    async with async_playwright() as p:
        browser = await p.chromium.launch()
        for name, w, h, mobile in VIEWPORTS:
            ctx = await browser.new_context(viewport={"width": w, "height": h}, is_mobile=mobile)
            await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
            for path in PAGES:
                page = await ctx.new_page()
                page.on("console", lambda m, path=path: problems.append(f"[{name}] {path} console {m.type}: {m.text}")
                        if m.type == "error" else None)
                page.on("pageerror", lambda e, path=path: problems.append(f"[{name}] {path} JS error: {e}"))
                page.on("response", lambda r, path=path: problems.append(f"[{name}] {path} HTTP {r.status} {r.url}")
                        if r.status >= 400 and not r.url.endswith("/404.html") else None)
                await page.goto(BASE + path, wait_until="networkidle")
                await page.evaluate("document.querySelectorAll('.reveal').forEach(e=>e.classList.add('in'))")
                await page.wait_for_timeout(400)
                overflow = await page.evaluate("document.documentElement.scrollWidth - window.innerWidth")
                if overflow > 0:
                    problems.append(f"[{name}] {path} horizontal overflow of {overflow}px")
                fn = f"{name}{path.replace('/', '_').replace('.html', '')}.png"
                await page.screenshot(path=os.path.join(SHOTS, fn), full_page=True)
                await page.close()
            await ctx.close()

        if test_form:
            ctx = await browser.new_context(viewport={"width": 1280, "height": 900})
            await ctx.add_init_script("try{localStorage.setItem('moyasys_consent','denied')}catch(e){}")
            pg = await ctx.new_page()
            await pg.goto(BASE + "/en/contact/?type=quote&area=control")
            if (await pg.input_value("#f-type"), await pg.input_value("#f-area")) != ("quote", "control"):
                problems.append("form: ?type= / ?area= preselect did not work")
            await pg.click("button[type=submit]")
            n_invalid = await pg.eval_on_selector_all(".invalid", "e=>e.length")
            if n_invalid < 5:
                problems.append(f"form: empty submit flagged {n_invalid} fields, expected 5")
            await pg.fill("#f-name", "Test User")
            await pg.fill("#f-email", "test@example.com")
            await pg.fill("#f-phone", "+966 55 123 4567")
            await pg.fill("#f-msg", "Automated check")
            await pg.check("#f-consent")
            await pg.wait_for_timeout(2300)  # minimum fill time spam check
            await pg.click("button[type=submit]")
            try:
                await pg.wait_for_selector(".form-status.ok", timeout=8000)
            except Exception:
                status = await pg.text_content(".form-status")
                problems.append(f"form: submit did not succeed ({status!r})")
            await ctx.close()
        await browser.close()
    return problems


def main():
    test_form = "--no-form" not in sys.argv
    if not shutil.which("php"):
        print("PHP is not installed; install PHP 8.1+ to run the local server.")
        sys.exit(2)
    if not port_free(PORT):
        print(f"Port {PORT} is busy. Stop whatever is using it and retry.")
        sys.exit(2)
    created = make_test_config() if test_form else False
    server = subprocess.Popen(["php", "-S", f"localhost:{PORT}", "-t", SITE],
                              stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        time.sleep(0.8)
        problems = asyncio.run(run(test_form))
    finally:
        server.terminate()
        clean_test_data(created)
    print(f"Screenshots saved in {SHOTS}")
    if problems:
        print(f"\n{len(problems)} problem(s):")
        for p in problems:
            print("  -", p)
        sys.exit(1)
    print("All checks passed.")


if __name__ == "__main__":
    main()
