"""Print extracted problems compactly: python -I -X utf8 show_raw.py raw.json [category] [set_slug]"""
import json
import sys

data = json.load(open(sys.argv[1], encoding="utf-8"))
cat = sys.argv[2] if len(sys.argv) > 2 else None
st = sys.argv[3] if len(sys.argv) > 3 else None
for p in data["problems"]:
    if cat and p["category"] != cat:
        continue
    if st and p["set_slug"] != st:
        continue
    print(f"--- {p['category']} {p['set_slug']} Q{p['no']} p{p['page']} marks={p['marks']} flags={p['flags']} figs={[f['file'] for f in p['figures']]}")
    print("BN:", p["text_bn"])
    print("EN:", p["text_en"])
