"""One summary line per PDF: pages, text amount, images, producer, font families, first words.
usage: python -I -X utf8 probe_pdf.py <folder> [folder...]"""
import collections
import os
import sys

import pymupdf

for root in sys.argv[1:]:
    for dp, _, files in os.walk(root):
        for f in sorted(files):
            if not f.lower().endswith(".pdf"):
                continue
            d = pymupdf.open(os.path.join(dp, f))
            fams = collections.Counter()
            chars = imgs = 0
            for p in d:
                chars += len(p.get_text())
                imgs += len(p.get_images())
                for sp in p.get_texttrace():
                    fams[sp["font"].split("+")[-1]] += len(sp["chars"])
            head = " ".join(d[0].get_text().split())[:150]
            print(f"{os.path.basename(root)}/{f} | pages {len(d)} chars {chars} imgs {imgs} | {d.metadata.get('producer', '')[:30]} | "
                  f"{dict(fams.most_common(5))}\n    {head}")
