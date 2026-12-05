"""Survey the Bangla glyphs of many PDFs: font build, glyph names, and which glyphs still lack
a Unicode label.  usage: python -I -X utf8 glyph_inventory.py <folder> [folder...]"""
import collections
import io
import os
import sys

import pymupdf
from fontTools.ttLib import TTFont

pymupdf.TOOLS.set_subset_fontnames(True)
BANGLA = ("Kalpurush", "SolaimanLipi", "SolaimanLipiNormal", "ShonarBangla", "Shonar Bangla", "Nikosh", "NikoshBAN")


def main(roots):
    for root in roots:
        stats = collections.defaultdict(lambda: collections.Counter())
        gids = collections.defaultdict(set)
        for dp, _, files in os.walk(root):
            for f in files:
                if not f.endswith(".pdf"):
                    continue
                d = pymupdf.open(os.path.join(dp, f))
                xref = {x[3]: (x[0], x[1], x[2]) for p in d for x in p.get_fonts(full=True)}
                cache = {}
                for p in d:
                    for sp in p.get_texttrace():
                        fam = sp["font"].split("+")[-1].split("-")[0]
                        if fam not in BANGLA:
                            continue
                        info = xref.get(sp["font"])
                        if not info:
                            stats[fam]["noxref"] += len(sp["chars"])
                            continue
                        if info[0] not in cache:
                            buf = d.extract_font(info[0])[3]
                            try:
                                t = TTFont(io.BytesIO(buf))
                                cache[info[0]] = t.getGlyphOrder()
                            except Exception as e:
                                cache[info[0]] = None
                        go = cache[info[0]]
                        stats[fam][f"fmt:{info[1]}/{info[2]}"] += len(sp["chars"])
                        for c in sp["chars"]:
                            if c[1] < 0:
                                continue
                            n = go[c[1]] if go and c[1] < len(go) else None
                            kind = "none" if n is None else "uni" if n.startswith("uni") else "glyphNNN" if n.startswith("glyph") else "named"
                            stats[fam][kind] += 1
                            if kind in ("glyphNNN", "none", "named"):
                                gids[(fam, kind)].add(c[1])
        print("=====", root)
        for fam, c in stats.items():
            print(" ", fam, dict(c))
        for k, v in gids.items():
            print("   ", k, len(v), "max gid", max(v))


if __name__ == "__main__":
    main(sys.argv[1:])
