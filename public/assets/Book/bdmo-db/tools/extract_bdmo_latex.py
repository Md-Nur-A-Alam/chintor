"""Extract Primary/Junior problems from a BdMO LaTeX question booklet (the 2026 format).

usage: python -I -X utf8 extract_bdmo_latex.py <booklet.pdf> <year> <out_raw.json> <figures_dir>

Booklet layout it expects:
  region header   "1 Khulna & Sirajganj — 16 January 2026"   (or "8 National Round")
  category header "1.1 Primary" / "1.2 Junior" / ...
  problem header  "Problem 3"  or  "Problem 3 [8 marks]"
  then the Bangla text, then the English text; figures are embedded raster images.

Output: one record per problem with Bangla (re-ordered, see bangla_fix.py), English,
figures (cropped PNGs) and flags marking anything that needs a human look.
"""
import json
import os
import re
import statistics
import sys
import unicodedata

import pymupdf

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from bangla_fix import fix as fix_bn  # noqa: E402

BN_CHAR = re.compile("[ঀ-৿]")
SUP_MAP = str.maketrans("0123456789+-=()n", "⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻⁼⁽⁾ⁿ")
SUB_MAP = str.maketrans("0123456789", "₀₁₂₃₄₅₆₇₈₉")
SMALL = 9.0          # pt: anything smaller than this is a script/fraction glyph
CATS = {"Primary": "primary", "Junior": "junior"}
MONTHS = {m: i for i, m in enumerate(["January", "February", "March", "April", "May", "June", "July",
                                      "August", "September", "October", "November", "December"], 1)}


def plain(ch):
    """Mathematical italic letters (𝑎, 𝐴𝐵𝐶, 𝜋) -> plain letters."""
    return unicodedata.normalize("NFKC", ch) if 0x1D400 <= ord(ch) <= 0x1D7FF else ch


def page_lines(page):
    out = []
    for b in page.get_text("rawdict")["blocks"]:
        if b["type"] != 0:
            continue
        for ln in b["lines"]:
            chars = []
            for sp in ln["spans"]:
                for c in sp["chars"]:
                    chars.append({"c": c["c"], "x0": c["bbox"][0], "x1": c["bbox"][2],
                                  "y0": c["bbox"][1], "y1": c["bbox"][3], "oy": c["origin"][1],
                                  "size": sp["size"], "font": sp["font"]})
            if chars:
                x0, y0, x1, y1 = ln["bbox"]
                big = [c for c in chars if c["size"] >= SMALL]
                out.append({"chars": chars, "x0": x0, "y0": y0, "x1": x1, "y1": y1,
                            "small": not big,
                            "base": statistics.median([c["oy"] for c in (big or chars)])})
    return out


def build_rows(lines):
    mains = sorted([l for l in lines if not l["small"]], key=lambda l: (round(l["base"], 1), l["x0"]))
    rows = []
    for l in mains:
        if rows and abs(rows[-1]["base"] - l["base"]) < 2.5:
            r = rows[-1]
            r["parts"].append(l)
            r["y0"], r["y1"] = min(r["y0"], l["y0"]), max(r["y1"], l["y1"])
        else:
            rows.append({"base": l["base"], "parts": [l], "y0": l["y0"], "y1": l["y1"], "flags": set()})
    for r in rows:
        r["parts"].sort(key=lambda l: l["x0"])
        r["chars"] = [c for l in r["parts"] for c in l["chars"]]
    for l in [l for l in lines if l["small"]]:
        best, ov = None, 0.0
        for r in rows:
            o = min(r["y1"] + 3, l["y1"]) - max(r["y0"] - 3, l["y0"])
            if o > ov:
                best, ov = r, o
        if best is None:
            rows.append({"base": l["base"], "chars": list(l["chars"]), "y0": l["y0"], "y1": l["y1"],
                         "flags": {"stack"}})
            continue
        idx = 0
        for i, c in enumerate(best["chars"]):
            if c["x0"] <= l["x0"] + 0.5:
                idx = i + 1
        best["chars"][idx:idx] = l["chars"]
        best["flags"].add("stack")
    rows.sort(key=lambda r: r["base"])
    return rows


from bangla_fix import PARK  # noqa: E402


def is_small(c):
    """A script / fraction glyph.  Extractors set "sm" when the paper's body size calls for it."""
    return c.get("sm", c["size"] < SMALL)


def row_text(row):
    big = [c for c in row["chars"] if not is_small(c)]
    base = statistics.median([c["oy"] for c in big]) if big else row["chars"][0]["oy"]
    pieces, prev = [], None
    run_kind, run = None, []

    def flush():
        nonlocal run, run_kind
        if run:
            s = "".join(run)
            if run_kind == "sup":
                pieces.append(s.translate(SUP_MAP) if re.fullmatch(r"[0-9n]+", s) else "^(" + s + ")")
            else:
                pieces.append(s.translate(SUB_MAP) if s.isdigit() else "_(" + s + ")")
        run, run_kind = [], None

    right = None   # right edge of the current word so far (reph/vowel marks are narrow, so use the max)
    for c in row["chars"]:
        ch = plain(c["c"])
        # a zero-width pre-base vowel is part of a ligature glyph (ষ্টি) whose text is already in
        # logical order: park it so bangla_fix leaves it where it is
        if ch in PARK and prev is not None and c["x1"] - c["x0"] < 0.2:
            ch = PARK[ch]
        if ch == " ":
            right = None
        elif prev is not None and prev["c"] != " " and right is not None:
            gap = c["x0"] - right
            if gap > c.get("gap", 0.2) * max(c["size"], 6):
                flush()
                pieces.append(" ")
                right = None
        if ch != " ":
            right = c["x1"] if right is None else max(right, c["x1"])
        kind = None
        if is_small(c):
            if c["oy"] < base - 1.2:
                kind = "sup"
            elif c["oy"] > base + 1.2:
                kind = "sub"
        if kind:
            if run_kind and run_kind != kind:
                flush()
            run_kind = kind
            run.append(ch)
        else:
            flush()
            pieces.append(ch)
        prev = c
    flush()
    t = re.sub(r"\s+", " ", "".join(pieces)).strip()
    return t


SUPD, SUBD = "⁰¹²³⁴⁵⁶⁷⁸⁹", "₀₁₂₃₄₅₆₇₈₉"


def tidy(t):
    t = re.sub(r"\s+", " ", t).strip()
    t = re.sub(r"\^\([∘◦]\)", "°", t)                                   # 40^(∘) -> 40°
    t = re.sub(r"(\d)\s?\^\((th|st|nd|rd)\)", r"\1\2", t)              # 5^(th) -> 5th
    t = t.replace("^(‶)", "“")
    t = re.sub(r"“([^\"”]*)\"", r"“\1”", t)
    # stacked fractions read as numerator-above / denominator-below
    t = re.sub(r"\^\(([^()]+)\)_\(([^()]+)\)", r"\1/\2", t)
    t = re.sub(r"_\(([^()]+)\)\^\(([^()]+)\)", r"\2/\1", t)
    t = re.sub(f"([{SUPD}]+)([{SUBD}]+)",
               lambda m: m.group(1).translate(str.maketrans(SUPD, "0123456789")) + "/" +
               m.group(2).translate(str.maketrans(SUBD, "0123456789")), t)
    t = re.sub(r"\b(\d{1,2}) ∶ (\d{2})\b", r"\1:\2", t)                 # 10 ∶ 00 -> 10:00
    t = re.sub(r"”([^”]*)”", r"“\1”", t)          # LaTeX ” ” pairs -> “ ”
    t = re.sub(r"\s+([,.?।;:)])", r"\1", t)
    t = re.sub(r"([(])\s+", r"\1", t)
    return t


def slug(name):
    return re.sub(r"[^a-z0-9]+", "-", name.lower()).strip("-")


def main(pdf, year, out_json, fig_dir):
    doc = pymupdf.open(pdf)
    problems, cur, region, cat = [], None, None, None
    national_meta = {}
    os.makedirs(fig_dir, exist_ok=True)
    for pno in range(len(doc)):
        page = doc[pno]
        h = page.rect.height
        rows = build_rows(page_lines(page))
        # images on this page, as (y0, rect)
        imgs = []
        for info in page.get_images(full=True):
            for rect in page.get_image_rects(info[0]):
                imgs.append(rect)
        # vector drawings big enough to be a figure (fraction bars and root overlines are thin lines)
        stray = [d["rect"] for d in page.get_drawings()
                 if d["rect"].y0 > 45 and d["rect"].y1 < h - 45 and d["rect"].width > 25 and d["rect"].height > 25]
        if stray:
            u = stray[0]
            for r in stray[1:]:
                u |= r
            imgs.append(u)            # vector figure: treat the drawing cluster as one figure
        events = [("row", r["y0"], r) for r in rows] + [("img", r.y0, r) for r in imgs]
        events.sort(key=lambda e: e[1])
        for kind, y, obj in events:
            if kind == "img":
                if cur is not None:
                    cur["figures"].append({"page": pno + 1, "rect": [round(v, 2) for v in obj]})
                continue
            row = obj
            if row["y0"] < 45 or row["y0"] > h - 50:
                continue                                     # running head / page number
            t = row_text(row)
            m = re.match(r"^(\d+)\s*(.+?)\s*—\s*(\d{1,2})\s+(\w+)\s+(\d{4})$", t)
            if m and m.group(4) in MONTHS:
                region = {"name": m.group(2), "slug": slug(m.group(2)), "round": "regional",
                          "date": f"{m.group(5)}-{MONTHS[m.group(4)]:02d}-{int(m.group(3)):02d}"}
                cur = None
                continue
            if re.match(r"^\d+\s*National Round$", t):
                region = {"name": "National", "slug": "national", "round": "national", "date": None}
                cur = None
                continue
            m = re.match(r"^\d+\.\d+\s*(Primary|Junior|Secondary|Higher Secondary)$", t)
            if m:
                cat = CATS.get(m.group(1))
                cur = None
                continue
            if t.startswith("Category:"):
                m = re.search(r"Time:\s*([\d.]+)\s*hours?.*Total marks:\s*(\d+)", t)
                if m and cat:
                    national_meta[cat] = {"hours": float(m.group(1)), "total_marks": int(m.group(2))}
                continue
            m = re.match(r"^Problem\s*(\d+)(?:\s*\[(\d+)\s*marks?\])?$", t)
            if m:
                cur = None
                if cat and region:
                    cur = {"year": year, "round": region["round"], "set_name": region["name"],
                           "set_slug": region["slug"], "date": region["date"], "category": cat,
                           "no": int(m.group(1)), "marks": int(m.group(2)) if m.group(2) else None,
                           "page": pno + 1, "rows": [], "flags": set(), "figures": []}
                    problems.append(cur)
                continue
            if cur is not None:
                cur["rows"].append(t)
                cur["flags"] |= row["flags"]
    # split Bangla / English and finish
    for p in problems:
        last_bn = max([i for i, r in enumerate(p["rows"]) if BN_CHAR.search(r)], default=-1)
        bn_rows, en_rows = p["rows"][:last_bn + 1], p["rows"][last_bn + 1:]
        p["raw_bn"] = " ".join(bn_rows)
        p["text_bn"] = tidy(fix_bn(" ".join(bn_rows)))
        p["text_en"] = tidy(" ".join(en_rows))
        if any(re.search(r"\^\(|_\(", x) for x in (p["text_bn"], p["text_en"])):
            p["flags"].add("script")
        if re.search(r"(?:^|[\s(“])[া-্]|্(?![ক-হড়-য়])", p["text_bn"]):
            p["flags"].add("bn-suspect")
        # crop figures
        for k, f in enumerate(p["figures"], 1):
            page = doc[f["page"] - 1]
            r = pymupdf.Rect(f["rect"]) + (-4, -4, 4, 4)
            where = p["round"] if p["round"] == "national" else f"{p['round']}_{p['set_slug']}"
            name = f"{year}_{where}_{p['category']}_q{p['no']:02d}_fig{k}.png"
            page.get_pixmap(clip=r & page.rect, dpi=220).save(os.path.join(fig_dir, name))
            f["file"] = name
        p["flags"] = sorted(p["flags"])
        del p["rows"]
    json.dump({"problems": problems, "national_meta": national_meta}, open(out_json, "w", encoding="utf-8"),
              ensure_ascii=False, indent=1)
    cnt = {}
    for p in problems:
        k = (p["category"], p["round"])
        cnt[k] = cnt.get(k, 0) + 1
    print("problems:", len(problems), {f"{a}/{b}": v for (a, b), v in cnt.items()})
    print("figures:", sum(len(p["figures"]) for p in problems))
    print("flagged:", sum(1 for p in problems if p["flags"]))


if __name__ == "__main__":
    main(*sys.argv[1:5])
