/* Moyasys Controls — Phase 1 scripts (no dependencies). Built by MEX AI. */
(function () {
  "use strict";
  var doc = document.documentElement;
  doc.classList.remove("no-js");
  var SITE = window.SITE || {};
  function isAr() { return doc.lang === "ar"; }
  function prefersReduced() { return !!(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches); }

  if ("scrollRestoration" in history) {
    try { history.scrollRestoration = "manual"; } catch (e) {}
  }

  var scrollSaveTimer = null;
  function scrollStorageKey() {
    return "moy_scroll:" + location.pathname + location.search;
  }
  function saveScrollToHistory() {
    var y = Math.round(window.scrollY);
    try { sessionStorage.setItem(scrollStorageKey(), String(y)); } catch (e) {}
    if (!window.history || !history.replaceState) return;
    try {
      var st = (history.state && typeof history.state === "object") ? Object.assign({}, history.state) : {};
      st.moyScrollY = y;
      history.replaceState(st, "");
    } catch (e) {}
  }
  window.addEventListener("pagehide", saveScrollToHistory);

  /* ---------- Sticky header shadow + Back to top ---------- */
  function onScroll() {
    var header = document.querySelector(".site-header");
    var toTop = document.querySelector(".to-top");
    if (header) header.classList.toggle("scrolled", window.scrollY > 8);
    if (toTop) toTop.classList.toggle("show", window.scrollY > 700);
    if (!switching && !doc.classList.contains("lang-switching")) {
      if (scrollSaveTimer) clearTimeout(scrollSaveTimer);
      scrollSaveTimer = setTimeout(function () {
        scrollSaveTimer = null;
        if (!switching && !doc.classList.contains("lang-switching")) saveScrollToHistory();
      }, 150);
    }
  }
  window.addEventListener("scroll", onScroll, { passive: true });

  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    var nav = document.getElementById("main-nav");
    var toggle = document.querySelector(".nav-toggle");
    if (nav && nav.classList.contains("open")) {
      nav.classList.remove("open");
      if (toggle) { toggle.setAttribute("aria-expanded", "false"); toggle.focus(); }
    }
  });

  /* ---------- Consent + Google Analytics 4 (Consent Mode v2) ---------- */
  var CONSENT_KEY = "moyasys_consent";
  function getConsent() { try { return localStorage.getItem(CONSENT_KEY); } catch (e) { return null; } }
  function setConsent(v) { try { localStorage.setItem(CONSENT_KEY, v); } catch (e) {} }
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  window.gtag = window.gtag || gtag;
  gtag("consent", "default", { ad_storage: "denied", ad_user_data: "denied", ad_personalization: "denied", analytics_storage: "denied" });
  var gaLoaded = false;
  function loadGA() {
    var id = SITE.ga4;
    if (gaLoaded || !id || id.indexOf("XXXX") !== -1) return;
    gaLoaded = true;
    gtag("consent", "update", { analytics_storage: "granted" });
    var s = document.createElement("script");
    s.async = true; s.src = "https://www.googletagmanager.com/gtag/js?id=" + id;
    document.head.appendChild(s);
    gtag("js", new Date());
    gtag("config", id, { anonymize_ip: true });
  }
  function track(name, params) {
    if (gaLoaded) gtag("event", name, params || {});
  }
  window.moyasysTrack = track;
  if (getConsent() === "granted") loadGA();

  /* ---------- Localized form messages ---------- */
  var FORM_TEXT = {
    en: {
      required: "This field is required.", email: "Please enter a valid email address.",
      phone: "Please enter a valid phone number, including country code.", consent: "Please agree so we can reply to you.",
      captcha: "Please complete the security check.", sending: "Sending…", sent: "Sent ✓", errBtn: "Failed",
      ok: "Thank you. Your inquiry has been received and our engineering team will contact you within one business day.",
      fail: "Sorry, something went wrong. Please try again, or contact us on WhatsApp.",
      preview: "Preview mode: the form works once the site is on the live server. Your entry was not sent."
    },
    ar: {
      required: "هذا الحقل مطلوب.", email: "يرجى إدخال بريد إلكتروني صحيح.",
      phone: "يرجى إدخال رقم هاتف صحيح مع رمز الدولة.", consent: "يرجى الموافقة حتى نتمكن من الرد عليك.",
      captcha: "يرجى إكمال التحقق الأمني.", sending: "جارٍ الإرسال…", sent: "تم الإرسال ✓", errBtn: "تعذّر الإرسال",
      ok: "شكرًا لك. تم استلام استفسارك، وسيتواصل معك فريقنا الهندسي خلال يوم عمل واحد.",
      fail: "عذرًا، حدث خطأ. يرجى المحاولة مرة أخرى أو التواصل معنا عبر واتساب.",
      preview: "وضع المعاينة: يعمل النموذج بعد رفع الموقع على الخادم. لم يتم إرسال بياناتك."
    }
  };

  /* ---------- Per-page lifecycle (re-runs cleanly after live language morph) ---------- */
  var cleanups = [];
  var currentSlide = 0;
  var formLoadedAt = (window.performance && performance.now) ? performance.now() : Date.now();
  var langCache = {};

  function runCleanups() {
    while (cleanups.length) {
      try { cleanups.pop()(); } catch (e) {}
    }
  }

  function cacheKeyFor(href) {
    if (!href) return "";
    try {
      var u = new URL(href, location.href);
      return u.origin + u.pathname + u.search;
    } catch (e) {
      return href.split("#")[0];
    }
  }

  function prefetchLangUrl(href) {
    var key = cacheKeyFor(href);
    if (!key || langCache[key]) return;
    langCache[key] = fetch(key, { credentials: "same-origin" })
      .then(function (r) { return r.ok ? r.text() : null; })
      .catch(function () { return null; });
  }

  function initPage(opts) {
    opts = opts || {};
    runCleanups();
    onScroll();

    /* Back to top */
    var toTop = document.querySelector(".to-top");
    if (toTop) {
      toTop.addEventListener("click", function () { window.scrollTo({ top: 0, behavior: "smooth" }); });
    }

    /* Mobile menu */
    var toggle = document.querySelector(".nav-toggle");
    var nav = document.getElementById("main-nav");
    if (toggle && nav) {
      toggle.addEventListener("click", function () {
        var open = nav.classList.toggle("open");
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
      });
      nav.addEventListener("click", function (e) {
        if (e.target.closest("a")) { nav.classList.remove("open"); toggle.setAttribute("aria-expanded", "false"); }
      });
    }

    /* Prefetch target language HTML on hover/focus */
    document.querySelectorAll("a.lang-switch").forEach(function (a) {
      a.addEventListener("pointerenter", function () { prefetchLangUrl(a.href); }, { passive: true });
      a.addEventListener("focus", function () { prefetchLangUrl(a.href); }, { passive: true });
    });

    /* Hero slider */
    var slider = document.querySelector("[data-slider]");
    if (slider) {
      var slides = slider.querySelectorAll(".slide");
      var dots = slider.querySelectorAll(".slider-dots button");
      var timer = null, DELAY = 6500;
      var reduce = prefersReduced();
      function show(i) {
        currentSlide = (i + slides.length) % slides.length;
        slides.forEach(function (s, n) {
          var on = n === currentSlide;
          s.classList.toggle("active", on);
          s.setAttribute("aria-hidden", on ? "false" : "true");
          s.querySelectorAll("a,button").forEach(function (el) { el.tabIndex = on ? 0 : -1; });
        });
        dots.forEach(function (d, n) { d.setAttribute("aria-current", n === currentSlide ? "true" : "false"); });
      }
      function stop() { if (timer) clearInterval(timer); timer = null; }
      function play() { if (reduce) return; stop(); timer = setInterval(function () { show(currentSlide + 1); }, DELAY); }
      var nextBtn = slider.querySelector(".slider-arrow.next");
      var prevBtn = slider.querySelector(".slider-arrow.prev");
      if (nextBtn) nextBtn.addEventListener("click", function () { show(currentSlide + 1); play(); });
      if (prevBtn) prevBtn.addEventListener("click", function () { show(currentSlide - 1); play(); });
      dots.forEach(function (d, n) { d.addEventListener("click", function () { show(n); play(); }); });
      slider.addEventListener("mouseenter", stop);
      slider.addEventListener("mouseleave", play);
      slider.addEventListener("focusin", stop);
      var x0 = null;
      slider.addEventListener("touchstart", function (e) { x0 = e.touches[0].clientX; }, { passive: true });
      slider.addEventListener("touchend", function (e) {
        if (x0 === null) return;
        var dx = e.changedTouches[0].clientX - x0; x0 = null;
        if (Math.abs(dx) < 40) return;
        var forward = isAr() ? dx > 0 : dx < 0;
        show(currentSlide + (forward ? 1 : -1)); play();
      });
      var onVis = function () { document.hidden ? stop() : play(); };
      document.addEventListener("visibilitychange", onVis);
      cleanups.push(function () { stop(); document.removeEventListener("visibilitychange", onVis); });
      var startSlide = (typeof opts.slide === "number" && opts.slide >= 0 && opts.slide < slides.length) ? opts.slide : 0;
      show(startSlide); play();
    }

    /* Reveal on scroll */
    var reveals = document.querySelectorAll(".reveal");
    if (opts.morphed) {
      reveals.forEach(function (el) {
        if (el.getBoundingClientRect().top < window.innerHeight * 1.08) el.classList.add("in");
      });
    }
    if ("IntersectionObserver" in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); } });
      }, { rootMargin: "0px 0px -8% 0px" });
      reveals.forEach(function (el) { if (!el.classList.contains("in")) io.observe(el); });
      cleanups.push(function () { io.disconnect(); });
    } else {
      reveals.forEach(function (el) { el.classList.add("in"); });
    }

    /* Map: click-to-load by default; auto-load only after consent is granted (with skeleton handoff) */
    function mountMap(btn, fireTrack) {
      if (!btn || !btn.parentNode) return;
      var box = btn.closest(".map-box");
      if (box) box.classList.add("is-loading");
      var f = document.createElement("iframe");
      f.src = "https://www.google.com/maps?q=" + encodeURIComponent(btn.getAttribute("data-map")) + "&output=embed&hl=" + (isAr() ? "ar" : "en");
      f.title = btn.getAttribute("data-title") || "Map";
      f.loading = "lazy";
      f.referrerPolicy = "no-referrer-when-downgrade";
      f.setAttribute("allowfullscreen", "");
      var finishLoad = function () { if (box) box.classList.remove("is-loading"); };
      f.addEventListener("load", finishLoad, { once: true });
      setTimeout(finishLoad, 2500);
      btn.replaceWith(f);
      if (fireTrack) track("map_open");
    }
    var mapBtn = document.querySelector("[data-map]");
    if (mapBtn) {
      if (getConsent() === "granted") {
        mountMap(mapBtn, false);
      } else {
        mapBtn.addEventListener("click", function () { mountMap(mapBtn, true); });
      }
    }

    /* Cookie consent bar */
    var bar = document.querySelector(".consent-bar");
    if (getConsent() === null && bar) bar.classList.add("show");
    document.querySelectorAll("[data-consent]").forEach(function (b) {
      b.addEventListener("click", function () {
        var v = b.getAttribute("data-consent");
        setConsent(v);
        if (bar) bar.classList.remove("show");
        if (v === "granted") {
          loadGA();
          mountMap(document.querySelector("[data-map]"), false);
        }
      });
    });
    document.querySelectorAll("[data-open-consent]").forEach(function (b) {
      b.addEventListener("click", function () { if (bar) bar.classList.add("show"); });
    });

    /* Contact form */
    var form = document.getElementById("inquiry-form");
    if (!form) return;
    var T = FORM_TEXT[isAr() ? "ar" : "en"];

    var params = new URLSearchParams(location.search);
    var typeSel = form.querySelector("#f-type");
    if (typeSel && params.get("type")) {
      var opt = typeSel.querySelector('option[value="' + params.get("type") + '"]');
      if (opt) typeSel.value = opt.value;
    }
    var areaSel = form.querySelector("#f-area");
    if (areaSel && params.get("area")) {
      var o2 = areaSel.querySelector('option[value="' + params.get("area") + '"]');
      if (o2) areaSel.value = o2.value;
    }
    if (!opts.preserveForm) {
      formLoadedAt = (window.performance && performance.now) ? performance.now() : Date.now();
    } else if (opts.formState) {
      ["type", "name", "company", "email", "phone", "area", "message"].forEach(function (k) {
        var el = form.querySelector('[name="' + k + '"]');
        if (el && typeof opts.formState[k] === "string") el.value = opts.formState[k];
      });
      var cb = form.querySelector('[name="consent"]');
      if (cb && opts.formState.consent) cb.checked = true;
    }

    function elapsedMs() {
      var now = (window.performance && performance.now) ? performance.now() : Date.now();
      return String(Math.max(1, Math.round(now - formLoadedAt)));
    }

    var tsKey = SITE.turnstile;
    if (tsKey && tsKey.indexOf("XXXX") === -1) {
      var holder = form.querySelector(".cf-turnstile");
      if (holder && !holder.getAttribute("data-sitekey")) {
        holder.setAttribute("data-sitekey", tsKey);
        holder.setAttribute("data-language", isAr() ? "ar" : "en");
        var ts = document.createElement("script");
        ts.src = "https://challenges.cloudflare.com/turnstile/v0/api.js"; ts.async = true; ts.defer = true;
        document.head.appendChild(ts);
      }
    }

    function setErr(field, msg) {
      var wrap = field.closest(".field") || field.closest(".consent");
      if (!wrap) return;
      var e = wrap.querySelector(".err");
      if (msg) { wrap.classList.add("invalid"); if (e) e.textContent = msg; field.setAttribute("aria-invalid", "true"); }
      else { wrap.classList.remove("invalid"); field.removeAttribute("aria-invalid"); }
    }
    function validate() {
      var ok = true, first = null;
      form.querySelectorAll("[required]").forEach(function (f) {
        var v = (f.type === "checkbox") ? f.checked : f.value.trim();
        var msg = "";
        if (!v) msg = f.type === "checkbox" ? T.consent : T.required;
        else if (f.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(f.value.trim())) msg = T.email;
        else if (f.type === "tel" && !/^\+?[0-9\s\-()]{7,20}$/.test(f.value.trim())) msg = T.phone;
        setErr(f, msg);
        if (msg) { ok = false; if (!first) first = f; }
      });
      if (first) first.focus();
      return ok;
    }
    form.querySelectorAll("input,select,textarea").forEach(function (f) {
      f.addEventListener("input", function () { if (f.getAttribute("aria-invalid")) setErr(f, ""); });
      f.addEventListener("change", function () { if (f.getAttribute("aria-invalid")) setErr(f, ""); });
    });

    var status = form.querySelector(".form-status");
    var btn = form.querySelector('button[type="submit"]');
    var progFill = btn.querySelector(".btn-prog-fill");
    var progState = btn.querySelector(".btn-prog-state");
    var progTimer = null, resetTimer = null;
    function setProgress(pct, label) {
      if (progFill) progFill.style.setProperty("--p", String(pct / 100));
      if (progState) progState.textContent = label;
    }
    function clearProgTimers() {
      if (progTimer) { clearInterval(progTimer); progTimer = null; }
      if (resetTimer) { clearTimeout(resetTimer); resetTimer = null; }
    }
    cleanups.push(clearProgTimers);
    function showStatus(kind, msg) { status.className = "form-status " + kind; status.textContent = msg; status.focus(); }

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      status.className = "form-status";
      if (!validate()) return;
      if (location.protocol === "file:") { showStatus("fail", T.preview); return; }
      clearProgTimers();
      form.querySelector('[name="ts"]').value = elapsedMs();
      btn.disabled = true;
      btn.classList.remove("is-done", "is-error");
      btn.classList.add("is-loading");
      var pct = 18;
      setProgress(pct, T.sending);
      progTimer = setInterval(function () {
        if (pct < 85) {
          pct = Math.min(85, pct + Math.max(2, Math.round((86 - pct) * 0.2)));
          setProgress(pct, T.sending);
        }
      }, 90);
      fetch(form.action, { method: "POST", body: new FormData(form), headers: { "Accept": "application/json" } })
        .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (res) {
          clearProgTimers();
          if (res && res.ok) {
            setProgress(100, T.sent);
            btn.classList.remove("is-loading");
            btn.classList.add("is-done");
            showStatus("ok", T.ok);
            track("generate_lead", { form: "inquiry", inquiry_type: typeSel ? typeSel.value : "" });
            form.reset();
            formLoadedAt = (window.performance && performance.now) ? performance.now() : Date.now();
            resetTimer = setTimeout(function () {
              btn.classList.remove("is-done");
              setProgress(0, "");
              btn.disabled = false;
            }, 1500);
          } else {
            setProgress(100, T.errBtn);
            btn.classList.remove("is-loading");
            btn.classList.add("is-error");
            if (res && res.field) {
              var f = form.querySelector('[name="' + res.field + '"]');
              if (f) setErr(f, res.field === "captcha" ? T.captcha : (T[res.code] || T.required));
            }
            showStatus("fail", res && res.code === "captcha" ? T.captcha : T.fail);
            resetTimer = setTimeout(function () {
              btn.classList.remove("is-error");
              setProgress(0, "");
              btn.disabled = false;
            }, 900);
          }
          if (window.turnstile) try { window.turnstile.reset(); } catch (x) {}
        })
        .catch(function () {
          clearProgTimers();
          setProgress(100, T.errBtn);
          btn.classList.remove("is-loading");
          btn.classList.add("is-error");
          showStatus("fail", T.fail);
          resetTimer = setTimeout(function () {
            btn.classList.remove("is-error");
            setProgress(0, "");
            btn.disabled = false;
          }, 900);
        });
    });
  }

  /* ---------- Word-by-word L↔R language morph + FLIP button glide ---------- */
  var WORD_SEL = [
    ".site-header .main-nav a",
    ".slide.active .eyebrow", ".slide.active h1", ".slide.active h2", ".slide.active p",
    ".page-hero .breadcrumb a", ".page-hero .breadcrumb span", ".page-hero h1", ".page-hero p",
    ".section .kicker", ".section h2", ".section h3", ".section h4", ".section p",
    ".stat b", ".stat span", ".checks strong", ".checks span",
    ".details dt", ".details dd", ".map-placeholder b", ".map-placeholder small", ".map-link span", ".field label", ".consent label", ".consent summary", ".form-note",
    ".site-footer h3", ".site-footer p", ".site-footer li a", ".site-footer li span"
  ].join(",");

  var SKIP_PARENT = /^(SCRIPT|STYLE|SVG|OPTION|SELECT|TEXTAREA|INPUT)$/;

  function collectVisibleTargets() {
    var vh = window.innerHeight || 900;
    var list = [];
    document.querySelectorAll(WORD_SEL).forEach(function (el) {
      if (el.closest(".visually-hidden,.brand-text,.hp")) return;
      var r = el.getBoundingClientRect();
      if (r.width === 0 || r.height === 0) return;
      if (r.bottom < -30 || r.top > vh + 30) return;
      list.push(el);
    });
    return list;
  }

  function wrapWordsInElement(el) {
    var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, {
      acceptNode: function (node) {
        if (!node.nodeValue || !node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
        var p = node.parentElement;
        if (!p || SKIP_PARENT.test(p.tagName) || p.closest(".visually-hidden,.req,svg")) return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    });
    var nodes = [];
    var n;
    while ((n = walker.nextNode())) nodes.push(n);
    var spans = [];
    nodes.forEach(function (textNode) {
      var parts = textNode.nodeValue.split(/(\s+)/);
      var frag = document.createDocumentFragment();
      parts.forEach(function (part) {
        if (!part) return;
        if (/^\s+$/.test(part)) {
          frag.appendChild(document.createTextNode(part));
        } else {
          var sp = document.createElement("span");
          sp.className = "lx-w";
          sp.textContent = part;
          frag.appendChild(sp);
          spans.push(sp);
        }
      });
      textNode.parentNode.replaceChild(frag, textNode);
    });
    return spans;
  }

  function unwrapAllWords() {
    var parents = new Set();
    document.querySelectorAll("span.lx-w").forEach(function (sp) {
      var p = sp.parentNode;
      if (!p) return;
      p.replaceChild(document.createTextNode(sp.textContent), sp);
      parents.add(p);
    });
    parents.forEach(function (p) { try { p.normalize(); } catch (e) {} });
  }

  /* Sweep words spatially across the viewport: Left→Right (ltr) or Right→Left (rtl). */
  function animateVisibleWords(mode, sweepDir) {
    var targets = collectVisibleTargets();
    var allSpans = [];
    targets.forEach(function (el) {
      var sps = wrapWordsInElement(el);
      for (var i = 0; i < sps.length; i++) allSpans.push(sps[i]);
    });
    if (!allSpans.length) return 0;

    var vw = Math.max(window.innerWidth || 1200, 320);
    var vh = Math.max(window.innerHeight || 800, 320);
    var isOut = mode === "out";
    var cls = isOut ? ("lx-out-" + sweepDir) : ("lx-in-" + sweepDir);
    var spread = isOut ? 240 : 340;
    var dur = isOut ? 220 : 360;

    // Batch-read bounding boxes first (zero layout thrash).
    var rects = allSpans.map(function (sp) { return sp.getBoundingClientRect(); });
    var maxDelay = 0;
    for (var i = 0; i < allSpans.length; i++) {
      var r = rects[i];
      var cx = (r.left + r.width * 0.5) / vw;
      var xNorm = Math.max(0, Math.min(1, sweepDir === "ltr" ? cx : (1 - cx)));
      var yNorm = Math.max(0, Math.min(1, r.top / vh));
      var d = Math.round((xNorm * 0.9 + yNorm * 0.1) * spread);
      allSpans[i].style.setProperty("--lx-d", d + "ms");
      allSpans[i].classList.add(cls);
      if (d > maxDelay) maxDelay = d;
    }
    return maxDelay + dur;
  }

  /* Collect matching buttons & UI controls so FLIP can visibly glide them L↔R. */
  function collectFlipElements() {
    var map = {};
    function add(key, el) { if (el) map[key] = el; }
    add("brand", document.querySelector(".site-header .brand"));
    add("lang-switch", document.querySelector(".site-header .lang-switch"));
    add("header-cta", document.querySelector(".site-header .header-tools .btn"));
    add("nav-toggle", document.querySelector(".site-header .nav-toggle"));
    document.querySelectorAll(".slide.active .hero-actions .btn").forEach(function (el, i) { add("hero-btn-" + i, el); });
    add("slider-dots", document.querySelector(".slider-dots"));
    add("slider-arrows", document.querySelector(".slider-arrows"));
    add("why-btn", document.querySelector(".why-grid .btn"));
    document.querySelectorAll(".cta-band .btn").forEach(function (el, i) { add("cta-btn-" + i, el); });
    document.querySelectorAll("#solutions .card .text-link").forEach(function (el, i) { add("sol-link-" + i, el); });
    document.querySelectorAll(".map-links .map-link").forEach(function (el, i) { add("map-link-" + i, el); });
    add("form-submit", document.querySelector(".form-actions .btn"));
    add("wa-float", document.querySelector(".wa-float"));
    add("to-top", document.querySelector(".to-top"));
    return map;
  }

  function snapshotFlipRects() {
    var els = collectFlipElements();
    var rects = {};
    Object.keys(els).forEach(function (k) {
      var r = els[k].getBoundingClientRect();
      if (r.width > 0 && r.height > 0) rects[k] = r;
    });
    return rects;
  }

  function playFlipButtons(beforeRects) {
    var afterEls = collectFlipElements();
    var vh = window.innerHeight || 900;
    var movers = [];
    Object.keys(afterEls).forEach(function (k) {
      var prev = beforeRects[k];
      if (!prev) return;
      var el = afterEls[k];
      var next = el.getBoundingClientRect();
      if (next.width === 0 || next.height === 0) return;
      // Only animate controls visible on screen before or after the switch.
      var visible = (prev.bottom > -40 && prev.top < vh + 40) || (next.bottom > -40 && next.top < vh + 40);
      if (!visible) return;
      var dx = prev.left - next.left;
      var dy = prev.top - next.top;
      if (Math.abs(dx) < 3 && Math.abs(dy) < 3) return;
      el.classList.add("lx-flipping");
      el.style.transition = "none";
      el.style.transform = "translate3d(" + dx.toFixed(1) + "px," + dy.toFixed(1) + "px,0)";
      movers.push(el);
    });
    if (!movers.length) return 0;
    void doc.offsetWidth;
    requestAnimationFrame(function () {
      movers.forEach(function (el) {
        el.style.transition = "transform 580ms cubic-bezier(.22,1,.36,1)";
        el.style.transform = "translate3d(0,0,0)";
      });
    });
    setTimeout(function () {
      movers.forEach(function (el) {
        el.classList.remove("lx-flipping");
        el.style.transition = "";
        el.style.transform = "";
      });
    }, 640);
    return 620;
  }

  function captureScrollAnchor() {
    if (window.scrollY < 40) return { top: true };
    var header = document.querySelector(".site-header");
    var headerH = header ? header.getBoundingClientRect().height : 84;
    var vh = window.innerHeight || 900;
    // Prefer the first visible main section[id], falling back to any main > section.
    var idSecs = Array.prototype.slice.call(document.querySelectorAll("main section[id]"));
    for (var i = 0; i < idSecs.length; i++) {
      var r = idSecs[i].getBoundingClientRect();
      if (r.bottom > headerH + 24 && r.top < vh - 20) {
        return { id: idSecs[i].id, offset: r.top };
      }
    }
    var allSecs = Array.prototype.slice.call(document.querySelectorAll("main > section"));
    for (var j = 0; j < allSecs.length; j++) {
      var r2 = allSecs[j].getBoundingClientRect();
      if (r2.bottom > headerH + 24 && r2.top < vh - 20) {
        return { index: j, offset: r2.top };
      }
    }
    return { y: window.scrollY };
  }

  function restoreScrollAnchor(anchor) {
    if (!anchor) return;
    if (anchor.top) {
      window.scrollTo(0, 0);
      return;
    }
    var targetEl = null;
    if (anchor.id) {
      targetEl = document.getElementById(anchor.id);
    } else if (typeof anchor.index === "number") {
      var secs = document.querySelectorAll("main > section");
      targetEl = secs[anchor.index] || null;
    }
    if (targetEl) {
      var targetY = Math.max(0, Math.round(window.scrollY + (targetEl.getBoundingClientRect().top - anchor.offset)));
      window.scrollTo(0, targetY);
    } else if (typeof anchor.y === "number") {
      window.scrollTo(0, anchor.y);
    }
  }

  function syncHead(parsed) {
    if (parsed.title) document.title = parsed.title;
    var headSel = [
      'meta[name="description"]',
      'meta[property^="og:"]',
      'meta[name^="twitter:"]',
      'link[rel="canonical"]',
      'link[rel="alternate"][hreflang]',
      'script[type="application/ld+json"]'
    ].join(",");
    document.head.querySelectorAll(headSel).forEach(function (el) { el.remove(); });
    parsed.head.querySelectorAll(headSel).forEach(function (el) {
      document.head.appendChild(document.importNode(el, true));
    });
  }

  function snapshotForm() {
    var form = document.getElementById("inquiry-form");
    if (!form) return null;
    var out = {};
    ["type", "name", "company", "email", "phone", "area", "message"].forEach(function (k) {
      var el = form.querySelector('[name="' + k + '"]');
      if (el) out[k] = el.value;
    });
    var cb = form.querySelector('[name="consent"]');
    if (cb) out.consent = cb.checked;
    return out;
  }

  var switching = false;
  var unwrapTimer = null;
  var pendingPop = null;
  var renderedPath = location.pathname;
  var navSeq = 0;

  function normPath(p) {
    return (p || "/").replace(/\/+$/, "") || "/";
  }

  function handlePopTarget(target) {
    var u;
    try { u = new URL(target.href, location.href); } catch (e) { window.location.reload(); return; }
    var path = u.pathname;
    if (path.indexOf("/en/") === 0 || path.indexOf("/ar/") === 0) {
      var targetIsAr = path.indexOf("/ar/") === 0;
      var restoreY = (target.state && typeof target.state.moyScrollY === "number") ? target.state.moyScrollY : null;
      if (targetIsAr !== isAr()) {
        var curSlug = normPath(renderedPath).replace(/^\/(en|ar)/, "");
        var newSlug = normPath(path).replace(/^\/(en|ar)/, "");
        if (curSlug === newSlug) {
          morphToLanguage(target.href, false);
          return;
        }
        window.location.reload();
        return;
      }
      if (normPath(renderedPath) === normPath(path)) {
        // Already showing this page (e.g. only hash or scroll changed).
        if (typeof restoreY === "number") {
          doc.classList.add("lang-switching");
          window.scrollTo(0, restoreY);
          requestAnimationFrame(function () {
            window.scrollTo(0, restoreY);
            onScroll();
            doc.classList.remove("lang-switching");
          });
        }
        return;
      }
      navigateWithSkeleton(target.href, false, restoreY);
      return;
    }
    window.location.reload();
  }

  function finishNavigation() {
    switching = false;
    if (pendingPop) {
      var next = pendingPop;
      pendingPop = null;
      next.href = location.href;
      next.state = history.state;
      handlePopTarget(next);
      return;
    }
    // Safety net: if rendered content does not match the current URL, reload cleanly.
    if (normPath(renderedPath) !== normPath(location.pathname)) {
      window.location.reload();
    }
  }

  function morphToLanguage(href, pushHistory) {
    if (switching) return;
    // If real Turnstile widget is active on Contact page, let full navigation re-init it cleanly.
    if (document.querySelector(".cf-turnstile[data-sitekey]")) {
      window.location.href = href;
      return;
    }
    switching = true;
    var mySeq = ++navSeq;
    if (unwrapTimer) { clearTimeout(unwrapTimer); unwrapTimer = null; }
    unwrapAllWords();

    var swBtn = document.querySelector("a.lang-switch");
    if (swBtn) swBtn.classList.add("is-switching");

    var prog = document.createElement("div");
    prog.className = "lang-progress";
    prog.setAttribute("aria-hidden", "true");
    document.body.appendChild(prog);
    requestAnimationFrame(function () { prog.classList.add("mid"); });

    if (pushHistory) saveScrollToHistory();
    var scrollAnchor = captureScrollAnchor();
    var savedSlide = currentSlide;
    var savedForm = snapshotForm();
    var beforeFlip = prefersReduced() ? null : snapshotFlipRects();
    var exitSweep = isAr() ? "rtl" : "ltr";

    doc.classList.add("lang-switching");

    var cacheKey = cacheKeyFor(href);
    var htmlPromise = langCache[cacheKey] || fetch(cacheKey, { credentials: "same-origin" })
      .then(function (r) { return r.ok ? r.text() : null; })
      .catch(function () { return null; });
    langCache[cacheKey] = htmlPromise;

    var outTotal = prefersReduced() ? 0 : animateVisibleWords("out", exitSweep);
    var waitOut = new Promise(function (resolve) { setTimeout(resolve, Math.min(outTotal, 420)); });

    Promise.all([htmlPromise, waitOut]).then(function (results) {
      var rawHtml = results[0];
      if (!rawHtml) {
        window.location.href = href;
        return;
      }
      var parsed = new DOMParser().parseFromString(rawHtml, "text/html");
      var newMain = parsed.querySelector("main#main");
      var newHeader = parsed.querySelector("header.site-header");
      var newFooter = parsed.querySelector("footer.site-footer");
      if (!newMain || !newHeader || !newFooter) {
        window.location.href = href;
        return;
      }

      var newLang = parsed.documentElement.getAttribute("lang") || (isAr() ? "en" : "ar");
      var newDir = parsed.documentElement.getAttribute("dir") || (newLang === "ar" ? "rtl" : "ltr");
      var targetUrlObj;
      try { targetUrlObj = new URL(href, location.href); } catch (e) { targetUrlObj = null; }

      if (pendingPop) {
        if (prog.parentNode) prog.parentNode.removeChild(prog);
        doc.classList.remove("lang-switching");
        finishNavigation();
        return;
      }

      doc.setAttribute("lang", newLang);
      doc.setAttribute("dir", newDir);
      document.body.className = parsed.body.className;
      syncHead(parsed);

      // Pre-select the active slide before inserting so the hero never flickers.
      var newSlides = newMain.querySelectorAll("[data-slider] .slide");
      if (newSlides.length && savedSlide >= 0 && savedSlide < newSlides.length) {
        newSlides.forEach(function (s, n) { s.classList.toggle("active", n === savedSlide); });
      }

      // Swap header, main, footer, and floating widgets in place.
      var curHeader = document.querySelector("header.site-header");
      var curMain = document.querySelector("main#main");
      var curFooter = document.querySelector("footer.site-footer");
      curHeader.replaceWith(document.importNode(newHeader, true));
      curMain.replaceWith(document.importNode(newMain, true));
      curFooter.replaceWith(document.importNode(newFooter, true));
      if (targetUrlObj) renderedPath = targetUrlObj.pathname;

      [".to-top", ".wa-float", ".consent-bar"].forEach(function (sel) {
        var curEl = document.querySelector(sel);
        var newEl = parsed.querySelector(sel);
        if (curEl && newEl) curEl.replaceWith(document.importNode(newEl, true));
      });

      if (pushHistory && window.history && history.pushState) {
        history.pushState({ moyLang: newLang, moyScrollY: Math.round(window.scrollY) }, "", href);
      }

      // Restore scroll anchor immediately, then again after layout settles.
      restoreScrollAnchor(scrollAnchor);
      initPage({ slide: savedSlide, morphed: true, preserveForm: true, formState: savedForm });
      restoreScrollAnchor(scrollAnchor);

      track("page_view", {
        page_title: document.title,
        page_location: window.location.href,
        page_path: window.location.pathname + window.location.search
      });

      requestAnimationFrame(function () {
        if (mySeq !== navSeq) return;
        restoreScrollAnchor(scrollAnchor);
        onScroll();
      });

      if (!prefersReduced()) {
        // 1) FLIP-glide all visible buttons, brand, slider controls & floating buttons L↔R!
        if (beforeFlip) playFlipButtons(beforeFlip);
        // 2) Sweep incoming words spatially Right→Left (Arabic) or Left→Right (English)!
        var enterSweep = newDir === "rtl" ? "rtl" : "ltr";
        var inTotal = animateVisibleWords("in", enterSweep);
        unwrapTimer = setTimeout(function () {
          if (mySeq !== navSeq) return;
          unwrapAllWords();
          restoreScrollAnchor(scrollAnchor);
          onScroll();
          doc.classList.remove("lang-switching");
          unwrapTimer = null;
        }, inTotal + 80);
      } else {
        doc.classList.remove("lang-switching");
      }

      prog.classList.add("done");
      setTimeout(function () {
        if (prog.parentNode) prog.parentNode.removeChild(prog);
      }, 360);
      finishNavigation();
    }).catch(function () {
      doc.classList.remove("lang-switching");
      if (pendingPop) {
        finishNavigation();
        return;
      }
      window.location.href = href;
    });
  }

  /* ---------- Internal page navigation skeleton handoff ---------- */
  function isInternalPageNav(a) {
    if (!a || a.classList.contains("lang-switch") || a.target) return false;
    var href = a.getAttribute("href") || "";
    if (!href || href.charAt(0) === "#" || /^(mailto:|tel:|javascript:)/i.test(href)) return false;
    var u;
    try { u = new URL(a.href, location.href); } catch (e) { return false; }
    if (u.origin !== location.origin) return false;
    var curPrefix = isAr() ? "/ar/" : "/en/";
    if (u.pathname.indexOf(curPrefix) !== 0) return false;
    if (u.pathname.indexOf("/wp-") !== -1) return false;
    if (u.pathname === location.pathname && u.search === location.search) return false;
    return true;
  }

  function buildSkeletonMarkup(isContact) {
    if (isContact) {
      return '<div class="sk-hero"><div class="container">' +
        '<div class="sk-b" style="width:130px;height:14px;margin-bottom:18px"></div>' +
        '<div class="sk-b" style="width:min(320px,70%);height:48px;margin-bottom:16px"></div>' +
        '<div class="sk-b" style="width:min(480px,90%);height:18px"></div>' +
      '</div></div><div class="sk-body"><div class="container sk-grid-2">' +
        '<div style="display:grid;gap:14px;align-content:start">' +
          '<div class="sk-b" style="width:110px;height:14px"></div>' +
          '<div class="sk-b" style="width:72%;height:32px"></div>' +
          '<div class="sk-b" style="width:94%;height:16px"></div>' +
          '<div class="sk-b" style="width:82%;height:16px;margin-bottom:12px"></div>' +
          '<div class="sk-b" style="width:100%;aspect-ratio:4/3;border-radius:10px"></div>' +
        '</div>' +
        '<div class="sk-card">' +
          '<div class="sk-b" style="width:45%;height:26px"></div>' +
          '<div class="sk-b" style="width:78%;height:15px"></div>' +
          '<div class="sk-b" style="width:100%;height:46px"></div>' +
          '<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px"><div class="sk-b" style="height:46px"></div><div class="sk-b" style="height:46px"></div></div>' +
          '<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px"><div class="sk-b" style="height:46px"></div><div class="sk-b" style="height:46px"></div></div>' +
          '<div class="sk-b" style="width:100%;height:110px"></div>' +
          '<div class="sk-b" style="width:180px;height:48px"></div>' +
        '</div>' +
      '</div></div>';
    }
    return '<div class="sk-hero" style="padding:110px 0 120px"><div class="container">' +
      '<div class="sk-b" style="width:160px;height:14px;margin-bottom:18px"></div>' +
      '<div class="sk-b" style="width:min(680px,92%);height:54px;margin-bottom:14px"></div>' +
      '<div class="sk-b" style="width:min(520px,78%);height:54px;margin-bottom:24px"></div>' +
      '<div class="sk-b" style="width:min(560px,88%);height:18px"></div>' +
      '<div class="sk-row"><div class="sk-b sk-pill" style="width:180px;height:50px"></div><div class="sk-b sk-pill" style="width:156px;height:50px"></div></div>' +
    '</div></div><div class="sk-body"><div class="container">' +
      '<div class="sk-b" style="width:120px;height:14px;margin-bottom:12px"></div>' +
      '<div class="sk-b" style="width:min(440px,80%);height:32px;margin-bottom:16px"></div>' +
      '<div class="sk-grid-3">' +
        '<div class="sk-card"><div class="sk-b" style="aspect-ratio:16/9"></div><div class="sk-b" style="width:70%;height:22px"></div><div class="sk-b" style="width:100%;height:14px"></div><div class="sk-b" style="width:85%;height:14px"></div></div>' +
        '<div class="sk-card"><div class="sk-b" style="aspect-ratio:16/9"></div><div class="sk-b" style="width:65%;height:22px"></div><div class="sk-b" style="width:100%;height:14px"></div><div class="sk-b" style="width:80%;height:14px"></div></div>' +
        '<div class="sk-card"><div class="sk-b" style="aspect-ratio:16/9"></div><div class="sk-b" style="width:74%;height:22px"></div><div class="sk-b" style="width:100%;height:14px"></div><div class="sk-b" style="width:82%;height:14px"></div></div>' +
      '</div>' +
    '</div></div>';
  }

  function navigateWithSkeleton(href, pushHistory, restoreY) {
    if (switching) return;
    if (prefersReduced() || document.querySelector(".cf-turnstile[data-sitekey]")) {
      window.location.href = href;
      return;
    }
    switching = true;
    var mySeq = ++navSeq;
    if (pushHistory) saveScrollToHistory();
    var u;
    try { u = new URL(href, location.href); } catch (e) { switching = false; window.location.href = href; return; }
    var isContact = u.pathname.indexOf("/contact") !== -1;

    // Only mount the skeleton if the fetch takes longer than ~150ms (no artificial delay or flash).
    var stage = null;
    var skTimer = setTimeout(function () {
      skTimer = null;
      stage = document.createElement("div");
      stage.className = "sk-stage";
      stage.setAttribute("aria-hidden", "true");
      stage.innerHTML = buildSkeletonMarkup(isContact);
      document.body.appendChild(stage);
      requestAnimationFrame(function () { if (stage) stage.classList.add("show"); });
    }, 150);

    var cacheKey = u.origin + u.pathname + u.search;
    var htmlPromise = langCache[cacheKey] || fetch(cacheKey, { credentials: "same-origin" })
      .then(function (r) { return r.ok ? r.text() : null; })
      .catch(function () { return null; });
    langCache[cacheKey] = htmlPromise;

    htmlPromise.then(function (rawHtml) {
      if (skTimer) { clearTimeout(skTimer); skTimer = null; }
      if (pendingPop) {
        if (stage && stage.parentNode) stage.parentNode.removeChild(stage);
        doc.classList.remove("sk-ready", "lang-switching");
        finishNavigation();
        return;
      }
      if (!rawHtml) {
        if (stage && stage.parentNode) stage.parentNode.removeChild(stage);
        window.location.href = href;
        return;
      }
      var parsed = new DOMParser().parseFromString(rawHtml, "text/html");
      var newMain = parsed.querySelector("main#main");
      var newHeader = parsed.querySelector("header.site-header");
      var newFooter = parsed.querySelector("footer.site-footer");
      if (!newMain || !newHeader || !newFooter) {
        if (stage && stage.parentNode) stage.parentNode.removeChild(stage);
        window.location.href = href;
        return;
      }

      document.body.className = parsed.body.className;
      syncHead(parsed);
      document.querySelector("header.site-header").replaceWith(document.importNode(newHeader, true));
      document.querySelector("main#main").replaceWith(document.importNode(newMain, true));
      document.querySelector("footer.site-footer").replaceWith(document.importNode(newFooter, true));
      renderedPath = u.pathname;
      [".to-top", ".wa-float", ".consent-bar"].forEach(function (sel) {
        var curEl = document.querySelector(sel);
        var newEl = parsed.querySelector(sel);
        if (curEl && newEl) curEl.replaceWith(document.importNode(newEl, true));
      });

      if (pushHistory && window.history && history.pushState) {
        history.pushState({ moyPage: href, moyScrollY: 0 }, "", u.pathname + u.search + u.hash);
      }

      doc.classList.add("lang-switching");
      var hasRestoreY = typeof restoreY === "number" && !isNaN(restoreY);
      function applyNavScroll() {
        if (hasRestoreY) {
          window.scrollTo(0, restoreY);
        } else if (u.hash && document.querySelector(u.hash)) {
          document.querySelector(u.hash).scrollIntoView({ behavior: "auto" });
        } else {
          window.scrollTo(0, 0);
        }
      }
      applyNavScroll();
      initPage({ morphed: true });
      applyNavScroll();
      onScroll();
      requestAnimationFrame(function () {
        if (mySeq !== navSeq || pendingPop) return;
        applyNavScroll();
        document.querySelectorAll(".reveal").forEach(function (el) {
          if (el.getBoundingClientRect().top < window.innerHeight * 1.08) el.classList.add("in");
        });
        onScroll();
        requestAnimationFrame(function () {
          if (mySeq !== navSeq || pendingPop) return;
          applyNavScroll();
          doc.classList.remove("lang-switching");
        });
      });

      track("page_view", {
        page_title: document.title,
        page_location: window.location.href,
        page_path: window.location.pathname + window.location.search
      });

      if (stage) {
        doc.classList.add("sk-ready");
        requestAnimationFrame(function () {
          stage.classList.add("handoff");
          setTimeout(function () {
            if (stage && stage.parentNode) stage.parentNode.removeChild(stage);
            doc.classList.remove("sk-ready");
            finishNavigation();
          }, 320);
        });
      } else {
        finishNavigation();
      }
    }).catch(function () {
      if (skTimer) { clearTimeout(skTimer); skTimer = null; }
      if (stage && stage.parentNode) stage.parentNode.removeChild(stage);
      doc.classList.remove("sk-ready", "lang-switching");
      if (pendingPop) {
        finishNavigation();
        return;
      }
      window.location.href = href;
    });
  }

  window.addEventListener("popstate", function (e) {
    var target = { href: location.href, state: e.state || history.state };
    if (switching) {
      pendingPop = target;
      return;
    }
    handlePopTarget(target);
  });

  /* ---------- Global click tracking + language morph & skeleton handoff triggers ---------- */
  function prefetchIfInternal(e) {
    var a = e.target && e.target.closest ? e.target.closest("a") : null;
    if (a && isInternalPageNav(a)) prefetchLangUrl(a.href);
  }
  document.addEventListener("pointerenter", prefetchIfInternal, true);
  document.addEventListener("focusin", prefetchIfInternal, true);

  document.addEventListener("click", function (e) {
    var a = e.target.closest("a"); if (!a) return;
    var h = a.getAttribute("href") || "";
    if (h.indexOf("wa.me") !== -1) track("whatsapp_click");
    else if (h.indexOf("tel:") === 0) track("phone_click");
    else if (h.indexOf("mailto:") === 0) track("email_click");
    else if (h.indexOf("maps.apple.com") !== -1 || h.indexOf("google.com/maps") !== -1) track("map_open");
    else if (a.classList.contains("lang-switch")) {
      track("language_switch");
      var targetLang = a.getAttribute("hreflang") || (isAr() ? "en" : "ar");
      try { localStorage.setItem("moyasys_lang", targetLang); } catch (x) {}
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0 || a.target) return;
      e.preventDefault();
      morphToLanguage(a.href + (location.hash || ""), true);
    } else if (isInternalPageNav(a)) {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
      e.preventDefault();
      navigateWithSkeleton(a.href, true, null);
    }
  });

  initPage();
  // On full-page reload or browser back/forward load with manual scrollRestoration, restore saved scroll.
  (function () {
    var navEntry = window.performance && performance.getEntriesByType && performance.getEntriesByType("navigation")[0];
    var navType = navEntry ? navEntry.type : "";
    if (navType === "reload" || navType === "back_forward") {
      var saved = (history.state && typeof history.state.moyScrollY === "number") ? history.state.moyScrollY : null;
      if (saved === null) {
        try {
          var raw = sessionStorage.getItem(scrollStorageKey());
          if (raw !== null && raw !== "") saved = parseInt(raw, 10);
        } catch (e) {}
      }
      if (typeof saved === "number" && !isNaN(saved) && saved > 0) {
        doc.classList.add("lang-switching");
        window.scrollTo(0, saved);
        requestAnimationFrame(function () {
          window.scrollTo(0, saved);
          document.querySelectorAll(".reveal").forEach(function (el) {
            if (el.getBoundingClientRect().top < window.innerHeight * 1.08) el.classList.add("in");
          });
          onScroll();
          requestAnimationFrame(function () {
            window.scrollTo(0, saved);
            doc.classList.remove("lang-switching");
          });
        });
      }
    }
  })();
})();
