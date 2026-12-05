"""Statistics behind the topic map and the analysis report.   usage: python -I -X utf8 tools/topic_stats.py

Reads bdmo-questions.json and writes topic-stats.json.  Definitions:
- The 2019 "sample" sets are practice papers, so they are left out of every figure here.
- A "share" is worked out inside each year first and then averaged over the years, so that a year with
  38 regional sets does not outweigh a year with one.
- "Paper presence" is the chance that one regional paper holds the topic (years with several regional sets).
- Intervals come from resampling distinct questions inside each year (repeated printings stay together).
"""
import collections
import difflib
import json
import os
import random
import re
import statistics
import sys

TOOLS = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(TOOLS)
sys.path.insert(0, TOOLS)
from build_analysis import look, same_picture, wording   # noqa: E402
from check_db import walk                                 # noqa: E402
from concepts import AREAS, CONCEPTS                      # noqa: E402

CATS = ("primary", "junior")
ROUND3 = {"selection": "selection", "regional": "regional", "divisional": "regional", "national": "national"}
PRESENCE_YEARS = ("2019", "2023", "2024", "2026")
EARLY, RECENT = ("2019", "2020", "2021", "2022"), ("2023", "2024", "2026")
BN_DIGITS = str.maketrans("০১২৩৪৫৬৭৮৯", "0123456789")
DRAWS = 2000


def load():
    db = json.load(open(os.path.join(ROOT, "bdmo-questions.json"), encoding="utf-8"))
    rows, groups, n = [], {}, 0
    for year, cat, rnd, slug, q in walk(db):
        if slug.startswith("sample-"):
            continue
        looks = [look(f) for f in q["figures"]]
        found = None
        for other, g in groups.setdefault(wording(q), []):
            if not looks or not other or same_picture(looks, other):
                found = g
                break
        if found is None:
            found, n = n, n + 1
            groups[wording(q)].append((looks, found))
        rows.append(dict(year=year, cat=cat, round=ROUND3[rnd], rnd=rnd, slug=slug, g=found, q=q,
                         tags=q["concepts"]))
    papers = collections.defaultdict(list)
    for r in rows:
        papers[(r["year"], r["cat"], r["rnd"], r["slug"])].append(r)
    for members in papers.values():
        for r in members:
            r["size"] = len(members)
    return db, rows, papers


def mean(values):
    values = list(values)
    return sum(values) / len(values) if values else 0.0


def balanced(rows, years, hit):
    """Year-balanced share of the printed questions for which hit(row) is true."""
    out = []
    for y in years:
        mine = [r for r in rows if r["year"] == y]
        if mine:
            out.append(sum(1 for r in mine if hit(r)) / len(mine))
    return mean(out)


def bootstrap(rows, years, keys, tagsof):
    """For every key: DRAWS year-balanced shares (all years, recent minus early)."""
    per_year = {}
    for y in years:
        grouped = {}
        for r in rows:
            if r["year"] == y:
                g = grouped.setdefault(r["g"], [0, tagsof(r)])
                g[0] += 1
        per_year[y] = list(grouped.values())
    rng = random.Random(2027)
    every = {k: [] for k in keys}
    change = {k: [] for k in keys}
    for _ in range(DRAWS):
        shares = {}
        for y in years:
            pool = per_year[y]
            total, count = 0, collections.Counter()
            for w, tags in rng.choices(pool, k=len(pool)):
                total += w
                for t in tags:
                    count[t] += w
            shares[y] = {t: c / total for t, c in count.items()}
        for k in keys:
            every[k].append(mean(shares[y].get(k, 0) for y in years))
            change[k].append(mean(shares[y].get(k, 0) for y in RECENT if y in shares)
                             - mean(shares[y].get(k, 0) for y in EARLY if y in shares))
    return every, change


def span(values, low=0.05, high=0.95):
    s = sorted(values)
    return [s[int(low * (len(s) - 1))], s[int(high * (len(s) - 1))]]


def band(share, presence):
    """How often a topic turns up, in words."""
    if share >= 0.08 or presence >= 0.50:
        return "often"
    if share >= 0.04 or presence >= 0.25:
        return "regular"
    if share >= 0.01 or presence >= 0.08:
        return "sometimes"
    return "rare"


def position_of(r):
    """0 = first question of its paper, 1 = last; only for regional and national papers of normal length."""
    if r["round"] == "selection" or not 7 <= r["size"] <= 14:
        return None
    return (r["q"]["no"] - 1) / (r["size"] - 1)


def examples(rows, hit, want=4):
    """Read-through questions where the topic is the main idea: easy to hard by place in the paper, newest first."""
    seen, pool = set(), []
    for r in rows:
        q = r["q"]
        if not hit(r) or r["g"] in seen or q["review"].startswith("auto-extracted, automated"):
            continue
        if len(q["text_en"]) > 330 or q.get("note") or q["figures"] or re.search("চিত্র|ছবি", q["text_bn"]):
            continue
        seen.add(r["g"])
        pool.append(r)
    pool.sort(key=lambda r: (-int(r["year"]), position_of(r) or 0.5))
    picked, years = [], collections.Counter()
    for r in pool:
        if years[r["year"]] < 2:
            picked.append(r)
            years[r["year"]] += 1
        if len(picked) == want:
            break
    picked.sort(key=lambda r: (position_of(r) if position_of(r) is not None else 0.0))
    return [r["q"]["id"] for r in picked]


def measure(rows, papers, years, keys, tagsof, mainof):
    every, change = bootstrap(rows, years, keys, tagsof)
    regional = [m for k, m in papers.items()
                if m[0]["cat"] == rows[0]["cat"] and m[0]["round"] == "regional" and k[0] in PRESENCE_YEARS]
    national = [r for r in rows if r["round"] == "national"]
    nat_distinct = len({r["g"] for r in national})
    out = {}
    for k in keys:
        hit = lambda r: k in tagsof(r)                      # noqa: E731
        mine = [r for r in rows if hit(r)]
        share = balanced(rows, years, hit)
        presence = mean(mean(any(hit(r) for r in m) for m in regional if m[0]["year"] == y) for y in PRESENCE_YEARS)
        places = {}
        for r in mine:
            p = position_of(r)
            if p is not None and mainof(r) == k:
                places.setdefault(r["g"], []).append(p)
        medians = [mean(v) for v in places.values()]
        delta = balanced(rows, RECENT, hit) - balanced(rows, EARLY, hit)
        lo, hi = span(change[k])
        trend = "up" if lo > 0 and delta >= 0.02 else "down" if hi < 0 and delta <= -0.02 else "flat"
        out[k] = dict(
            share=share, main=balanced(rows, years, lambda r: mainof(r) == k), ci=span(every[k]),
            distinct=len({r["g"] for r in mine}), printed=len(mine), presence=presence,
            per_year={y: balanced(rows, (y,), hit) for y in years},
            years_seen=len({r["year"] for r in mine}),
            rounds={x: balanced([r for r in rows if r["round"] == x], years, hit)
                    for x in ("selection", "regional", "national")},
            national=[len({r["g"] for r in national if hit(r)}), nat_distinct],
            early=balanced(rows, EARLY, hit), recent=balanced(rows, RECENT, hit),
            delta=delta, delta_ci=[lo, hi], trend=trend,
            place=statistics.median(medians) if len(medians) >= 8 else None, place_n=len(medians),
            band=band(share, presence), examples=examples(rows, lambda r: mainof(r) == k))
        if len(out[k]["examples"]) < 3:             # a topic that is mostly a second idea: show those instead
            more = [i for i in examples(rows, hit, 8) if i not in out[k]["examples"]]
            out[k]["examples"] = (out[k]["examples"] + more)[:4]
    return out


def coverage(rows, years, order):
    """After studying the first n topics of `order`: share of questions whose main topic, or every topic, is covered."""
    steps, have = [], set()
    for k in order:
        have.add(k)
        steps.append([balanced(rows, years, lambda r: r["tags"][0] in have),
                      balanced(rows, years, lambda r: set(r["tags"]) <= have)])
    return steps


def ranked(rows, years):
    score = {k: balanced(rows, years, lambda r: k in r["tags"]) + balanced(rows, years, lambda r: r["tags"][0] == k)
             for k in CONCEPTS}
    return sorted(CONCEPTS, key=lambda k: (-score[k], k))


def repeats(rows):
    """Questions that came back in a later year, word for word or nearly so."""
    first = {}
    for r in rows:
        first.setdefault((r["g"], r["year"]), r)
    items = list(first.values())
    clean = []
    for r in items:
        text = re.sub(r"\s+", " ", r["q"]["text_en"].lower()).strip()
        clean.append((r, text, re.sub(r"\d+", "#", text)))
    pairs = []
    for i, (a, ta, sa) in enumerate(clean):
        for b, tb, sb in clean[i + 1:]:
            if a["year"] == b["year"] or min(len(ta), len(tb)) < 40 or abs(len(sa) - len(sb)) > 0.25 * len(sa):
                continue
            m = difflib.SequenceMatcher(None, sa, sb, autojunk=False)
            if m.real_quick_ratio() < 0.86 or m.quick_ratio() < 0.86 or m.ratio() < 0.86:
                continue
            same = re.findall(r"\d+", ta) == re.findall(r"\d+", tb) and difflib.SequenceMatcher(
                None, ta, tb, autojunk=False).ratio() >= 0.95
            x, y = sorted((a, b), key=lambda r: r["year"])
            pairs.append(dict(old=x["q"]["id"], new=y["q"]["id"], kind="same" if same else "variant",
                              score=round(m.ratio(), 3)))
    return pairs


def twins(rows, year):
    """Junior questions of a year that the Primary paper of that year also had, as they are or with new numbers."""
    side = {}
    for cat in CATS:
        got = {}
        for r in rows:
            if r["year"] == year and r["cat"] == cat:
                text = re.sub(r"\s+", " ", r["q"]["text_en"].lower()).strip()
                got.setdefault(r["g"], (r["q"]["id"], re.sub(r"\d+", "#", text)))
        side[cat] = got
    found = []
    for g, (qid, text) in side["junior"].items():
        if g in side["primary"]:
            found.append((side["primary"][g][0], qid, "same"))
            continue
        for other_id, other in side["primary"].values():
            if min(len(text), len(other)) >= 40:
                m = difflib.SequenceMatcher(None, other, text, autojunk=False)
                if m.real_quick_ratio() >= 0.86 and m.quick_ratio() >= 0.86 and m.ratio() >= 0.86:
                    found.append((other_id, qid, "same" if other == text else "near"))
                    break
    return dict(pairs=found, junior=len(side["junior"]))


def main():
    db, rows, papers = load()
    years = sorted({r["year"] for r in rows})
    out = dict(years=years, presence_years=list(PRESENCE_YEARS), recent=list(RECENT), early=list(EARLY),
               left_out=sum(1 for *_, slug, q in walk(db) if slug.startswith("sample-")), cats={})
    for cat in CATS:
        mine = [r for r in rows if r["cat"] == cat]
        side = cat[0]
        slot = 3 if cat == "primary" else 4                 # topic-map id inside CONCEPTS

        c = dict(printed=len(mine), distinct=len({r["g"] for r in mine}),
                 papers=sum(1 for m in papers.values() if m[0]["cat"] == cat),
                 per_year={y: dict(printed=sum(r["year"] == y for r in mine),
                                   distinct=len({r["g"] for r in mine if r["year"] == y}),
                                   papers=sum(1 for k, m in papers.items() if k[0] == y and m[0]["cat"] == cat))
                           for y in years},
                 round_n={x: len({r["g"] for r in mine if r["round"] == x}) for x in
                          ("selection", "regional", "national")})

        area_of = lambda r: CONCEPTS[r["tags"][0]][0]       # noqa: E731
        c["areas"] = measure(mine, papers, years, list(AREAS), lambda r: [area_of(r)], area_of)
        c["concepts"] = measure(mine, papers, years, list(CONCEPTS), lambda r: r["tags"], lambda r: r["tags"][0])

        ids = collections.defaultdict(list)
        for tag, v in CONCEPTS.items():
            ids[v[slot]].append(tag)
        mapped = lambda r: list(dict.fromkeys(CONCEPTS[t][slot] for t in r["tags"]))   # noqa: E731
        c["topics"] = measure(mine, papers, years, sorted(ids), mapped, lambda r: CONCEPTS[r["tags"][0]][slot])
        for tid, v in c["topics"].items():
            v["concepts"] = ids[tid]
        assert all(t.startswith(side) for t in ids)

        order = ranked(mine, years)
        c["order"] = order
        c["coverage"] = coverage(mine, years, order)
        past = [y for y in years if y != "2026"]
        train = ranked([r for r in mine if r["year"] != "2026"], past)
        c["backtest"] = coverage(mine, ("2026",), train)

        # which areas sit where in an 8-question regional paper
        eight = [r for r in mine if r["round"] == "regional" and r["size"] == 8 and r["year"] in PRESENCE_YEARS]
        c["slots"] = []
        for no in range(1, 9):
            at = [r for r in eight if r["q"]["no"] == no]
            c["slots"].append({a: balanced(at, PRESENCE_YEARS, lambda r: area_of(r) == a) for a in AREAS})

        distinct = {}
        for r in mine:
            distinct.setdefault(r["g"], r)
        pair_n, single = collections.Counter(), collections.Counter()
        for r in distinct.values():
            tags = sorted(set(r["tags"]))
            single.update(tags)
            pair_n.update((a, b) for i, a in enumerate(tags) for b in tags[i + 1:])
        total = len(distinct)
        c["pairs"] = [[a, b, n, round(n * total / (single[a] * single[b]), 2)]
                      for (a, b), n in pair_n.most_common(14)]

        c["tags_per_question"] = mean(len(r["tags"]) for r in distinct.values())
        c["multi_area"] = mean(len({CONCEPTS[t][0] for t in r["tags"]}) > 1 for r in distinct.values())
        c["figures"] = {y: balanced(mine, (y,), lambda r: bool(r["q"]["figures"])) for y in years}
        c["regional_repeat"] = {
            y: [len({r["g"] for r in mine if r["year"] == y and r["round"] == "regional"}),
                sum(1 for r in mine if r["year"] == y and r["round"] == "regional")] for y in years}
        c["review"] = dict(collections.Counter(r["q"]["review"] for r in mine))
        out["cats"][cat] = c

    out["shared"] = {}
    for y in years:
        p = {r["g"] for r in rows if r["year"] == y and r["cat"] == "primary" and r["round"] == "regional"}
        j = {r["g"] for r in rows if r["year"] == y and r["cat"] == "junior" and r["round"] == "regional"}
        out["shared"][y] = [len(p & j), len(p), len(j)]
    out["repeats"] = {cat: repeats([r for r in rows if r["cat"] == cat]) for cat in CATS}
    out["twins"] = {y: twins(rows, y) for y in years}
    spread = collections.defaultdict(set)
    for r in rows:
        spread[(r["cat"], r["g"])].add(r["year"])
    out["same_wording_in_two_years"] = {c: sum(len(v) > 1 for (cat, _), v in spread.items() if cat == c) for c in CATS}

    path = os.path.join(ROOT, "topic-stats.json")
    json.dump(out, open(path, "w", encoding="utf-8", newline="\n"), ensure_ascii=False, indent=1)
    print("wrote", path, "| rows", len(rows), "| left out", out["left_out"])


if __name__ == "__main__":
    main()
