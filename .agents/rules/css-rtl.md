---
trigger: glob
globs: wp-theme/moyasys/assets/css/**/*.css, wp-theme/moyasys/**/*.php
description: Styling and markup rules for the bilingual (LTR/RTL) Moyasys theme
---

# CSS and layout rules

- Use CSS logical properties only: `margin-inline-*`, `padding-inline-*`, `inset-inline-*`, `border-inline-*`, `text-align:start|end`. Never `left`/`right`/`margin-left`/`padding-right`/`text-align:left` for layout.
- Anything directional (arrows, chevrons, gradients, slide animations) needs an `html[dir="rtl"]` variant.
- Use the `:root` tokens in `assets/css/main.css`; do not add new hex colours unless the user asks for a new colour.
- Arabic headings: weight 700, line-height ≥ 1.4, no `letter-spacing` (reset under `html[lang="ar"]`).
- Phone numbers, emails and the brand name inside Arabic text get `class="ltr"`.
- Every new grid must collapse at 980px, 640px and 480px with no horizontal scroll at 390px wide.
- No visible text in templates: output fields (`moy_field`, `moy_post_field`) or labels (`moy_t`).
- After changes, bump `MOY_VERSION` + `Version` in style.css, run `python wp-theme/tools/check_wp.py …`, inspect `desktop_ar_*.png` and `mobile_ar_*.png`.
