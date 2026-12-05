"""Write ../bdmo-questions.html, the filterable question-analysis page that the topic map links to.

usage: python -I -X utf8 build_analysis.py [--publish out.html]
--publish writes a self-contained copy (figures inside the file) that links back to index.html
reads bdmo-questions.json, concepts.py, analysis_template.html and the logo from ../bdmo-topic-map.html
"""
import base64
import json
import os
import re
import sys

import pymupdf

TOOLS = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(TOOLS)                  # bdmo-db
BOOK = os.path.dirname(ROOT)                   # folder that holds the two web pages
sys.path.insert(0, TOOLS)
from concepts import AREAS, CONCEPTS           # noqa: E402
from check_db import walk                      # noqa: E402

ROUNDS = ["selection", "regional", "divisional", "national"]


def wording(q):
    """Two printings count as one question when their English and the maths in their Bangla agree."""
    en = q["text_en"].lower()
    key = re.sub(r"[^a-z0-9=+\-−×<>≤≥²³ⁿ/^√∠]", "", en)
    if len(re.sub(r"[^a-z]", "", en)) < 25:
        key += re.sub(r"\s+", "", q["text_bn"])
    return key, "".join(sorted(re.findall(r"\d", q["text_bn"].translate(str.maketrans("০১২৩৪৫৬৭৮৯", "0123456789")))))


def look(path):
    """A tiny grey thumbnail of a figure, to tell different pictures under the same wording apart."""
    pix = pymupdf.Pixmap(os.path.join(ROOT, path))
    if pix.alpha:
        pix = pymupdf.Pixmap(pix, 0)
    pix = pymupdf.Pixmap(pymupdf.csGRAY, pix)
    w, h = pix.width, pix.height
    cells = []
    for j in range(10):
        for i in range(10):
            xs = range(i * w // 10, max((i + 1) * w // 10, i * w // 10 + 1), max(1, w // 60))
            ys = range(j * h // 10, max((j + 1) * h // 10, j * h // 10 + 1), max(1, h // 60))
            vals = [pix.pixel(min(x, w - 1), min(y, h - 1))[0] for x in xs for y in ys]
            cells.append(sum(vals) / len(vals))
    return cells


def same_picture(a, b):
    return len(a) == len(b) and all(sum(abs(x - y) for x, y in zip(p, r)) / len(p) < 28 for p, r in zip(a, b))


def main(publish=None):
    db = json.load(open(os.path.join(ROOT, "bdmo-questions.json"), encoding="utf-8"))
    years = sorted((int(y) for y in db["years"]), reverse=True)
    topics = list(CONCEPTS)
    topic_at = {t: i for i, t in enumerate(topics)}
    sets, set_at, rows, groups, n_groups = [], {}, [], {}, 0
    ordered = sorted(walk(db), key=lambda r: (-int(r[0]), r[1] != "primary", ROUNDS.index(r[2])))
    for year, cat, rnd, slug, q in ordered:
        key = (year, rnd, slug)
        if key not in set_at:
            if rnd == "national":
                names = ("জাতীয়", "National")
            else:
                st = db["years"][year][cat][rnd][slug]
                names = (st["name_bn"], st["name_en"])
            set_at[key] = len(sets)
            sets.append([int(year), names[0], names[1], ROUNDS.index(rnd)])
        looks = [look(f) for f in q["figures"]]
        found = None
        for other_looks, g in groups.setdefault(wording(q), []):
            # a repeat that lost its picture in print still belongs to the question that has it
            if not looks or not other_looks or same_picture(looks, other_looks):
                found = g
                break
        if found is None:
            found = n_groups
            n_groups += 1
            groups[wording(q)].append((looks, found))
        if not q["concepts"]:
            raise SystemExit(f"{q['id']} has no analysed topics")
        rows.append([found, years.index(int(year)), 0 if cat == "primary" else 1, ROUNDS.index(rnd), set_at[key],
                     q["no"], q.get("marks"), q["text_bn"], q["text_en"],
                     [f[len("figures/"):] for f in q["figures"]], [topic_at[t] for t in q["concepts"]],
                     0 if q["review"].startswith("auto-extracted, automated") else 1, q.get("note", "")])
    data = {"years": years, "base": "bdmo-db/figures/", "total": len(rows), "distinct": n_groups,
            "areas": [[a, bn, en] for a, (bn, en) in AREAS.items()],
            "topics": [[t, CONCEPTS[t][0], CONCEPTS[t][1], CONCEPTS[t][2]] for t in topics],
            "sets": sets, "q": rows}

    if publish:
        data["base"] = ""
        for row in rows:
            row[9] = ["data:image/png;base64," + base64.b64encode(
                open(os.path.join(ROOT, "figures", f), "rb").read()).decode() for f in row[9]]

    topic_map = open(os.path.join(BOOK, "bdmo-topic-map.html"), encoding="utf-8").read()
    sprite = re.search(r'<svg class="sprite".*?</svg>', topic_map, re.S).group()
    icon = re.search(r'<link rel="icon"[^>]*>', topic_map).group()
    page = open(os.path.join(TOOLS, "analysis_template.html"), encoding="utf-8").read()
    for mark, value in (("__FAVICON__", icon), ("__SPRITE__", sprite), ("__MAP__", "index.html" if publish else "bdmo-topic-map.html"),
                        ("__DATA__", json.dumps(data, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/"))):
        page = page.replace(mark, value)
    out = publish or os.path.join(BOOK, "bdmo-questions.html")
    open(out, "w", encoding="utf-8", newline="\n").write(page)
    print(f"wrote {out}: {len(rows)} questions, {n_groups} distinct, {len(sets)} sets, {len(page) / 1e6:.2f} MB")


if __name__ == "__main__":
    main(sys.argv[2] if sys.argv[1:2] == ["--publish"] else None)
