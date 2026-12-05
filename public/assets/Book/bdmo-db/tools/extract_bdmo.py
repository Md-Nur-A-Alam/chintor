"""General extractor for BdMO papers whose Bangla can be rebuilt from font glyph ids.

usage: python -I -X utf8 extract_bdmo.py <year>        (jobs are listed in jobs.py)
writes tools/raw_<year>.json and figures/<year>/*.png

Two layouts:
  table  | নং | সমস্যা | উত্তর |   one problem per table row
  list   "১."  numbered paragraphs, optional marks "[7]"
The category (Primary / Junior) is read from each page header; other categories are skipped.
"""
import json
import os
import re
import sys

import pymupdf

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
sys.path.insert(0, HERE)
from bangla_fix import fix as fix_bn                                            # noqa: E402
from extract_bdmo_latex import build_rows, row_text, tidy, BN_CHAR              # noqa: E402
from extract_bdmo_word import Doc, centre_in, figure_rects, merge_rects        # noqa: E402,F401
from jobs import JOBS                                                           # noqa: E402

BN_DIGITS = str.maketrans("০১২৩৪৫৬৭৮৯", "0123456789")
CAT_RX = re.compile(r"(প্রাইমারি|প্রাইমারী|Primary)|(জুনিয়র|জুনিয়র|Junior)|(সেকেন্ডারি|সেকেন্ডারী|Secondary)")
HEAD_RX = re.compile(r"ক্যাটাগরি|ক্যাটেগরি|ক্যাটাগির|Category")


def read_category(rows):
    """(category or None, found, bottom y of the category line) from a page's header lines."""
    texts = [(r, fix_bn(row_text(r))) for r in rows]
    for r, t in texts:
        if HEAD_RX.search(t):
            m = CAT_RX.search(t)
            if m:
                cat = "primary" if m.group(1) else "junior" if m.group(2) else None
                return cat, True, r["y1"]
    return None, False, None


def table_geometry(page):
    """Row boundaries and column edges of the problem table on a page, or None."""
    w = page.rect.width
    lines = [d["rect"] for d in page.get_drawings()]
    hs = [r for r in lines if r.height < 3 and r.width > 20]
    vs = [r for r in lines if r.width < 3 and r.height > 12]
    if not hs or not vs:
        return None
    xs = []
    for x in sorted(r.x0 for r in vs):
        if not xs or x - xs[-1] > 3:
            xs.append(x)
    if len(xs) < 4 or xs[-1] < w * 0.8 or xs[0] > w * 0.2:
        return None
    left, right = xs[1], xs[-2]
    # a row boundary is a horizontal rule under the answer column
    seg = [r for r in hs if r.x0 >= right - 6 and r.x1 <= xs[-1] + 6 and r.x1 >= xs[-1] - 6]
    if not seg:
        seg = [r for r in hs if abs(r.x0 - left) < 6 and r.x1 > w * 0.6]
    if not seg:                                  # rules drawn across the whole table in one stroke
        seg = [r for r in hs if abs(r.x0 - xs[0]) < 6 and abs(r.x1 - xs[-1]) < 6]
    bottom = max(r.y1 for r in vs) + 3
    seg = [r for r in seg if r.y0 <= bottom]
    ys = []
    for y in sorted(r.y0 for r in seg):
        if not ys or y - ys[-1] > 4:
            ys.append(y)
    if len(ys) < 2:
        return None
    return ys, xs[0], left, right


def lines_of(lines):
    texts, flags = [], set()
    for r in build_rows(lines):
        t = row_text(r)
        if t:
            texts.append(t)
            flags |= r["flags"]
    return texts, flags


def real_figures(page, area, spans):
    """figure_rects() minus vector boxes that merely frame or shade running text."""
    pics = [pymupdf.Rect(r) for x in page.get_images(full=True) for r in page.get_image_rects(x[0])]
    out = []
    for f in figure_rects(page, area):
        if not any(f.intersects(r) and r.width > 12 and r.height > 12 for r in pics):
            inside = [c for s in spans if centre_in(s, f) for c in s["chars"] if c["c"].strip()]
            if len(inside) > 90 or sum(bool(BN_CHAR.search(c["c"])) for c in inside) > 12:
                continue                              # a drawn box around running text, not a figure
        out.append(f)
    return out


def new_problem(job, cat, no, page_no, rows, flags, figs, yrange=None):
    return {"year": job["year"], "round": job["round"], "set_name": job["set_name"], "set_slug": job["set"],
            "date": job.get("date"), "category": cat, "no": no, "marks": None, "page": page_no,
            "source": job["file"], "rows": rows, "flags": set(flags), "yrange": yrange,
            "figures": [{"page": page_no, "rect": [round(v, 2) for v in f]} for f in figs]}


def table_job(doc, job, pages):
    out, cat = [], job.get("category")
    for pno in pages:
        page = doc.doc[pno]
        spans = doc.spans(page)
        geo = table_geometry(page)
        found_cat, found, _ = read_category(build_rows([s for s in spans if s["y0"] < 330]))
        if found:
            cat = found_cat
        elif any("নাম (বাংলায়)" in fix_bn(row_text(r))          # a new paper whose category
                 for r in build_rows([s for s in spans if s["y0"] < 330])):    # line is missing
            cat = None
        if cat is None:
            continue
        if geo is None:
            if spans:
                print(f"!! {job['file']} p{pno + 1}: no table")
            continue
        ys, x0, left, right = geo
        for r in build_rows(spans):                  # anything above the column-title row is page furniture
            if re.search(r"(সমস্যা|Problem).*(উত্তর|Answer)", fix_bn(row_text(r))) and r["y1"] < page.rect.height * 0.75:
                ys = [y for y in ys if y >= r["y1"] - 6]
                break
        for i, (a, b) in enumerate(zip(ys, ys[1:])):
            area = pymupdf.Rect(left, a - 1, right + 1, b + 1)
            figs = real_figures(page, area, spans)
            body = [s for s in spans if centre_in(s, area) and not any(centre_in(s, f) for f in figs)]
            num_area = pymupdf.Rect(x0 - 8, a, left, b)
            num = "".join(c["c"] for s in spans if centre_in(s, num_area) for c in s["chars"]).strip()
            texts, flags = lines_of(body)
            joined = fix_bn(" ".join(texts))
            if re.fullmatch(r"\s*(সমস্যা|Problem)s?\s*", joined) or re.fullmatch(r"(নং|No\.?|#)", fix_bn(num)):
                continue                                              # header row
            if not texts and not figs:
                continue
            m = re.search(r"\d+", num.translate(BN_DIGITS))
            prev = out[-1] if out and out[-1]["category"] == cat else None
            if not m and prev and i <= 1 and (all(BN_CHAR.search(t) for t in prev["rows"])        # English
                                              or texts and not any(BN_CHAR.search(t) for t in texts)):  # still to come
                prev["rows"] += texts                                 # row continued over a page break
                prev["flags"] |= flags
                prev["figures"] += [{"page": pno + 1, "rect": [round(v, 2) for v in f]} for f in figs]
                continue
            no = int(m.group()) if m else (prev["no"] + 1 if prev else 1)
            if prev and no != prev["no"] + 1:
                flags.add("number-jump")
            out.append(new_problem(job, cat, no, pno + 1, texts, flags, figs, [round(a), round(b)]))
    return out


def list_job(doc, job, pages):
    out, cat, cur = [], job.get("category"), None
    header = job.get("header_y", 100)
    start = re.compile(job.get("start", r"^([০-৯]{1,2}|\d{1,2})\s?[.।)](?:\s+|$)(.*)$"))
    for pno in pages:
        page = doc.doc[pno]
        h = page.rect.height
        spans = doc.spans(page)
        found_cat, found, bottom = read_category(build_rows([s for s in spans if s["y0"] < 330]))
        top = header
        if found:
            if found_cat != cat:
                cat, cur = found_cat, None
            top = bottom + 3
        if cat is None:
            continue
        foot = job.get("footer", 42)
        figs = real_figures(page, pymupdf.Rect(25, top, page.rect.width - 25, h - foot), spans)
        rows = build_rows([s for s in spans if not any(centre_in(s, f) for f in figs)])
        events = [(r["y0"], 0, r) for r in rows] + [(f.y0 + 1, 1, f) for f in figs]
        for y, kind, obj in sorted(events, key=lambda e: (e[0], e[1])):
            if y < top or y > h - foot:
                continue
            if kind == 1:
                if cur is not None:
                    cur["figures"].append({"page": pno + 1, "rect": [round(v, 2) for v in obj]})
                continue
            t = row_text(obj)
            if not t or re.fullmatch(r"\d{1,2}|Page \d+ of \d+", t):
                continue
            if re.match(job.get("stop", r"$^"), fix_bn(t)):
                cur = None
                continue
            m = start.match(t)
            if m:
                no = int(m.group(1).translate(BN_DIGITS))
                prev = out[-1]["no"] if out and out[-1]["category"] == cat and out[-1] is cur else 0
                if no == prev + 1:
                    cur = new_problem(job, cat, no, pno + 1, [m.group(2)] if m.group(2) else [], (), ())
                    out.append(cur)
                    continue
            if cur is not None:
                cur["rows"].append(t)
                cur["flags"] |= obj["flags"]
    return out


def pairs_job(doc, job, pages):
    """Two-column compilation: Bangla in the left cell, English in the right, no problem numbers.
    Section headings ("Preliminary", "Junior", ...) switch the round and the category."""
    rounds = {"Preliminary": "selection", "Regional": "regional", "National": "national"}
    cats = {"Primary": "primary", "Junior": "junior", "Secondary": None, "Higher Secondary": None}
    out, rnd, cat, count = [], None, None, {}
    for pno in pages:
        page = doc.doc[pno]
        spans = doc.spans(page)
        heads = []
        for r in build_rows([s for s in spans if max(c["size"] for c in s["chars"]) >= 13]):
            t = row_text(r).strip()
            if t in rounds or t in cats:
                heads.append((r["y0"], r["y1"], t))
        draws = [d["rect"] for d in page.get_drawings()]
        hs = [r for r in draws if r.height < 2 and r.width > 30]
        vs = [r for r in draws if r.width < 2 and r.height > 10]
        ys = []
        for y in sorted(r.y0 for r in hs):
            if not ys or y - ys[-1] > 4:
                ys.append(y)
        events = [(y0, 0, t) for y0, _, t in heads] + [(a + 2, 1, (a, b)) for a, b in zip(ys, ys[1:])]
        first = True                                       # nothing on this page used yet
        for _, kind, obj in sorted(events, key=lambda e: (e[0], e[1])):
            if kind == 0:
                if obj in rounds:
                    rnd = rounds[obj]
                else:
                    cat = cats[obj]
                first = False
                continue
            a, b = obj
            mid = (a + b) / 2
            div = [v.x0 for v in vs if 200 < v.x0 < 400 and v.y0 - 1 < mid < v.y1 + 1]
            if not div or rnd is None or cat is None or any(a - 2 < h0 < b - 4 for h0, _, _ in heads):
                continue
            area = pymupdf.Rect(min(r.x0 for r in hs), a - 1, max(r.x1 for r in hs), b + 1)
            figs = real_figures(page, area, spans)
            body = [s for s in spans if centre_in(s, area) and not any(centre_in(s, f) for f in figs)]
            left, f1 = lines_of([s for s in body if (s["x0"] + s["x1"]) / 2 < div[0]])
            right, f2 = lines_of([s for s in body if (s["x0"] + s["x1"]) / 2 >= div[0]])
            if not left and not right and not figs:
                continue
            prev = out[-1] if out and out[-1]["category"] == cat and out[-1]["round"] == rnd else None
            cut = prev and first and (not left or not right or
                                      not re.search(r"""[?.!)\]}:"'”]\s*$""", " ".join(prev["en_rows"])) or
                                      rnd == "national" and not re.search(r"points?|পূর্ণমান",
                                                                          " ".join(prev["en_rows"] + prev["rows"])))
            first = False
            rects = [{"page": pno + 1, "rect": [round(v, 2) for v in f]} for f in figs]
            if cut:
                prev["rows"] += left
                prev["en_rows"] += right
                prev["flags"] |= f1 | f2
                prev["figures"] += rects
                continue
            count[rnd, cat] = count.get((rnd, cat), 0) + 1
            sub = job["rounds"][rnd]
            p = new_problem(dict(job, round=rnd, **sub), cat, count[rnd, cat], pno + 1, left, f1 | f2, figs)
            p["en_rows"] = right
            out.append(p)
    return out


def finish(p, doc, fig_dir):
    pad = p.pop("pad", 3)                    # margin around a figure crop (labels drawn outside)
    has_points = p.pop("points", False)      # marks printed as "{4 points}" at the end
    rows = p.pop("rows")
    last_bn = max([i for i, r in enumerate(rows) if BN_CHAR.search(r)], default=-1)
    bn, en = rows[:last_bn + 1], rows[last_bn + 1:]
    marker = next((i for i, r in enumerate(rows) if re.match(r"Problem\s*\d{1,2}\s*:", r)), None)
    if marker is not None:                       # the paper labels where the English begins
        bn, en = rows[:marker], rows[marker:]
    if "en_rows" in p:                           # the layout already separates the languages
        bn, en = rows, p.pop("en_rows")
    p["raw_bn"] = " ".join(bn)
    p["text_bn"] = tidy(fix_bn(p["raw_bn"]))
    p["text_en"] = tidy(" ".join(en))
    p["text_bn"] = re.sub(r"([অ-হা-ৌৎড়-য়])(\d)", r"\1 \2", p["text_bn"])
    mark = r"\[\s*(\d+(?:\s*\+\s*\d+)*)\s*\]"
    p["text_en"] = re.sub(r"^Problem\s*\d{1,2}\s*:\s*", "", p["text_en"])
    if p["round"] == "national":
        words = r"\(\s*(\d{1,2}|[০-৯]{1,2})\s*(?:marks?|মার্ক|মাকর্|নম্বর)\s*\)"
        for k in ("text_en", "text_bn"):
            w = re.search(words, p[k])
            if w:
                p["marks"] = int(w.group(1).translate(BN_DIGITS))
                p[k] = re.sub(r"\s*" + words, "", p[k]).strip()
        points = r"[\[{(]\s*(?:পূর্ণমান|পয়েন্ট)?\s*(\d{1,2}|[০-৯]{1,2})\s*(?:points?|পয়েন্ট)?\s*[\]})]\s*$"
        if has_points:
            for k in ("text_en", "text_bn"):
                w = re.search(points, p[k])
                if w:
                    p["marks"] = int(w.group(1).translate(BN_DIGITS))
                    p[k] = p[k][:w.start()].strip()
        m = None if has_points else re.search(mark, p["text_bn"] + " " + p["text_en"])
        if m:
            p["marks"] = sum(int(x) for x in re.findall(r"\d+", m.group(1)))
            for k in ("text_bn", "text_en"):
                p[k] = re.sub(r"\s*" + mark, "", p[k]).strip()
    for k in ("text_bn", "text_en"):
        p[k] = re.sub(r"\s*সমস্যা\s*[০-৯]+\s*এর চিত্র\s*/\s*Figure of Problem\s*\d+", "", p[k]).strip()
    if p.pop("union", False) and len(p["figures"]) > 1:      # one figure drawn as separate parts
        first = p["figures"][0]
        box = pymupdf.Rect(first["rect"])
        for f in p["figures"][1:]:
            if f["page"] == first["page"]:
                box |= pymupdf.Rect(f["rect"])
        # take in the small labels drawn between and above the parts
        p["figures"] = [{"page": first["page"], "rect": [round(v, 2) for v in box + (0, -16, 0, 0)]}]
    for k, f in enumerate(p["figures"], 1):
        page = doc.doc[f["page"] - 1]
        r = pymupdf.Rect(f["rect"]) + (-pad, -pad, pad, pad)
        where = "national" if p["round"] == "national" else f"{p['round']}_{p['set_slug']}"
        name = f"{p['year']}_{where}_{p['category']}_q{p['no']:02d}_fig{k}.png"
        page.get_pixmap(clip=r & page.rect, dpi=220).save(os.path.join(fig_dir, name))
        f["file"] = name
    p["flags"] = sorted(p["flags"])


def main(year):
    fig_dir = os.path.join(ROOT, "figures", year)
    os.makedirs(fig_dir, exist_ok=True)
    for f in os.listdir(fig_dir):
        os.remove(os.path.join(fig_dir, f))
    problems, meta, docs = [], {}, {}
    for job in JOBS[year]:
        job = dict(job, year=year)
        path = os.path.join(ROOT, "sources", year, job["file"])
        doc = docs.get(path) or docs.setdefault(path, Doc(path))
        pages = job.get("pages") or range(len(doc.doc))
        doc.gap = job.get("gap")
        doc.small = job.get("small")                       # size below which a glyph is a script
        got = {"table": table_job, "list": list_job, "pairs": pairs_job}[job["layout"]](doc, job, pages)
        for cat, rnd, src, dst in job.get("move_figs", []):      # figure printed under a later row
            at = {p["no"]: p for p in got if p["category"] == cat and p["round"] == rnd}
            at[dst]["figures"] += at[src]["figures"]
            at[src]["figures"] = []
        for p in got:
            p["points"] = job.get("points", False)
            p["pad"] = job.get("pad", 3)
            p["union"] = p["no"] in job.get("union_figs", {}).get(p["category"], [])
            finish(p, doc, fig_dir)
        for r, c in dict.fromkeys((p["round"], p["category"]) for p in got):
            n = [p for p in got if p["category"] == c and p["round"] == r]
            print(f"  {r:10} {n[0]['set_slug']:16} {c:8} {len(n):3} "
                  f"numbers {','.join(str(p['no']) for p in n)}")
        if job.get("round") == "national" or job["layout"] == "pairs":
            for c in ("primary", "junior"):
                total = sum(p["marks"] or 0 for p in got if p["category"] == c and p["round"] == "national")
                meta[c] = dict(job.get("meta", {}).get(c, {}), total_marks=total or None)
        problems += got
    json.dump({"problems": problems, "national_meta": meta},
              open(os.path.join(HERE, f"raw_{year}.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    print(year, "problems:", len(problems), "figures:", sum(len(p["figures"]) for p in problems))


if __name__ == "__main__":
    for y in sys.argv[1:]:
        main(y)
