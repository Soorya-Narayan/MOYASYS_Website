"""SVG artwork for Moyasys Controls Phase 1 (logo, seal, hero and card illustrations).
These are brand-safe placeholders until real project photos are supplied:
drop a photo at assets/img/photos/<name>.jpg and rebuild, and it replaces the art."""
import math

NAVY9, NAVY8, NAVY7 = "#0d2540", "#143354", "#1d4570"
SKY = "#8fc4f5"


def gear_path(cx, cy, r_out, r_in, teeth, hole):
    pts = []
    n = teeth * 4
    for i in range(n):
        a = 2 * math.pi * i / n - math.pi / 2
        r = r_out if (i % 4) in (1, 2) else r_in
        pts.append(f"{cx + r * math.cos(a):.2f},{cy + r * math.sin(a):.2f}")
    outer = "M" + " L".join(pts) + " Z"
    inner = (f"M{cx + hole},{cy} A{hole},{hole} 0 1 0 {cx - hole},{cy} "
             f"A{hole},{hole} 0 1 0 {cx + hole},{cy} Z")
    return outer + " " + inner


def logo_mark(size=40, color=NAVY8, accent="#2463a6"):
    g = gear_path(20, 20, 18.5, 14.5, 10, 7.2)
    return (f'<svg viewBox="0 0 40 40" width="{size}" height="{size}" aria-hidden="true" focusable="false">'
            f'<path fill="{color}" fill-rule="evenodd" d="{g}"/>'
            f'<circle cx="20" cy="20" r="4.2" fill="{accent}"/>'
            f'<path d="M20 9.5v5M20 25.5v5M9.5 20h5M25.5 20h5" stroke="{color}" stroke-width="2.2" stroke-linecap="round"/></svg>')


def seal(text="MOYASYS CONTROLS • ENGINEERING EXCELLENCE • "):
    g = gear_path(70, 70, 30, 24, 10, 11)
    chars = []
    n = len(text)
    for i, ch in enumerate(text):
        a = 360 * i / n
        chars.append(f'<text x="70" y="17" transform="rotate({a:.2f} 70 70)" text-anchor="middle" '
                     f'font-family="Inter,Arial" font-size="9.5" font-weight="700" fill="#1d4570">{ch}</text>')
    return ('<svg class="about-badge" viewBox="0 0 140 140" role="img" aria-label="Moyasys Controls seal">'
            '<circle cx="70" cy="70" r="68" fill="#eaf2fb"/><circle cx="70" cy="70" r="62" fill="none" stroke="#1d4570" stroke-width="1.5"/>'
            '<circle cx="70" cy="70" r="46" fill="none" stroke="#1d4570" stroke-width="1.2" stroke-dasharray="2 3"/>'
            + "".join(chars) +
            f'<path fill="#1d4570" fill-rule="evenodd" d="{g}"/><circle cx="70" cy="70" r="5" fill="#2463a6"/></svg>')


# ---------------------------------------------------------------- hero art
def _grid_floor(w, h, horizon, color, op):
    out = []
    vx = w / 2
    for i in range(-14, 15):
        x = vx + i * 140
        out.append(f'<line x1="{vx + i * 18:.0f}" y1="{horizon}" x2="{x:.0f}" y2="{h}" stroke="{color}" stroke-opacity="{op}"/>')
    y, step = horizon, 6
    while y < h:
        out.append(f'<line x1="0" y1="{y:.0f}" x2="{w}" y2="{y:.0f}" stroke="{color}" stroke-opacity="{op}"/>')
        step *= 1.35
        y += step
    return "".join(out)


def _cabinet(x, y, w, h, s="#6fa8dc"):
    o = [f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="4" fill="#12304f" stroke="{s}" stroke-opacity=".55"/>']
    half = w / 2
    o.append(f'<line x1="{x + half}" y1="{y}" x2="{x + half}" y2="{y + h}" stroke="{s}" stroke-opacity=".35"/>')
    o.append(f'<rect x="{x + 14}" y="{y + 22}" width="{half - 28}" height="{h * .22:.0f}" rx="3" fill="#1d5590" fill-opacity=".55"/>')
    for r in range(5):
        for c in range(3):
            col = ["#e05252", "#f2c94c", "#4cd18a"][(r + c) % 3]
            o.append(f'<circle cx="{x + 22 + c * 16}" cy="{y + h * .38 + r * 16:.0f}" r="3.2" fill="{col}" fill-opacity=".8"/>')
    for r in range(8):
        o.append(f'<line x1="{x + half + 10}" y1="{y + 20 + r * h * .1:.0f}" x2="{x + w - 10}" y2="{y + 20 + r * h * .1:.0f}" stroke="{s}" stroke-opacity=".35" stroke-width="3"/>')
    return "".join(o)


def _screen(x, y, w, h, seed):
    o = [f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="5" fill="#0b2136" stroke="#6fa8dc" stroke-opacity=".6"/>']
    pts = []
    for i in range(12):
        px = x + 10 + i * (w - 20) / 11
        py = y + h * .65 - (math.sin(i * .9 + seed) * .22 + .12 * math.cos(i * 1.7 + seed)) * h
        pts.append(f"{px:.0f},{py:.0f}")
    o.append(f'<polyline points="{" ".join(pts)}" fill="none" stroke="#5ec2ff" stroke-width="2.2"/>')
    for i in range(5):
        bh = (math.sin(i + seed) * .5 + .7) * h * .18
        o.append(f'<rect x="{x + 12 + i * 14}" y="{y + h - 10 - bh:.0f}" width="8" height="{bh:.0f}" fill="#4cd18a" fill-opacity=".7"/>')
    o.append(f'<circle cx="{x + w - 26}" cy="{y + 24}" r="13" fill="none" stroke="#f2c94c" stroke-width="4" stroke-dasharray="{50 + seed * 8:.0f} 100"/>')
    return "".join(o)


def hero_art(variant):
    w, h = 1600, 720
    themes = {
        1: ("#0f2c4a", "#071526"),
        2: ("#0c3443", "#061a24"),
        3: ("#1a2e52", "#0a1428"),
        4: ("#0d3550", "#061827"),
    }
    a, b = themes[variant]
    o = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" preserveAspectRatio="xMidYMid slice">',
         f'<defs><radialGradient id="g" cx="50%" cy="38%" r="75%"><stop offset="0" stop-color="{a}"/><stop offset="1" stop-color="{b}"/></radialGradient>'
         '<linearGradient id="fade" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".35"/></linearGradient></defs>',
         f'<rect width="{w}" height="{h}" fill="url(#g)"/>',
         _grid_floor(w, h, 470, SKY, .10)]
    if variant == 1:  # control room
        o += [_cabinet(60, 150, 190, 330), _cabinet(270, 170, 170, 310), _cabinet(1380, 160, 180, 320)]
        o += [_screen(1040, 140, 150, 100, 1), _screen(1205, 140, 150, 100, 2), _screen(1040, 255, 150, 100, 3), _screen(1205, 255, 150, 100, 4)]
        o.append('<rect x="1020" y="380" width="360" height="26" rx="4" fill="#12304f" stroke="#6fa8dc" stroke-opacity=".5"/>')
    elif variant == 2:  # water
        for i in range(6):
            yy = 470 + i * 38
            d = " ".join(f"{'M' if k == 0 else 'L'}{k * 40},{yy + 10 * math.sin(k * .5 + i):.0f}" for k in range(42))
            o.append(f'<path d="{d}" fill="none" stroke="#5ec2ff" stroke-opacity="{.45 - i * .06:.2f}" stroke-width="2"/>')
        for x0 in (120, 1330):
            o.append(f'<rect x="{x0}" y="250" width="150" height="230" rx="12" fill="#12304f" stroke="#6fa8dc" stroke-opacity=".5"/>')
            o.append(f'<rect x="{x0 + 12}" y="330" width="126" height="138" rx="6" fill="#2a8fd6" fill-opacity=".35"/>')
            o.append(f'<path d="M{x0 + 150} 300 h90 v-60" fill="none" stroke="#6fa8dc" stroke-opacity=".5" stroke-width="8"/>')
        o.append('<path d="M800 150 C 770 200 745 230 745 262 a55 55 0 0 0 110 0 c0 -32 -25 -62 -55 -112z" fill="#5ec2ff" fill-opacity=".12" stroke="#5ec2ff" stroke-opacity=".35" stroke-width="2"/>')
    elif variant == 3:  # automation / PLC
        for i in range(4):
            o.append(_cabinet(80 + i * 150, 170 + (i % 2) * 15, 130, 300))
        o += [_screen(1060, 170, 200, 130, 5), _screen(1280, 170, 200, 130, 6)]
        for i in range(10):
            o.append(f'<rect x="{1070 + i * 40}" y="330" width="30" height="80" rx="3" fill="#163a5f" stroke="#6fa8dc" stroke-opacity=".5"/>')
            o.append(f'<circle cx="{1085 + i * 40}" cy="348" r="3" fill="#4cd18a"/>')
    else:  # marine / flow
        for i in range(7):
            yy = 450 + i * 36
            d = " ".join(f"{'M' if k == 0 else 'L'}{k * 40},{yy + 14 * math.sin(k * .35 + i * .8):.0f}" for k in range(42))
            o.append(f'<path d="{d}" fill="none" stroke="#5ec2ff" stroke-opacity="{.5 - i * .06:.2f}" stroke-width="2"/>')
        for tx in (1180, 1330, 1460):
            o.append(f'<line x1="{tx}" y1="460" x2="{tx}" y2="190" stroke="#cfe3f6" stroke-opacity=".55" stroke-width="5"/>')
            for ang in (0, 120, 240):
                r = math.radians(ang - 90)
                o.append(f'<line x1="{tx}" y1="190" x2="{tx + 80 * math.cos(r):.0f}" y2="{190 + 80 * math.sin(r):.0f}" stroke="#cfe3f6" stroke-opacity=".55" stroke-width="4" stroke-linecap="round"/>')
        o.append('<path d="M180 470 l40 -120 l40 120z" fill="#f2c94c" fill-opacity=".55"/><line x1="220" y1="350" x2="220" y2="300" stroke="#cfe3f6" stroke-opacity=".6" stroke-width="3"/>')
    for i in range(36):
        x = (i * 397) % w
        y = (i * 211) % 420 + 30
        o.append(f'<circle cx="{x}" cy="{y}" r="{1 + (i % 3) * .6:.1f}" fill="#9fd0ff" fill-opacity=".35"/>')
    o.append(f'<rect width="{w}" height="{h}" fill="url(#fade)"/></svg>')
    return "".join(o)


# ---------------------------------------------------------------- card art
CARD_THEMES = {
    "water": ("#1b6fae", "#0e3d66"),
    "flow": ("#16808a", "#0b4650"),
    "marine": ("#2459a3", "#13305e"),
    "industrial": ("#4a5c74", "#243244"),
    "control": ("#1f4f86", "#102a4a"),
    "environmental": ("#2e7d5b", "#164433"),
}


def card_art(key):
    a, b = CARD_THEMES[key]
    w, h = 640, 400
    o = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" preserveAspectRatio="xMidYMid slice">',
         f'<defs><linearGradient id="c" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{a}"/><stop offset="1" stop-color="{b}"/></linearGradient></defs>',
         f'<rect width="{w}" height="{h}" fill="url(#c)"/>']
    for i in range(0, w, 32):
        o.append(f'<line x1="{i}" y1="0" x2="{i}" y2="{h}" stroke="#fff" stroke-opacity=".05"/>')
    for i in range(0, h, 32):
        o.append(f'<line x1="0" y1="{i}" x2="{w}" y2="{i}" stroke="#fff" stroke-opacity=".05"/>')
    S = 'fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"'
    F = 'fill="#fff" fill-opacity=".14"'
    if key == "water":
        o += [f'<rect x="120" y="140" width="110" height="170" rx="14" {F}/><rect x="120" y="140" width="110" height="170" rx="14" {S}/>',
              f'<rect x="410" y="140" width="110" height="170" rx="14" {F}/><rect x="410" y="140" width="110" height="170" rx="14" {S}/>',
              f'<path d="M230 200 h180 M230 260 h180" {S}/><circle cx="320" cy="200" r="16" {S}/>',
              f'<path d="M320 70 c-14 22 -28 38 -28 54 a28 28 0 0 0 56 0 c0 -16 -14 -32 -28 -54z" {S}/>',
              '<path d="M120 250 q27 -12 55 0 t55 0 v60 h-110z M410 250 q27 -12 55 0 t55 0 v60 h-110z" fill="#7fd0ff" fill-opacity=".45"/>']
    elif key == "flow":
        o += [f'<path d="M60 300 L220 160 L420 160 L580 300" {S}/>',
              f'<path d="M220 160 v-40 h200 v40" {S}/>',
              *[f'<path d="M{60 + i * 6} {320 + i * 18} q40 -14 80 0 t80 0 t80 0 t80 0 t80 0 t80 0" {S} stroke-opacity="{.9 - i * .25:.2f}"/>' for i in range(3)],
              f'<circle cx="320" cy="250" r="44" {S}/><path d="M320 250 l26 -20" {S}/>']
    elif key == "marine":
        o += [*[f'<path d="M0 {270 + i * 26} q40 -16 80 0 t80 0 t80 0 t80 0 t80 0 t80 0 t80 0 t80 0" {S} stroke-opacity="{.95 - i * .25:.2f}"/>' for i in range(4)],
              f'<path d="M300 268 l20 -110 l20 110z" {F}/><path d="M300 268 l20 -110 l20 110z" {S}/>',
              f'<path d="M320 158 v-36" {S}/><circle cx="320" cy="112" r="10" {S}/>',
              f'<path d="M470 260 v-150" {S}/>' + "".join(
                  f'<path d="M470 110 l{55 * math.cos(math.radians(t)):.0f} {55 * math.sin(math.radians(t)):.0f}" {S}/>' for t in (-90, 30, 150))]
    elif key == "industrial":
        o += [f'<path d="M90 320 V200 l90 50 V200 l90 50 V200 l90 50 V140 h40 v-50 h40 v230z" {F}/>',
              f'<path d="M90 320 V200 l90 50 V200 l90 50 V200 l90 50 V140 h40 v-50 h40 v230z" {S}/>',
              f'<path d="M60 320 h520" {S}/>',
              f'<path fill="#fff" fill-opacity=".9" fill-rule="evenodd" d="{gear_path(510, 190, 52, 40, 9, 18)}"/>']
    elif key == "control":
        o += [f'<rect x="110" y="80" width="200" height="250" rx="10" {F}/><rect x="110" y="80" width="200" height="250" rx="10" {S}/>',
              f'<rect x="135" y="110" width="150" height="70" rx="6" {S}/>',
              *[f'<circle cx="{150 + c * 40}" cy="{220 + r * 36}" r="9" {S}/>' for r in range(3) for c in range(4)],
              f'<rect x="360" y="120" width="200" height="140" rx="8" {S}/>',
              *[f'<path d="M{380 + i * 36} 140 v100" {S} stroke-opacity=".6"/>' for i in range(5)],
              f'<path d="M310 200 h50" {S}/>']
    else:  # environmental
        o += [f'<path d="M0 330 L150 180 L250 270 L360 140 L520 300 L640 220 V400 H0z" {F}/>',
              f'<path d="M0 330 L150 180 L250 270 L360 140 L520 300 L640 220" {S}/>',
              f'<path d="M470 330 V120 M440 140 h60 M450 175 h40" {S}/>',
              f'<circle cx="470" cy="100" r="16" {S}/>',
              f'<path d="M150 90 c60 0 90 40 90 90 c-60 0 -90 -40 -90 -90z M150 90 l70 70" {S}/>']
    o.append('</svg>')
    return "".join(o)


def page_hero_art():
    return hero_art(1)
