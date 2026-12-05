"""Merge one year's extraction + hand corrections + topic tags into bdmo-questions.json.

usage: python -I -X utf8 build_db.py <year> [<year> ...]
reads  tools/raw_<year>.json, tools/overrides_<year>.json (optional), tools/topics_<year>.txt (optional)
writes bdmo-questions.json (other years already in the file are kept)

overrides_<year>.json:
  "all": [[find, replace], ...]              applied to every Bangla and English text
  "set": {"cat|round|set|no": {"text_bn", "text_en", "note", "drop_figures", "drop"}}
  "cat|set|no": {"bn": [[find, replace]], "en": [...], "split_en_at": "..."}      (2026 form)
  a "set" key may also be "cat|set|no" (matches every round)
"""
import difflib
import json
import os
import re
import sys
import unicodedata

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TOOLS = os.path.join(ROOT, "tools")
OUT = os.path.join(ROOT, "bdmo-questions.json")
sys.path.insert(0, TOOLS)
from auto_topics import guess            # noqa: E402
from concepts import CONCEPTS             # noqa: E402
from qa_checks import check              # noqa: E402
from region_names import BN as REGION_BN  # noqa: E402
from years import YEAR_META              # noqa: E402

ROUND_ORDER = ["selection", "regional", "divisional", "national"]
LEFTOVER = re.compile(r"\^\([^()+\-−]*\)|_\([^()+]*\)|[-�]|√ (?!\()|(?:^|\s)[া-্]|্(?![ক-হড়-য়])")
# notation left by the PDF layout that is safe to normalise everywhere
COMMON = [
    (r"\^\((th|st|nd|rd)\)", r"\1"),
    (r"\^\(′\)", "′"),
    (r"(\d(?:th|st|nd|rd))(?=[a-z]{3})", r"\1 "),
    (r"_\(([a-zA-Z0-9])\)", r"_\1"),
    (r"\^\(([a-zA-Z0-9])\)", r"^\1"),
]


def key(p):
    return f"{p['category']}|{p['set_slug']}|{p['no']}"


def qid(p):
    where = "national" if p["round"] == "national" else f"{p['round']}-{p['set_slug']}"
    return f"{p['year']}-{p['category']}-{where}-q{p['no']:02d}"


def load(name, default):
    path = os.path.join(TOOLS, name)
    return json.load(open(path, encoding="utf-8")) if os.path.exists(path) else default


def source_path(year, name):
    """Path of a source paper relative to the database folder."""
    return name if name.startswith("sources/") else f"sources/{year}/{name}"


def build(year):
    raw = load(f"raw_{year}.json", None)
    if raw is None:
        raise SystemExit(f"no raw_{year}.json")
    overrides = load(f"overrides_{year}.json", {})
    topics = {}
    tpath = os.path.join(TOOLS, f"topics_{year}.txt")
    if os.path.exists(tpath):
        for line in open(tpath, encoding="utf-8"):
            line = line.strip()
            if line and not line.startswith("#"):
                c, s, n, *ids = line.split()
                topics[f"{c}|{s}|{n}"] = ids
    meta = YEAR_META[year]
    concept_tags = load("concept_tags.json", {})          # question id -> analysed tags
    compared = set(load("checked.json", {}).get("ids", []))
    used = set()
    per_set = overrides.get("set", {})

    problems = []
    for p in raw["problems"]:
        k = key(p)
        rk = f"{p['category']}|{p['round']}|{p['set_slug']}|{p['no']}"
        p["edited"], p["note"] = False, None
        ov = overrides.get(k)
        if ov:
            used.add(k)
            p["edited"] = True
            if "split_en_at" in ov:
                i = p["text_bn"].index(ov["split_en_at"])
                p["text_en"] = (p["text_bn"][i:].rstrip() + " " + p["text_en"]).strip()
                p["text_bn"] = p["text_bn"][:i].rstrip()
            for lang in ("bn", "en"):
                for find, rep in ov.get(lang, []):
                    if find not in p["text_" + lang]:
                        raise SystemExit(f"override for {k} ({lang}) not found: {find!r}")
                    p["text_" + lang] = p["text_" + lang].replace(find, rep)
        for lang in ("bn", "en"):
            t = p["text_" + lang]
            t = re.sub("[ﬀ-ﬄ]", lambda m: unicodedata.normalize("NFKC", m.group()), t)
            for rx, rep in COMMON:
                t = re.sub(rx, rep, t)
            for find, rep in overrides.get("all", []):
                if find in t:
                    t = t.replace(find, rep)
                    p["edited"] = True
            p["text_" + lang] = t
        for ok in (k, rk):
            s = per_set.get(ok)
            if s is None:
                continue
            used.add(ok)
            if s.get("drop"):
                p["drop"] = True
            for f in ("text_bn", "text_en"):
                if f in s:
                    p[f] = s[f]
                    p["edited"] = True
            p["note"] = s.get("note", p["note"])
            if s.get("drop_figures"):
                p["figures"] = []
                p["edited"] = True
        if p.get("drop"):
            continue
        p["text_bn"] = re.sub(r"\s+", " ", p["text_bn"]).strip()
        p["text_en"] = re.sub(r"\s+", " ", p["text_en"]).strip()
        p["concepts"] = concept_tags.get(qid(p), [])
        if k in topics:
            p["topics"], p["topics_source"] = topics[k], "hand"
        elif p["concepts"]:                          # topic-map ids that the analysed tags stand for
            col = 3 if p["category"] == "primary" else 4
            p["topics"] = list(dict.fromkeys(CONCEPTS[t][col] for t in p["concepts"]))
            p["topics_source"] = "analysed"
        else:
            p["topics"], p["topics_source"] = guess(p["category"], p["text_en"], p["text_bn"]), "auto"
        problems.append(p)
    missing = (set(overrides) - {"_about", "all", "set"} | set(per_set)) - used
    if missing:
        raise SystemExit(f"overrides that matched nothing: {missing}")

    ids = [qid(p) for p in problems]
    dup = {i for i in ids if ids.count(i) > 1}
    if dup:
        raise SystemExit(f"duplicate ids: {sorted(dup)[:8]}")

    # problems that appear (nearly) word for word in another set or category
    def norm(t):
        return re.sub(r"[^a-z0-9]+", " ", t.lower()).strip()

    sig = [(re.sub(r"\s+", "", p["text_bn"]), norm(p["text_en"]), sorted(re.findall(r"\d+", p["text_en"]))) for p in problems]
    for p in problems:
        p["same_as"] = []
    for i, a in enumerate(problems):
        for j in range(i + 1, len(problems)):
            x, y = sig[i], sig[j]
            same = len(x[0]) > 15 and x[0] == y[0] and x[2] == y[2]
            if not same and x[2] == y[2] and x[1] and y[1] and abs(len(x[1]) - len(y[1])) < 0.15 * len(x[1]) + 5:
                m = difflib.SequenceMatcher(None, x[1], y[1], autojunk=False)
                same = m.real_quick_ratio() > 0.9 and m.quick_ratio() > 0.9 and m.ratio() > 0.9
            if same:
                a["same_as"].append(qid(problems[j]))
                problems[j]["same_as"].append(qid(a))

    rounds = [r for r in ROUND_ORDER if any(p["round"] == r for p in problems)]
    year_obj = {"edition": meta.get("edition"), "source": meta["source"], "rounds_included": rounds,
                "rounds_missing": meta.get("rounds_missing", {}), "notes": meta.get("notes", [])}
    warnings, flagged = [], 0
    for p in problems:
        for lang in ("bn", "en"):
            m = LEFTOVER.search(p["text_" + lang])
            if m:
                warnings.append(f"{qid(p)} {lang}: …{p['text_' + lang][max(0, m.start() - 15):m.end() + 15]}…")
        flags = [w for w in check(p) if w not in ("bn-end", "en-end", "stacked")]
        if p["edited"]:
            flags = [w for w in flags if w.startswith("missing") or w == "unmapped-char"]
        flagged += bool(flags)
        review = ("hand-corrected from page image" if p["edited"]
                  else "auto-extracted, read through" if meta.get("read_through")
                  else "compared with page image" if qid(p) in compared else "auto-extracted, automated checks only")
        q = {"id": qid(p), "no": p["no"], "marks": p.get("marks"), "text_bn": p["text_bn"], "text_en": p["text_en"],
             "figures": [f"figures/{year}/{f['file']}" for f in p["figures"]], "answer": p.get("answer"),
             "concepts": p["concepts"], "topics": p["topics"], "topics_source": p["topics_source"], "same_as": p["same_as"],
             "source_file": source_path(year, p.get("source") or meta["source"].get("file")), "source_page": p["page"],
             "review": review, "check_flags": flags}
        if p["note"]:
            q["note"] = p["note"]
        cat = year_obj.setdefault(p["category"], {})
        if p["round"] == "national":
            nat = cat.get("national")
            if nat is None:
                nm = raw.get("national_meta", {}).get(p["category"], {})
                nm = dict(nm, **meta.get("national", {}).get(p["category"], {}))
                nat = cat["national"] = {
                    "date": meta.get("national_date"),
                    "time_minutes": int(nm["hours"] * 60) if nm.get("hours") else None,
                    "total_marks": nm.get("total_marks") or None,
                    "questions": []}
            nat["questions"].append(q)
        else:
            sets = cat.setdefault(p["round"], {})
            s = sets.get(p["set_slug"])
            if s is None:
                known = meta.get("sets", {}).get(p["set_slug"])
                if known:
                    s = dict(known)
                else:
                    regions = [r for r in [p["set_slug"]] if r in REGION_BN]
                    s = {"name_en": p["set_name"], "name_bn": p.get("set_name_bn") or REGION_BN.get(p["set_slug"], p["set_name"]),
                         "regions": regions}
                s.update(date=p.get("date"), questions=[])
                sets[p["set_slug"]] = s
            s["questions"].append(q)
    for c in ("primary", "junior"):
        if c in year_obj:
            year_obj[c] = {r: year_obj[c][r] for r in ROUND_ORDER if r in year_obj[c]}

    db = json.load(open(OUT, encoding="utf-8")) if os.path.exists(OUT) else {}
    db.update({
        "schema_version": "1.1",
        "title": "BdMO question database: Primary & Junior",
        "notes": {
            "structure": "years → <year> → primary|junior → selection|regional|divisional → <set> → questions[] ; national → questions[]",
            "set": "One regional question set can serve several regions on the same day (e.g. khulna-sirajganj); the regions are listed in 'regions'.",
            "math": "Plain Unicode: fractions a/b, powers as n² or a^b, subscripts a_i, roots √b, angles ∠ABC, triangles ΔABC.",
            "figures": "PNG crops at 220 dpi, named <year>_<round>[_<set>]_<category>_qNN_figK.png",
            "concepts": "Question-analysis tags, main idea first (names in tools/concepts.py). Given by reading each question.",
            "topics": "Ids from the Chintor topic map: p01–p58 (Primary), j01–j64 (Junior). topics_source: 'hand', 'analysed' (derived from concepts) or 'auto' (keyword guess).",
            "same_as": "Other problems of the same year with (nearly) the same text.",
            "review": "How far a person has checked the text. check_flags lists what automated checks still doubt.",
            "answer": "Filled only where the source prints it; otherwise null.",
        },
        "generated": "2026-11-30",
    })
    db.setdefault("years", {})[year] = year_obj
    db["years"] = {y: db["years"][y] for y in sorted(db["years"], reverse=True)}
    json.dump(db, open(OUT, "w", encoding="utf-8"), ensure_ascii=False, indent=2)

    cnt = {}
    for p in problems:
        cnt[f"{p['category'][0]}/{p['round']}"] = cnt.get(f"{p['category'][0]}/{p['round']}", 0) + 1
    print(f"{year}: {len(problems)} questions {cnt}, {sum(len(p['figures']) for p in problems)} figures, "
          f"{sum(p['edited'] for p in problems)} hand-corrected, {flagged} with check_flags")
    print("warnings:", len(warnings))
    for w in warnings[:40]:
        print("  ", w)


if __name__ == "__main__":
    for y in sys.argv[1:]:
        build(y)
