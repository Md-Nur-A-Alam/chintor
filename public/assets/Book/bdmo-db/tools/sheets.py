"""Visual checks.
  figs  <raw.json> <figures_dir> <out_prefix>     contact sheets of every cropped figure
  crops <raw.json> <pdf_dir> <out_png> key [key]  page area of problems; key = category|set|no
"""
import json
import os
import sys

import pymupdf


def figs(raw, fig_dir, out):
    data = json.load(open(raw, encoding="utf-8"))["problems"]
    items = [(f["file"], f"{p['category'][0]} {p['set_slug']} q{p['no']} f{i}")
             for p in data for i, f in enumerate(p["figures"], 1)]
    cols, per, cw, ch = 6, 36, 260, 230
    for s in range(0, len(items), per):
        chunk = items[s:s + per]
        doc = pymupdf.open()
        pg = doc.new_page(width=cols * cw, height=((len(chunk) + cols - 1) // cols) * ch)
        for i, (f, label) in enumerate(chunk):
            x, y = (i % cols) * cw, (i // cols) * ch
            pg.draw_rect(pymupdf.Rect(x, y, x + cw, y + ch), color=(.7, .7, .7), width=.6)
            pg.insert_text((x + 4, y + 13), label, fontsize=11, color=(1, 0, 0))
            pg.insert_image(pymupdf.Rect(x + 5, y + 18, x + cw - 5, y + ch - 5), filename=os.path.join(fig_dir, f))
        pg.get_pixmap(dpi=62).save(f"{out}{s // per + 1}.png")
        print(f"{out}{s // per + 1}.png", len(chunk))
    print("total", len(items))


def crops(raw, pdf_dir, out, keys):
    data = json.load(open(raw, encoding="utf-8"))["problems"]
    pics = []
    for k in keys:
        cat, st, no = k.split("|")
        p = next(p for p in data if (p["category"], p["set_slug"], str(p["no"])) == (cat, st, no))
        name = p.get("source")
        if not name:
            kind = "National" if p["round"] == "national" else cat.title()
            name = f"BdMO {p['year']} - {kind}.pdf"
        page = pymupdf.open(os.path.join(pdf_dir, name))[p["page"] - 1]
        y0, y1 = p.get("yrange") or (0, page.rect.height)
        clip = pymupdf.Rect(30, max(0, y0 - 4), page.rect.width - 30, min(page.rect.height, y1 + 4))
        pics.append((k, page.get_pixmap(clip=clip, dpi=80)))
    w = max(p.width for _, p in pics)
    doc = pymupdf.open()
    pg = doc.new_page(width=w, height=sum(p.height + 16 for _, p in pics))
    y = 0
    for k, pm in pics:
        pg.insert_text((4, y + 12), k, fontsize=11, color=(1, 0, 0))
        pg.insert_image(pymupdf.Rect(0, y + 16, pm.width, y + 16 + pm.height), pixmap=pm)
        y += pm.height + 16
    pg.get_pixmap(dpi=72).save(out)


if __name__ == "__main__":
    if sys.argv[1] == "figs":
        figs(*sys.argv[2:5])
    else:
        crops(sys.argv[2], sys.argv[3], sys.argv[4], sys.argv[5:])
