"""Build the topic blueprint page.   usage: python -I -X utf8 tools/build_blueprint.py

Reads: bdmo-topic-map.html (topics, subtopics), tools/blueprint/{data.py,page.html}, tools/course (worked examples
and the mock papers to keep out), bdmo-questions.json, topic-stats.json, Logo/logo.png.
Writes ../bdmo-blueprint.html.  Stops if a topic is missing, comes before something it needs, or lacks a picture."""
import base64
import collections
import io
import json
import os
import re
import sys

TOOLS = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(TOOLS)
BOOK = os.path.dirname(ROOT)
sys.dont_write_bytecode = True
sys.path[:0] = [TOOLS, os.path.join(TOOLS, "course"), os.path.join(TOOLS, "blueprint")]
from PIL import Image                                   # noqa: E402
import data as bp                                       # noqa: E402
import junior                                           # noqa: E402
import primary                                          # noqa: E402
from concepts import CONCEPTS                           # noqa: E402
from region_names import BN as REGIONS               # noqa: E402
from topic_stats import load, position_of               # noqa: E402

AREAS = {"ar": "পাটিগণিত", "nt": "সংখ্যাতত্ত্ব", "alg": "বীজগণিত", "geo": "জ্যামিতি", "comb": "গণনা ও সম্ভাবনা",
         "logic": "যুক্তি ও ধাঁধা", "skill": "সমাধান ও পরীক্ষার কৌশল"}
TIER = {"must": "অবশ্যই", "should": "উচিত", "good": "সেরা ফলাফল"}
ROUND = {"selection": "বাছাই", "regional": "আঞ্চলিক", "national": "জাতীয়", "divisional": "বিভাগীয়"}
WEIGHT = {"selection": 0, "regional": 1, "national": 2}
BN = str.maketrans("0123456789", "০১২৩৪৫৬৭৮৯")
CATS = {"p": ("primary", primary, 3), "j": ("junior", junior, 4)}


def topic_map():
    page = open(os.path.join(BOOK, "bdmo-topic-map.html"), encoding="utf-8").read()
    out = {}
    for key, name in (("p", "P"), ("j", "J")):
        start = page.index(f"var {name}=") + len(f"var {name}=")
        out[key] = json.JSONDecoder().raw_decode(page[start:])[0]
    return out


def hand_written():
    out = {}
    for line in bp.TOPICS.strip().splitlines():
        if not line.strip():
            continue
        parts = line.split("|")
        # "|x - a|" inside a question would split the line; such a line is re-joined here
        if len(parts) > 8:
            extra = len(parts) - 8
            parts = parts[:3] + ["|".join(parts[3:4 + extra])] + parts[4 + extra:]
        assert len(parts) == 8, f"bad line: {line[:40]}"
        tid, art, pre, q1, q2, q3, act, trap = parts
        out[tid] = dict(art=art, pre=pre.split(), ask=[q1, q2, q3], activity=act, trap=trap)
    return out


def figure(path):
    im = Image.open(os.path.join(ROOT, path)).convert("RGBA")
    flat = Image.new("RGB", im.size, "white")
    flat.paste(im, mask=im.split()[3])
    flat.thumbnail((460, 460))
    buf = io.BytesIO()
    flat.quantize(64).save(buf, "PNG", optimize=True)
    return "data:image/png;base64," + base64.b64encode(buf.getvalue()).decode()


def logo():
    im = Image.open(os.path.join(BOOK, "Logo", "logo.png")).convert("RGBA")
    im = im.crop(im.getbbox())
    im.thumbnail((220, 220))
    buf = io.BytesIO()
    im.save(buf, "PNG", optimize=True)
    return "data:image/png;base64," + base64.b64encode(buf.getvalue()).decode()


def region(slug):
    known = {**REGIONS, "online": "অনলাইন", "all": "সব অঞ্চল", "preliminary": "প্রাথমিক বাছাই"}
    return known.get(slug) or ", ".join(known.get(p, p) for p in slug.split("-") if not p.isdigit())


def source(r):
    extra = "" if r["rnd"] == "national" else f" · {region(r['slug'])}"
    return f"BdMO {r['year'].translate(BN)} · {ROUND[r['rnd']]}{extra} · প্রশ্ন {str(r['q']['no']).translate(BN)}"


def main():
    maps, hand = topic_map(), hand_written()
    _, rows, papers = load()
    stats = json.load(open(os.path.join(ROOT, "topic-stats.json"), encoding="utf-8"))["cats"]
    template = open(os.path.join(TOOLS, "blueprint", "page.html"), encoding="utf-8").read()
    pictures = set(re.findall(r"^  (\w+):c=>", template, re.M))
    figures, out, report = {}, {"areas": AREAS}, []
    for key, (cat, module, col) in CATS.items():
        meta = {t[0]: t for t in maps[key]}
        order, stage_of = [], {}
        for i, (_, _, ids) in enumerate(bp.STAGES[key]):
            for tid in ids.split():
                order.append(tid)
                stage_of[tid] = i
        assert sorted(order) == sorted(meta), f"{cat}: stages differ from the topic map: " \
            f"{set(meta) ^ set(order)} {[t for t, c in collections.Counter(order).items() if c > 1]}"
        index = {t: i for i, t in enumerate(order)}
        for tid in order:
            h = hand.get(tid)
            assert h, f"{tid}: no blueprint line"
            assert h["art"] in pictures, f"{tid}: unknown picture {h['art']}"
            late = [p for p in h["pre"] if p not in index or index[p] >= index[tid]]
            assert not late, f"{tid}: needs {late}, which does not come earlier"

        mine = [r for r in rows if r["cat"] == cat]
        held_papers = [s["paper"] for s in module.S if s["kind"] == "mock"] + [module.RESERVE]
        held = {r["g"] for r in mine if (r["year"], r["rnd"], r["slug"]) in held_papers}
        # one printing for each distinct question: checked text first, then the newest
        best = {}
        for r in sorted(mine, key=lambda r: (r["q"]["review"].startswith("auto-extracted, automated"), -int(r["year"]))):
            if r["g"] not in held:
                best.setdefault(r["g"], r)

        lessons = collections.defaultdict(list)
        for s in module.S:
            if s["kind"] != "lesson":
                continue
            ids = []
            for c in s["core"]:
                tid = CONCEPTS[c][col]
                if tid not in ids:
                    ids.append(tid)
            for tid in ids:
                lessons[tid].append({k: s[k] for k in ("title", "hook", "play", "q", "how", "a", "xq", "xa")})

        topics, used = [], set()
        for n, tid in enumerate(order, 1):
            m, h = meta[tid], hand[tid]
            pool = [r for r in best.values() if tid in r["q"]["topics"]]
            total = len(pool)

            def rank(r):
                later = [t for t in r["q"]["topics"] if t in index and index[t] > index[tid]]
                return (bool(later), r["q"]["topics"][0] != tid, r["g"] in used,
                        r["q"]["review"].startswith("auto-extracted, automated"), bool(r["q"]["figures"]), -int(r["year"]))

            def level(r):
                return WEIGHT[r["round"]] + (position_of(r) or 0.5) * 0.99

            chosen = sorted(pool, key=rank)[:14]
            chosen.sort(key=level)
            if len(chosen) > 8:
                # keep the spread: three easiest, three from the middle, two hardest of the preferred pool
                mid = len(chosen) // 2
                chosen = chosen[:3] + chosen[max(3, mid - 1):max(3, mid - 1) + 3] + chosen[-2:]
            size = len(chosen)
            cut = (min(3, size), min(6, size)) if size >= 6 else ((size + 2) // 3, (2 * size + 2) // 3)
            groups = {"base": chosen[:cut[0]], "stretch": chosen[cut[0]:cut[1]], "peak": chosen[cut[1]:]}
            cards = {}
            for name, rs in groups.items():
                cards[name] = []
                for r in rs:
                    used.add(r["g"])
                    q = r["q"]
                    for f in q["figures"]:
                        if f not in figures:
                            figures[f] = figure(f)
                    cards[name].append(dict(id=q["id"], text=" ".join(q["text_bn"].split()), src=source(r),
                                            figs=q["figures"], raw=q["review"].startswith("auto-extracted, automated"),
                                            later=[t for t in q["topics"] if t in index and index[t] > index[tid]]))
            st = stats[cat]["topics"].get(tid)
            topics.append(dict(id=tid, cat=key, n=n, stage=stage_of[tid], area=m[1], tier=m[2], tierBn=TIER[m[2]],
                               cls=m[3], bn=m[4], en=m[5], subs=m[6], examples=m[7],
                               share=round(st["share"] * 100, 1) if st and st["share"] else None,
                               lessons=lessons.get(tid, []), q=cards, total=total, **h))
        out[key] = dict(stages=[dict(name=a, note=b) for a, b, _ in bp.STAGES[key]], topics=topics)
        shown = sum(len(v) for t in topics for v in t["q"].values())
        report.append(f"{cat}: {len(topics)} topics, {len(bp.STAGES[key])} stages, "
                      f"{sum(len(t['subs']) for t in topics)} subtopics, {sum(len(t['lessons']) for t in topics)} worked "
                      f"examples, {shown} past questions; no past question: "
                      f"{[t['id'] for t in topics if not t['total']]}")
    out["figures"] = figures
    blob = json.dumps(out, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")
    page = template.replace("__LOGO__", logo()).replace("__DATA__", blob)
    target = os.path.join(BOOK, "bdmo-blueprint.html")
    open(target, "w", encoding="utf-8").write(page)
    print("\n".join(report))
    print(f"figures embedded: {len(figures)} | wrote {target} ({os.path.getsize(target) // 1024} KB)")


if __name__ == "__main__":
    main()
