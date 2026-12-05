"""Put the statistics into ../bdmo-topic-map.html.   usage: python -I -X utf8 tools/update_topic_map.py
Run tools/topic_stats.py first.  Rewrites only the parts of the page between the STATS markers;
their sources are tools/page/stats_section.html, stats.css and stats.js."""
import json
import os
import sys

TOOLS = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(TOOLS)
BOOK = os.path.dirname(ROOT)
sys.path.insert(0, TOOLS)
from build_report import topic_map                      # noqa: E402
from check_db import walk                               # noqa: E402
from concepts import AREAS, CONCEPTS                    # noqa: E402
from tips import TIPS                                   # noqa: E402
from tips_en import TIPS_EN                             # noqa: E402
from topic_stats import balanced, load                  # noqa: E402

ROUND_NAMES = {"selection": ("বাছাই", "Selection"), "regional": ("আঞ্চলিক", "Regional"),
               "divisional": ("বিভাগীয়", "Divisional"), "national": ("জাতীয়", "National")}
# topics whose tier was changed because of the counts
MOVED = {"p23": ("পেপারে ঘন ঘন আসে বলে “সেরা ফলাফল” থেকে “উচিত” স্তরে তোলা",
                 "Moved from Best to Should because it turns up in so many papers")}
KEEP = ("share", "main", "ci", "presence", "years_seen", "rounds", "per_year", "national", "trend", "place", "band")


def rounded(x):
    if isinstance(x, float):
        return round(x, 4)
    if isinstance(x, (list, tuple)):
        return [rounded(v) for v in x]
    if isinstance(x, dict):
        return {k: rounded(v) for k, v in x.items()}
    return x


def data():
    assert set(TIPS) == set(TIPS_EN)
    s = json.load(open(os.path.join(ROOT, "topic-stats.json"), encoding="utf-8"))
    db = json.load(open(os.path.join(ROOT, "bdmo-questions.json"), encoding="utf-8"))
    Q = {q["id"]: q for *_, q in walk(db)}
    tm = topic_map()
    _, rows, _ = load()
    out = dict(years=s["years"], areas=AREAS, concepts={k: v[:3] for k, v in CONCEPTS.items()}, cats={}, q={},
               tips={k: list(TIPS[k]) + list(TIPS_EN[k]) for k in TIPS}, must={}, moved=MOVED,
               sameTwoYears=sum(s["same_wording_in_two_years"].values()),
               twins={y: [len(v["pairs"]), v["junior"]] for y, v in s["twins"].items()})
    printed = unchecked = 0
    for cat, c in s["cats"].items():
        slot = 3 if cat == "primary" else 4
        printed += c["printed"]
        unchecked += c["review"].get("auto-extracted, automated checks only", 0)
        concepts = {}
        for k, v in c["concepts"].items():
            concepts[k] = {f: v[f] for f in KEEP}
            concepts[k]["examples"] = v["examples"][:2]
            for qid in v["examples"][:2]:
                q = Q[qid]
                bn, en = ROUND_NAMES[qid.split("-")[2]]
                out["q"][qid] = [" ".join(q["text_bn"].split()), " ".join(q["text_en"].split()), bn, en]
        topics = {t: dict(share=v["share"], presence=v["presence"], national=v["national"], band=v["band"],
                          concepts=v["concepts"]) for t, v in c["topics"].items()}
        out["cats"][cat] = dict({k: c[k] for k in ("printed", "distinct", "papers", "order", "coverage", "backtest",
                                                    "slots")},
                                areas={a: {f: v[f] for f in KEEP} for a, v in c["areas"].items()},
                                concepts=concepts, topics=topics)
        must = {t for t, r in tm.items() if t[0] == cat[0] and r[2] == "must"}
        mine = [r for r in rows if r["cat"] == cat]
        inside = lambda r: CONCEPTS[r["tags"][0]][slot] in must          # noqa: E731
        out["must"][cat] = [balanced(mine, s["years"], inside),
                            balanced([r for r in mine if r["round"] == "national"], s["years"], inside)]
    out["total"] = printed
    out["method"] = dict(samples=s["left_out"], printed=printed, unchecked=unchecked)
    return rounded(out)


def between(page, start, end, body):
    a, b = page.index(start) + len(start), page.index(end)
    return page[:a] + "\n" + body.strip("\n") + "\n" + page[b:]


def main():
    path = os.path.join(BOOK, "bdmo-topic-map.html")
    page = open(path, encoding="utf-8").read()
    part = lambda name: open(os.path.join(TOOLS, "page", name), encoding="utf-8").read()   # noqa: E731
    page = between(page, "<!--STATS:section-->", "<!--/STATS:section-->", part("stats_section.html"))
    page = between(page, "/*STATS:css*/", "/*/STATS:css*/", part("stats.css"))
    page = between(page, "/*STATS:js*/", "/*/STATS:js*/", part("stats.js"))
    blob = json.dumps(data(), ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")
    page = between(page, "<!--STATS:data-->", "<!--/STATS:data-->",
                   f'<script type="application/json" id="statsData">{blob}</script>')
    open(path, "w", encoding="utf-8", newline="\n").write(page)
    print(f"wrote {path}: {len(page) / 1e3:.0f} KB, data {len(blob) / 1e3:.0f} KB")


if __name__ == "__main__":
    main()
