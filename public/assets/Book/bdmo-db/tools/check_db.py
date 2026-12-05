"""Consistency checks over bdmo-questions.json.   usage: python -I -X utf8 tools/check_db.py"""
import collections
import json
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def walk(db):
    for year, y in db["years"].items():
        for cat in ("primary", "junior"):
            for rnd, v in y.get(cat, {}).items():
                if rnd == "national":
                    for q in v["questions"]:
                        yield year, cat, rnd, "national", q
                else:
                    for slug, s in v.items():
                        for q in s["questions"]:
                            yield year, cat, rnd, slug, q


def main():
    db = json.load(open(os.path.join(ROOT, "bdmo-questions.json"), encoding="utf-8"))
    ids, used, bad = collections.Counter(), set(), collections.defaultdict(list)
    table = collections.defaultdict(collections.Counter)
    for year, cat, rnd, slug, q in walk(db):
        ids[q["id"]] += 1
        t = table[year]
        t["questions"] += 1
        t[cat] += 1
        t["figures"] += len(q["figures"])
        t["notes"] += bool(q.get("note"))
        t[q["review"]] += 1
        t["flagged"] += bool(q["check_flags"])
        both = q["text_bn"] + " " + q["text_en"]
        if not q["text_bn"] or not q["text_en"]:
            bad["empty text"].append(q["id"])
        if re.search("[\ufffd\ue000-\uf8ff]", both):
            bad["unmapped character"].append(q["id"])
        if not re.search("[ঀ-৿]", q["text_bn"]) and re.search("[A-Za-z]{4}", q["text_bn"]):
            bad["no Bangla in text_bn"].append(q["id"])
        if re.search("[ঀ-৿]{3}", q["text_en"]):
            bad["Bangla inside text_en"].append(q["id"])
        if not os.path.isfile(os.path.join(ROOT, q["source_file"])):
            bad["source file missing"].append(q["id"])
        for f in q["figures"]:
            used.add(f)
            if not os.path.exists(os.path.join(ROOT, f)):
                bad["figure file missing"].append(f)
    bad["duplicate id"] = [i for i, n in ids.items() if n > 1]
    for d, _, files in os.walk(os.path.join(ROOT, "figures")):
        for f in files:
            rel = os.path.relpath(os.path.join(d, f), ROOT).replace("\\", "/")
            if rel not in used:
                bad["figure file nobody refers to"].append(rel)
    for year in sorted(table, reverse=True):
        print(year, dict(table[year]))
    print("total questions:", sum(t["questions"] for t in table.values()),
          " figures:", sum(t["figures"] for t in table.values()))
    for k, v in bad.items():
        if v:
            print(f"!! {k}: {len(v)}", v[:12])


if __name__ == "__main__":
    main()
