"""Build a family-wide glyph-id table from all source PDFs and render sheets of glyphs that
still need a label.  The BdMO PDFs keep the original glyph ids of each font in their subsets.

usage: python -I -X utf8 glyph_table.py <sheet_out_dir> <folder> [folder...]
writes tools/glyph_uni.json : {family: {gid: unicode}} taken from uniXXXX glyph names
"""
import collections
import io
import json
import os
import re
import sys

import pymupdf
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.ttLib import TTFont

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
from kalpurush_glyphs import LABELS, SHONAR, family_of, TABLES  # noqa: E402

pymupdf.TOOLS.set_subset_fontnames(True)


def main(out, roots):
    uni = collections.defaultdict(dict)
    occ = collections.defaultdict(list)
    outline, fallback = {}, collections.defaultdict(collections.Counter)
    docs = {}
    for root in roots:
        for dp, _, files in os.walk(root):
            for f in sorted(files):
                if not f.endswith(".pdf"):
                    continue
                path = os.path.join(dp, f)
                d = docs[path] = pymupdf.open(path)
                xref = {x[3]: x[0] for p in d for x in p.get_fonts(full=True)}
                cache = {}
                for pn, p in enumerate(d):
                    for sp in p.get_texttrace():
                        fam = family_of(sp["font"])
                        if not fam:
                            continue
                        x = xref.get(sp["font"])
                        if x is not None and x not in cache:
                            try:
                                t = TTFont(io.BytesIO(d.extract_font(x)[3]))
                                cache[x] = (t, t.getGlyphOrder(), t.getGlyphSet())
                            except Exception:
                                cache[x] = None
                        font = cache.get(x)
                        for c in sp["chars"]:
                            g = c[1]
                            if g < 0:
                                continue
                            key = (fam, g)
                            fallback[key][chr(c[0])] += 1
                            if len(occ[key]) < 60:
                                occ[key].append((path, pn, c[3]))
                            if not font or g >= len(font[1]):
                                continue
                            t, go, gs = font
                            name = go[g]
                            if re.fullmatch(r"uni(?:[0-9A-F]{4})+", name):
                                h = name[3:]
                                uni[fam][g] = "".join(chr(int(h[i:i + 4], 16)) for i in range(0, len(h), 4))
                            if key not in outline:
                                pen = SVGPathPen(gs)
                                gs[name].draw(pen)
                                if pen.getCommands():
                                    outline[key] = (pen.getCommands(), t["head"].unitsPerEm)
    json.dump({k: {str(g): u for g, u in v.items()} for k, v in uni.items()},
              open(os.path.join(HERE, "glyph_uni.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=0)

    todo = []
    for key in occ:
        fam, g = key
        if g in uni[fam] or g in TABLES.get(fam, {}):
            continue
        s = "".join(fallback[key])
        if all(ord(ch) < 128 or ch in "‘’“”–—…‌‍।" for ch in s):
            continue
        todo.append(key)
    todo.sort()
    for fam in sorted({k[0] for k in todo}):
        keys = [k for k in todo if k[0] == fam]
        print(fam, len(keys), " ".join(f"{g}:{sum(fallback[(fam, g)].values())}:{''.join(u for u, _ in fallback[(fam, g)].most_common(2))}" for _, g in keys))
        COLS, CW, CH, PER = 4, 300, 74, 48
        for s in range(0, len(keys), PER):
            chunk = keys[s:s + PER]
            doc = pymupdf.open()
            pg = doc.new_page(width=COLS * CW, height=((len(chunk) + COLS - 1) // COLS) * CH)
            for i, key in enumerate(chunk):
                x0, y0 = (i % COLS) * CW, (i // COLS) * CH
                pg.draw_rect(pymupdf.Rect(x0, y0, x0 + CW, y0 + CH), color=(.75, .75, .75), width=.6)
                pg.insert_text((x0 + 3, y0 + 11), str(key[1]), fontsize=10, color=(1, 0, 0))
                if key in outline:
                    path, upm = outline[key]
                    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" width="140" height="120" viewBox="{-upm * 0.7:.0f} {-upm:.0f} {upm * 2.1:.0f} {upm * 1.6:.0f}">'
                           f'<path transform="scale(1,-1)" d="{path}"/></svg>')
                    sd = pymupdf.open("svg", svg.encode())
                    pg.show_pdf_page(pymupdf.Rect(x0 + 8, y0 + 8, x0 + 80, y0 + CH - 2), pymupdf.open("pdf", sd.convert_to_pdf()), 0)
                seen, k = set(), 0
                for path_, pn, bb in occ[key]:
                    if (path_, pn) in seen:
                        continue
                    seen.add((path_, pn))
                    r = pymupdf.Rect(bb)
                    clip = pymupdf.Rect(r.x0 - 22, r.y0 - 1, r.x0 + 30, r.y1 + 1)
                    pix = docs[path_][pn].get_pixmap(clip=clip, dpi=220)
                    rx = x0 + 85 + k * 105
                    tr = pymupdf.Rect(rx, y0 + 6, rx + 100, y0 + CH - 10)
                    pg.insert_image(tr, pixmap=pix, keep_proportion=True)
                    scale = min(tr.width / clip.width, tr.height / clip.height)
                    ox = tr.x0 + (tr.width - clip.width * scale) / 2
                    mx = ox + (r.x0 - clip.x0) * scale
                    pg.draw_line((mx, y0 + CH - 7), (mx + max(r.width, 3) * scale, y0 + CH - 7), color=(1, 0, 0), width=1.5)
                    k += 1
                    if k == 2:
                        break
            pg.get_pixmap(dpi=96).save(os.path.join(out, f"{fam}{s // PER + 1}.png"))
            print("sheet", f"{fam}{s // PER + 1}.png", len(chunk))


if __name__ == "__main__":
    main(sys.argv[1], sys.argv[2:])
