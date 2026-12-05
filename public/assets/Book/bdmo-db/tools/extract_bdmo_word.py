"""Extract Primary/Junior problems from the Word-made BdMO papers (2024 format, Kalpurush font).

usage: python -I -X utf8 extract_bdmo_word.py <folder with "BdMO <year> - Primary|Junior|National.pdf">
                                              <year> <out_raw.json> <figures_dir>

Regional papers: 2 pages per region, each a table  | নং | সমস্যা | উত্তর |.
National paper: numbered problems "১." with marks "[6]".
Bangla is rebuilt from glyph names (kalpurush_glyphs.py) because the PDF text mapping is wrong.
"""
import json
import os
import re
import sys

import pymupdf

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from bangla_fix import fix as fix_bn                                  # noqa: E402
from extract_bdmo_latex import build_rows, row_text, tidy, BN_CHAR, is_small  # noqa: E402
from kalpurush_glyphs import family_of, unicode_gid                   # noqa: E402

pymupdf.TOOLS.set_subset_fontnames(True)
META = {}                    # national round: hours and total marks per category

# CambriaMath glyphs the PDF leaves without a character (read from the rendered page):
# + and - inside fractions, over-bars (dropped), tall brackets, prime
MATH = {2878: "+", 2879: "−", 3364: "", 3493: "", 3435: "(", 3439: ")", 4593: "′"}

with open(os.path.join(os.path.dirname(os.path.abspath(__file__)), "cambria_math.json"), encoding="utf-8") as _f:
    CAMBRIA = {int(k): v for k, v in json.load(_f).items()}

BN_DIGITS = str.maketrans("০১২৩৪৫৬৭৮৯", "0123456789")

# region order in the 2024 regional papers (two pages each)
REGIONS = {
    "2024": ["Bogura", "Barishal", "Chattogram", "Cumilla", "Dhaka", "Dinajpur", "Faridpur", "Feni",
             "Gazipur", "Jashore", "Khulna", "Kushtia", "Mymensingh", "Narayanganj", "Narsingdi",
             "Rajshahi", "Rangpur", "Sylhet"],
}


class Doc:
    def __init__(self, path):
        self.doc = pymupdf.open(path)

    @staticmethod
    def add_line(out, seg):
        ink = [c for c in seg if c["c"].strip()]
        if not ink:
            return
        big = [c for c in ink if not is_small(c)]
        ys = sorted(c["oy"] for c in (big or ink))
        out.append({"chars": seg,
                    "x0": min(c["x0"] for c in ink), "x1": max(c["x1"] for c in ink),
                    "y0": min(c["y0"] for c in ink), "y1": max(c["y1"] for c in ink),
                    "small": not big, "base": ys[len(ys) // 2]})

    def spans(self, page):
        """Page text as pseudo-lines (one per text span) in the shape build_rows() expects."""
        out, seen = [], set()
        for sp in page.get_texttrace():
            family = family_of(sp["font"])
            chars = []
            prev_ucs = None
            for ucs, gid, origin, bb in sp["chars"]:
                # some producers repeat a maths letter outside the BMP as a second, glyph-less entry
                if gid < 0 and ucs == prev_ucs and "Math" in sp["font"]:
                    continue
                prev_ucs = ucs
                if gid >= 0:                         # faux bold draws a glyph twice, slightly offset
                    at = (gid, round(origin[0]), round(origin[1]))
                    if any((gid, at[1] + dx, at[2] + dy) in seen for dx in (-1, 0, 1) for dy in (-1, 0, 1)):
                        continue
                    seen.add(at)
                math = "CambriaMath" in sp["font"] or "Cambria Math" in sp["font"]
                if math and gid in CAMBRIA:          # several producers write a wrong text map
                    text = CAMBRIA[gid]
                    for ch in text:
                        chars.append({"c": ch, "x0": bb[0], "x1": bb[2], "y0": bb[1], "y1": bb[3],
                                      "oy": origin[1], "size": sp["size"], "font": sp["font"], "gap": 0.2})
                    continue
                if family:
                    if gid < 0:                      # extra characters of a ligature: handled by the glyph
                        continue
                    text = unicode_gid(family, gid, chr(ucs))
                elif ucs == 0xFFFD and "CambriaMath" in sp["font"]:
                    text = MATH.get(gid, chr(ucs))
                else:
                    text = chr(ucs)
                for ch in text:
                    chars.append({"c": ch, "x0": bb[0], "x1": bb[2], "y0": bb[1], "y1": bb[3],
                                  "oy": origin[1], "size": sp["size"], "font": sp["font"],
                                  "gap": 0.1 if family == "ShonarBangla" else (getattr(self, "gap", None) or 0.2)})
            # a span can run over a line break: cut it where the baseline changes or x jumps back
            if getattr(self, "small", None):
                for ch in chars:
                    ch["sm"] = ch["size"] < self.small
            seg, last = [], None
            for ch in chars + [None]:
                if ch is None or (last is not None and (abs(ch["oy"] - last["oy"]) > 1.5 or ch["x0"] < last["x0"] - 12)):
                    self.add_line(out, seg)
                    seg = []
                if ch is not None:
                    seg.append(ch)
                    last = ch
        return out


def centre_in(line, rect):
    return rect.contains(pymupdf.Point((line["x0"] + line["x1"]) / 2, (line["y0"] + line["y1"]) / 2))


def merge_rects(rects):
    out = []
    for r in sorted(rects, key=lambda r: (r.y0, r.x0)):
        for i, o in enumerate(out):
            if (r + (-4, -4, 4, 4)).intersects(o):
                out[i] = o | r
                break
        else:
            out.append(pymupdf.Rect(r))
    return out


def figure_rects(page, area):
    """Pictures and vector shapes lying inside one problem's area (table borders excluded)."""
    rects = []
    for info in page.get_images(full=True):
        for r in page.get_image_rects(info[0]):
            c = pymupdf.Point((r.x0 + r.x1) / 2, (r.y0 + r.y1) / 2)
            if area.contains(c) and r.width > 12 and r.height > 12:
                rects.append(pymupdf.Rect(r))
    shapes = [d["rect"] for d in page.get_drawings()
              if d["rect"].width > 4 and d["rect"].height > 4 and d["rect"].width < area.width - 20
              and area.contains(d["rect"])
              and not (d["type"] == "f" and d.get("fill") == (1.0, 1.0, 1.0) and d["rect"].width > 200)]  # page backing
    for r in merge_rects(shapes):
        if r.width > 30 and r.height > 30:
            rects.append(r)
    return merge_rects(rects)


def make_problem(lines, figs):
    rows = build_rows(lines)
    texts, flags = [], set()
    for r in rows:
        t = row_text(r)
        if t:
            texts.append(t)
            flags |= r["flags"]
    return texts, flags


def finish(p, doc, fig_dir):
    rows = p.pop("rows")
    last_bn = max([i for i, r in enumerate(rows) if BN_CHAR.search(r)], default=-1)
    bn, en = rows[:last_bn + 1], rows[last_bn + 1:]
    p["raw_bn"] = " ".join(bn)
    p["text_bn"] = tidy(fix_bn(p["raw_bn"]))
    p["text_en"] = tidy(" ".join(en))
    # Word packs numbers against Bangla words without a space glyph
    p["text_bn"] = re.sub(r"([অ-হা-ৌৎড়-য়])(\d)", r"\1 \2", p["text_bn"])
    if p["round"] == "national":
        mark = r"\[\s*(\d+(?:\s*\+\s*\d+)*)\s*\]"
        m = re.search(mark, p["text_bn"] + " " + p["text_en"])
        if m:
            p["marks"] = sum(int(x) for x in re.findall(r"\d+", m.group(1)))
            for k in ("text_bn", "text_en"):
                p[k] = re.sub(r"\s*" + mark, "", p[k]).strip()
    if any(re.search(r"\^\(|_\(", x) for x in (p["text_bn"], p["text_en"])):
        p["flags"].add("script")
    if re.search(r"(?:^|[\s(“])[া-্]|্(?![ক-হড়-য়])|[-]", p["text_bn"]):
        p["flags"].add("bn-suspect")
    if not p["text_en"]:
        p["flags"].add("no-english")
    for k, f in enumerate(p["figures"], 1):
        page = doc.doc[f["page"] - 1]
        r = pymupdf.Rect(f["rect"]) + (-3, -3, 3, 3)
        where = "national" if p["round"] == "national" else f"regional_{p['set_slug']}"
        name = f"{p['year']}_{where}_{p['category']}_q{p['no']:02d}_fig{k}.png"
        page.get_pixmap(clip=r & page.rect, dpi=220).save(os.path.join(fig_dir, name))
        f["file"] = name
    p["flags"] = sorted(p["flags"])


def regional(folder, year, cat, fig_dir):
    doc = Doc(os.path.join(folder, f"BdMO {year} - {cat.title()}.pdf"))
    regions = REGIONS[year]
    assert len(doc.doc) == 2 * len(regions), (cat, len(doc.doc))
    problems = []
    for pno, page in enumerate(doc.doc):
        region = regions[pno // 2]
        slug = region.lower()
        segs = [d["rect"] for d in page.get_drawings()
                if d["rect"].height < 3 and d["rect"].x1 > 535 and d["rect"].x0 > 440 and d["rect"].width > 25]
        ys = []
        for y in sorted(r.y0 for r in segs):
            if not ys or y - ys[-1] > 4:
                ys.append(y)
        if len(ys) < 3:
            print("!! no table on", cat, "page", pno + 1)
            continue
        right = sorted(r.x0 for r in segs)[len(segs) // 2]
        spans = doc.spans(page)
        for y0, y1 in zip(ys[1:], ys[2:]):                    # ys[0]..ys[1] is the header row
            num_area = pymupdf.Rect(40, y0, 72, y1)
            area = pymupdf.Rect(72, y0 - 1, right + 1, y1 + 1)
            figs = figure_rects(page, area)
            body = [s for s in spans if centre_in(s, area) and not any(centre_in(s, f) for f in figs)]
            num = "".join(c["c"] for s in spans if centre_in(s, num_area) for c in s["chars"])
            m = re.search(r"\d+", num.translate(BN_DIGITS))
            texts, flags = make_problem(body, figs)
            prev = problems[-1] if problems and problems[-1]["set_slug"] == slug else None
            if not texts and not figs:
                continue
            no = int(m.group()) if m else (prev["no"] + 1 if prev else 1)
            if prev and no != prev["no"] + 1:
                flags.add("number-jump")
            problems.append({"source": f"BdMO {year} - {cat.title()}.pdf", "year": year, "round": "regional", "set_name": region, "set_slug": slug,
                             "date": None, "category": cat, "no": no, "marks": None, "page": pno + 1,
                             "rows": texts, "flags": flags, "yrange": [round(y0), round(y1)],
                             "figures": [{"page": pno + 1, "rect": [round(v, 2) for v in f]} for f in figs]})
    for p in problems:
        finish(p, doc, fig_dir)
    return problems


def national(folder, year, fig_dir):
    doc = Doc(os.path.join(folder, f"BdMO {year} - National.pdf"))
    problems, cat, cur = [], None, None
    for pno, page in enumerate(doc.doc):
        h = page.rect.height
        spans = doc.spans(page)
        figs = figure_rects(page, pymupdf.Rect(30, 142, page.rect.width - 30, h - 45))
        rows = build_rows([s for s in spans if not any(centre_in(s, f) for f in figs)])
        events = [(r["y0"], 0, r) for r in rows] + [(f.y0 + 1, 1, f) for f in figs]
        for y, kind, obj in sorted(events, key=lambda e: (e[0], e[1])):
            if kind == 1:
                if cur is not None:
                    cur["figures"].append({"page": pno + 1, "rect": [round(v, 2) for v in obj]})
                continue
            t = row_text(obj)
            if y < 135:                                        # running header, repeated on every page
                m = re.search(r"Category:\s*(Primary|Junior|Secondary|Higher)", t)
                if m:
                    now = m.group(1).lower() if m.group(1) in ("Primary", "Junior") else None
                    if now != cat:
                        cat, cur = now, None
                    h_ = re.search(r"Time:\s*(\d+)\s*Hours?", t)
                    if cat and h_:
                        META.setdefault(cat, {"hours": float(h_.group(1)), "total_marks": 0})
                continue
            m = re.match(r"^([০-৯]{1,2})\s?[.।](?:\s+|$)(.*)$", t)
            if m and cat:
                no = int(m.group(1).translate(BN_DIGITS))
                cur = {"source": f"BdMO {year} - National.pdf", "year": year, "round": "national", "set_name": "National", "set_slug": "national",
                       "date": None, "category": cat, "no": no, "marks": None, "page": pno + 1,
                       "rows": [m.group(2)] if m.group(2) else [], "flags": set(), "figures": []}
                problems.append(cur)
                continue
            if cur is not None and y < h - 45 and not re.fullmatch(r"\d{1,2}", t) and t:
                cur["rows"].append(t)
                cur["flags"] |= obj["flags"]
    for p in problems:
        finish(p, doc, fig_dir)
    return problems


def main(folder, year, out_json, fig_dir):
    os.makedirs(fig_dir, exist_ok=True)
    problems = []
    for cat in ("primary", "junior"):
        problems += regional(folder, year, cat, fig_dir)
    problems += national(folder, year, fig_dir)
    for p in problems:
        if p["round"] == "national" and p["marks"]:
            META[p["category"]]["total_marks"] += p["marks"]
    json.dump({"problems": problems, "national_meta": META}, open(out_json, "w", encoding="utf-8"),
              ensure_ascii=False, indent=1)
    cnt = {}
    for p in problems:
        k = f"{p['category']}/{p['set_slug']}"
        cnt[k] = cnt.get(k, 0) + 1
    print("problems:", len(problems), cnt)
    print("figures:", sum(len(p["figures"]) for p in problems))
    print("flagged:", sum(1 for p in problems if p["flags"]))


if __name__ == "__main__":
    main(*sys.argv[1:5])
