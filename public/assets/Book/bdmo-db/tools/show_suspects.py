"""Print only the problems qa_checks flags (ignoring a bare missing end mark).
usage: python -I -X utf8 show_suspects.py raw.json [start] [count]"""
import json, os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from qa_checks import check
data = json.load(open(sys.argv[1], encoding="utf-8"))["problems"]
rows = [(p, [w for w in check(p) if w not in ("bn-end", "en-end")]) for p in data]
rows = [(p, w) for p, w in rows if w]
seen, uniq = {}, []
for p, w in rows:                       # regional sets repeat problems: show each text once
    k = (p["text_bn"], p["text_en"])
    if k in seen:
        seen[k].append(f"{p['category']}|{p['set_slug']}|{p['no']}")
        continue
    seen[k] = []
    uniq.append((p, w))
rows = uniq
start = int(sys.argv[2]) if len(sys.argv) > 2 else 0
count = int(sys.argv[3]) if len(sys.argv) > 3 else 999
print("suspects:", len(rows))
for p, w in rows[start:start + count]:
    print(f"### {p['category']}|{p['set_slug']}|{p['no']} p{p['page']} {w}")
    print("BN:", p["text_bn"])
    print("EN:", p["text_en"])
    if seen[(p["text_bn"], p["text_en"])]:
        print("ALSO:", " ".join(seen[(p["text_bn"], p["text_en"])]))
