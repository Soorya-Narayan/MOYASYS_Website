"""ONE-TIME migration script, already run. Re-running OVERWRITES inc/strings.php and
inc/default-content.json; only do it deliberately with --force.

Exports the Phase 1 content (tools/content.py) into the WordPress theme:
   inc/strings.php            interface labels (EN/AR), maintained in code
   inc/default-content.json   editable content used by the one-click installer"""
import json, os, sys
if "--force" not in sys.argv:
    sys.exit("Refusing to overwrite theme files. Edit inc/strings.php and inc/default-content.json directly, or pass --force.")
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, "..", "..", "static-prototype", "tools"))
from content import SITE, T, SOLUTION_KEYS, INDUSTRY_KEYS

THEME = os.path.join(HERE, "..", "moyasys")
UI = ["skip", "menu", "other_label", "other_label_aria", "quote_btn", "wa_float", "slider_label", "prev", "next", "goto",
      "tech_h", "markets_h", "sol_link", "crumb_home", "lbl_address", "lbl_phone", "lbl_chat", "lbl_email", "lbl_hours",
      "lbl_location", "lbl_region", "map_btn", "map_note", "f_type", "types", "f_name", "ph_name", "f_company", "ph_company",
      "f_email", "ph_email", "f_phone", "ph_phone", "f_country", "countries", "f_area", "area_ph", "areas_other", "f_msg", "ph_msg",
      "consent", "privacy_link", "privacy_text", "submit", "form_note", "required", "rights", "cookie_settings", "credit",
      "consent_text", "accept", "reject", "nf_title", "nf_h", "nf_p", "nf_btn", "to_top", "explore", "connect", "cta_wa",
      "cta_primary"]

def php(v, ind=2):
    p = "\t" * ind
    if isinstance(v, str):
        return "'" + v.replace("\\", "\\\\").replace("'", "\\'") + "'"
    if isinstance(v, (list, tuple)):
        if all(isinstance(x, (list, tuple)) and len(x) == 2 for x in v):  # pairs -> assoc
            return "array(\n" + "".join(f"{p}\t{php(a)} => {php(b)},\n" for a, b in v) + p + ")"
        return "array(" + ", ".join(php(x) for x in v) + ")"
    raise TypeError(v)

out = ["<?php\n/**\n * Interface labels in English and Arabic (buttons, form labels, messages).\n"
       " * Generated from the Phase 1 content; edit here directly from now on.\n * Editable marketing text lives in the page fields, not here.\n */\n\n"
       "defined( 'ABSPATH' ) || exit;\n\nfunction moy_strings() {\n\treturn array(\n"]
for lang in ("en", "ar"):
    t = T[lang]
    out.append(f"\t\t'{lang}' => array(\n")
    for k in UI:
        out.append(f"\t\t\t'{k}' => {php(t[k], 3)},\n")
    navl = {key: label for key, label, _ in t["nav"]}
    for key in ("home", "about", "solutions", "industries", "contact"):
        out.append(f"\t\t\t'nav_{key}' => {php(navl[key])},\n")
    out.append("\t\t),\n")
out.append("\t);\n}\n")
open(os.path.join(THEME, "inc", "strings.php"), "w", encoding="utf-8").write("".join(out))

# ---------------- editable content ----------------
def bi(key, i=None, sub=None):
    vals = {}
    for lang in ("en", "ar"):
        v = T[lang][key]
        if i is not None: v = v[i]
        if sub is not None: v = v[sub]
        vals[lang] = v
    return vals

front = {}
def put(name, vals):
    for lang, v in vals.items():
        front[f"{name}.{lang}"] = v
for i in range(4):
    for f in ("eyebrow", "title", "text"):
        put(f"hero.{i}.{f}", bi("slides", i, f))
    for b, key in (("btn1", "primary"), ("btn2", "secondary")):
        put(f"hero.{i}.{b}_label", {l: T[l]["slides"][i][key][0] for l in ("en", "ar")})
        front[f"hero.{i}.{b}_link"] = T["en"]["slides"][i][key][1]
put("about.kicker", bi("about_kicker")); put("about.title", bi("about_h2"))
put("about.text", {l: "\n\n".join(T[l]["about_p"]) for l in ("en", "ar")})
for i in range(4):
    put(f"stats.{i}.title", bi("stats", i, 0)); put(f"stats.{i}.text", bi("stats", i, 1))
put("sol.kicker", bi("sol_kicker")); put("sol.title", bi("sol_title2")); put("sol.lead", bi("sol_lead"))
put("ind.kicker", bi("ind_kicker")); put("ind.title", bi("ind_title")); put("ind.lead", bi("ind_lead"))
put("why.kicker", bi("why_kicker")); put("why.title", bi("why_h")); put("why.text", bi("why_p"))
for i in range(5):
    put(f"why_items.{i}.title", bi("why", i, 0)); put(f"why_items.{i}.text", bi("why", i, 1))
put("cta.title", bi("cta_h2")); put("cta.text", bi("cta_p"))
put("seo.title", bi("home_title")); put("seo.description", bi("home_desc"))

contact = {}
for name, key in (("hero.title", "contact_h1"), ("hero.sub", "contact_sub"), ("intro.kicker", "contact_kicker"),
                  ("intro.title", "cta_h2"), ("intro.text", "contact_intro"), ("form.title", "form_h"), ("form.text", "form_p"),
                  ("seo.title", "contact_title"), ("seo.description", "contact_desc")):
    for l in ("en", "ar"):
        contact[f"{name}.{l}"] = T[l][key]

solutions = []
for n, k in enumerate(SOLUTION_KEYS):
    solutions.append({"slug": k, "order": n, "art": k,
        "title": {l: T[l]["solutions"][k][0] for l in ("en", "ar")},
        "desc": {l: T[l]["solutions"][k][1] for l in ("en", "ar")},
        "tech": {l: T[l]["sol_detail"][k][0] for l in ("en", "ar")},
        "markets": {l: T[l]["sol_detail"][k][1] for l in ("en", "ar")}})
industries = []
for n, (k, art) in enumerate(INDUSTRY_KEYS):
    industries.append({"slug": k, "order": n, "art": art,
        "title": {l: T[l]["industries"][k][0] for l in ("en", "ar")},
        "desc": {l: T[l]["industries"][k][1] for l in ("en", "ar")}})

settings = {
    "phone_display": SITE["phone_display"], "phone_tel": SITE["phone_tel"], "whatsapp": SITE["whatsapp"],
    "email": SITE["email"], "map_query": SITE["map_query"],
    "recipient_expert": SITE["email"], "recipient_quote": SITE["email"], "recipient_general": SITE["email"], "recipient_partner": SITE["email"],
    "from_email": "no-reply@moyasys.com", "from_name": "Moyasys Controls Website", "auto_reply": "1",
}
for l in ("en", "ar"):
    t = T[l]
    settings[f"address.{l}"] = "\n".join(t["address"])
    settings[f"hours.{l}"] = t["hours"]
    settings[f"location.{l}"] = t["location"]
    settings[f"region.{l}"] = t["region"]
    settings[f"footer_about.{l}"] = t["footer_about"]
    settings[f"wa_text.{l}"] = t["wa_text"]

data = {"front": front, "contact": contact, "solutions": solutions, "industries": industries, "settings": settings}
json.dump(data, open(os.path.join(THEME, "inc", "default-content.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("front fields", len(front), "contact", len(contact), "solutions", len(solutions), "industries", len(industries))
