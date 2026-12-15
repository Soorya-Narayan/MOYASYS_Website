---
trigger: glob
globs: site/assets/css/**/*.css, tools/build_site.py, tools/art.py
description: Styling rules for the bilingual (LTR/RTL) Moyasys site
---

# CSS and layout rules

- Use CSS logical properties only: `margin-inline-*`, `padding-inline-*`, `inset-inline-*`, `border-inline-*`, `text-align:start|end`. Never `left`/`right`/`margin-left`/`padding-right`/`text-align:left` for layout.
- Anything directional (arrows, chevrons, gradients, slide animations) needs an `html[dir="rtl"]` variant.
- Use the `:root` tokens (`--navy`, `--ink`, `--text`, `--blue`, `--blue-2`, `--link`, `--tint`, `--line`, `--line-2`); do not add new hex colours unless the user asks for a new colour.
- Arabic headings use weight 700 and line-height ≥ 1.4; never use `letter-spacing` on Arabic text (reset it under `html[lang="ar"]`).
- Mobile first in practice: every new grid must collapse cleanly at 980px, 640px and 480px with no horizontal scroll at 390px wide.
- Keep animations subtle and disabled under `prefers-reduced-motion`.
- After CSS changes, bump `VER` in `tools/build_site.py`, rebuild, and run `python tools/check_site.py`; inspect both `desktop_ar_*.png` and `mobile_ar_*.png`.
