/* Moyasys Controls — Phase 1 scripts (no dependencies). Built by MEX AI. */
(function () {
  "use strict";
  var doc = document.documentElement;
  doc.classList.remove("no-js");
  var isAr = doc.lang === "ar";
  var SITE = window.SITE || {};

  /* ---------- Sticky header shadow ---------- */
  var header = document.querySelector(".site-header");
  var toTop = document.querySelector(".to-top");
  function onScroll() {
    if (header) header.classList.toggle("scrolled", window.scrollY > 8);
    if (toTop) toTop.classList.toggle("show", window.scrollY > 700);
  }
  if (toTop) toTop.addEventListener("click", function () { window.scrollTo({ top: 0, behavior: "smooth" }); });
  window.addEventListener("scroll", onScroll, { passive: true }); onScroll();

  /* ---------- Mobile menu ---------- */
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
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && nav.classList.contains("open")) { nav.classList.remove("open"); toggle.setAttribute("aria-expanded", "false"); toggle.focus(); }
    });
  }

  /* ---------- Hero slider ---------- */
  var slider = document.querySelector("[data-slider]");
  if (slider) {
    var slides = slider.querySelectorAll(".slide");
    var dots = slider.querySelectorAll(".slider-dots button");
    var current = 0, timer = null, DELAY = 6500;
    var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    function show(i) {
      current = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) {
        var on = n === current;
        s.classList.toggle("active", on);
        s.setAttribute("aria-hidden", on ? "false" : "true");
        s.querySelectorAll("a,button").forEach(function (el) { el.tabIndex = on ? 0 : -1; });
      });
      dots.forEach(function (d, n) { d.setAttribute("aria-current", n === current ? "true" : "false"); });
    }
    function play() { if (reduce) return; stop(); timer = setInterval(function () { show(current + 1); }, DELAY); }
    function stop() { if (timer) clearInterval(timer); timer = null; }
    slider.querySelector(".slider-arrow.next").addEventListener("click", function () { show(current + 1); play(); });
    slider.querySelector(".slider-arrow.prev").addEventListener("click", function () { show(current - 1); play(); });
    dots.forEach(function (d, n) { d.addEventListener("click", function () { show(n); play(); }); });
    slider.addEventListener("mouseenter", stop);
    slider.addEventListener("mouseleave", play);
    slider.addEventListener("focusin", stop);
    // swipe on touch screens (direction respects RTL)
    var x0 = null;
    slider.addEventListener("touchstart", function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    slider.addEventListener("touchend", function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) < 40) return;
      var forward = isAr ? dx > 0 : dx < 0;
      show(current + (forward ? 1 : -1)); play();
    });
    document.addEventListener("visibilitychange", function () { document.hidden ? stop() : play(); });
    show(0); play();
  }

  /* ---------- Reveal on scroll ---------- */
  var reveals = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); } });
    }, { rootMargin: "0px 0px -8% 0px" });
    reveals.forEach(function (el) { io.observe(el); });
  } else { reveals.forEach(function (el) { el.classList.add("in"); }); }

  /* ---------- Map: load Google Maps only when asked (privacy + speed) ---------- */
  var mapBtn = document.querySelector("[data-map]");
  if (mapBtn) {
    mapBtn.addEventListener("click", function () {
      var f = document.createElement("iframe");
      f.src = "https://www.google.com/maps?q=" + encodeURIComponent(mapBtn.getAttribute("data-map")) + "&output=embed&hl=" + (isAr ? "ar" : "en");
      f.title = mapBtn.getAttribute("data-title") || "Map";
      f.loading = "lazy";
      f.referrerPolicy = "no-referrer-when-downgrade";
      mapBtn.replaceWith(f);
      track("map_open");
    });
  }

  /* ---------- Consent + Google Analytics 4 (Consent Mode v2) ---------- */
  var CONSENT_KEY = "moyasys_consent";
  var bar = document.querySelector(".consent-bar");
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
  var c = getConsent();
  if (c === "granted") loadGA();
  else if (c === null && bar) bar.classList.add("show");
  document.querySelectorAll("[data-consent]").forEach(function (b) {
    b.addEventListener("click", function () {
      var v = b.getAttribute("data-consent");
      setConsent(v);
      if (bar) bar.classList.remove("show");
      if (v === "granted") loadGA();
    });
  });
  document.querySelectorAll("[data-open-consent]").forEach(function (b) {
    b.addEventListener("click", function () { if (bar) bar.classList.add("show"); });
  });

  /* Conversion events */
  document.addEventListener("click", function (e) {
    var a = e.target.closest("a"); if (!a) return;
    var h = a.getAttribute("href") || "";
    if (h.indexOf("wa.me") !== -1) track("whatsapp_click");
    else if (h.indexOf("tel:") === 0) track("phone_click");
    else if (h.indexOf("mailto:") === 0) track("email_click");
    else if (a.classList.contains("lang-switch")) {
      track("language_switch");
      try { localStorage.setItem("moyasys_lang", a.getAttribute("hreflang")); } catch (x) {}
    }
  });

  /* ---------- Contact form ---------- */
  var form = document.getElementById("inquiry-form");
  if (!form) return;
  var T = {
    en: {
      required: "This field is required.", email: "Please enter a valid email address.",
      phone: "Please enter a valid phone number, including country code.", consent: "Please agree so we can reply to you.",
      captcha: "Please complete the security check.", sending: "Sending…",
      ok: "Thank you. Your inquiry has been received and our engineering team will contact you within one business day.",
      fail: "Sorry, something went wrong. Please try again, or contact us on WhatsApp.",
      preview: "Preview mode: the form works once the site is on the live server. Your entry was not sent."
    },
    ar: {
      required: "هذا الحقل مطلوب.", email: "يرجى إدخال بريد إلكتروني صحيح.",
      phone: "يرجى إدخال رقم هاتف صحيح مع رمز الدولة.", consent: "يرجى الموافقة حتى نتمكن من الرد عليك.",
      captcha: "يرجى إكمال التحقق الأمني.", sending: "جارٍ الإرسال…",
      ok: "شكرًا لك. تم استلام استفسارك، وسيتواصل معك فريقنا الهندسي خلال يوم عمل واحد.",
      fail: "عذرًا، حدث خطأ. يرجى المحاولة مرة أخرى أو التواصل معنا عبر واتساب.",
      preview: "وضع المعاينة: يعمل النموذج بعد رفع الموقع على الخادم. لم يتم إرسال بياناتك."
    }
  }[isAr ? "ar" : "en"];

  // Pre-select inquiry type from ?type=expert|quote|general|partner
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
  var formLoadedAt = (window.performance && performance.now) ? performance.now() : Date.now();
  function elapsedMs() {
    var now = (window.performance && performance.now) ? performance.now() : Date.now();
    return String(Math.max(1, Math.round(now - formLoadedAt)));
  }

  // Cloudflare Turnstile (loaded only when a site key is configured)
  var tsKey = SITE.turnstile;
  if (tsKey && tsKey.indexOf("XXXX") === -1) {
    var holder = form.querySelector(".cf-turnstile");
    if (holder) {
      holder.setAttribute("data-sitekey", tsKey);
      holder.setAttribute("data-language", isAr ? "ar" : "en");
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
  var btnLabel = btn.innerHTML;
  function showStatus(kind, msg) { status.className = "form-status " + kind; status.textContent = msg; status.focus(); }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    status.className = "form-status";
    if (!validate()) return;
    if (location.protocol === "file:") { showStatus("fail", T.preview); return; }
    form.querySelector('[name="ts"]').value = elapsedMs();
    btn.disabled = true; btn.textContent = T.sending;
    fetch(form.action, { method: "POST", body: new FormData(form), headers: { "Accept": "application/json" } })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .then(function (res) {
        if (res && res.ok) {
          showStatus("ok", T.ok);
          track("generate_lead", { form: "inquiry", inquiry_type: typeSel ? typeSel.value : "" });
          form.reset();
          formLoadedAt = (window.performance && performance.now) ? performance.now() : Date.now();
        } else {
          if (res && res.field) {
            var f = form.querySelector('[name="' + res.field + '"]');
            if (f) setErr(f, res.field === "captcha" ? T.captcha : (T[res.code] || T.required));
          }
          showStatus("fail", res && res.code === "captcha" ? T.captcha : T.fail);
        }
        if (window.turnstile) try { window.turnstile.reset(); } catch (x) {}
      })
      .catch(function () { showStatus("fail", T.fail); })
      .then(function () { btn.disabled = false; btn.innerHTML = btnLabel; });
  });
})();
