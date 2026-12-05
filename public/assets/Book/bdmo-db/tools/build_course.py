"""Check the two courses and write them out.   usage: python -I -X utf8 tools/build_course.py

Sources: tools/course/{primary,junior,graph,kit}.py, guide.md, page.html.  Needs topic-stats.json.
Writes ../bdmo-course.html and ../bdmo-course/{guide,primary,junior}.md.
Stops if a worked answer is wrong, a topic comes before its prerequisite, a topic is missing, or a mock paper
leaks into practice."""
import collections
import datetime
import html
import json
import os
import re
import sys

TOOLS = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(TOOLS)
BOOK = os.path.dirname(ROOT)
COURSE = os.path.join(TOOLS, "course")
sys.path[:0] = [TOOLS, COURSE]
import junior                                           # noqa: E402
import primary                                          # noqa: E402
from concepts import AREAS, CONCEPTS                    # noqa: E402
from graph import PRE                                   # noqa: E402
from tips import TIPS                                   # noqa: E402
from topic_stats import balanced, load, position_of     # noqa: E402

BN = str.maketrans("0123456789", "০১২৩৪৫৬৭৮৯")
MONTHS = "জানুয়ারি ফেব্রুয়ারি মার্চ এপ্রিল মে জুন জুলাই আগস্ট সেপ্টেম্বর অক্টোবর নভেম্বর ডিসেম্বর".split()
START = datetime.date(2027, 9, 11)          # a Saturday; week 26 then ends in early March, as the 2026 national did
PHASES = [(1, 4, "ভিত্তি ১: চিন্তা ও সংখ্যা", "বীজ"), (5, 12, "ভিত্তি ২: বড় টপিকগুলো", "অঙ্কুর"),
          (13, 15, "বাছাই পর্ব", "চারা"), (16, 18, "আঞ্চলিক প্রস্তুতি", "চারা"),
          (19, 22, "আঞ্চলিক পর্ব", "গাছ"), (23, 26, "জাতীয় শিখর", "বটগাছ")]
EVENTS = {15: "অনলাইন বাছাই (অনুমান)", 19: "আঞ্চলিক পর্ব শুরু (অনুমান)", 22: "আঞ্চলিক পর্ব শেষ (অনুমান)",
          26: "জাতীয় পর্ব (অনুমান)"}
GATES = [("বাছাই পর্বের আগে", 14), ("আঞ্চলিক পর্বের আগে", 18), ("জাতীয় পর্বের আগে", 24)]
ROUND_BN = {"selection": "বাছাই", "regional": "আঞ্চলিক", "national": "জাতীয়", "divisional": "বিভাগীয়"}
SET_BN = {"online": "অনলাইন", "national": "", "dhaka": "ঢাকা", "sylhet": "সিলেট", "dinajpur": "দিনাজপুর"}


def n(x):
    return str(x).translate(BN)


def day(d):
    return f"{n(d.day)} {MONTHS[d.month - 1]}"


def week_dates(w):
    a = START + datetime.timedelta(weeks=w - 1)
    b = a + datetime.timedelta(days=6)
    return f"{day(a)} – {day(b)} {n(b.year)}"


def phase(w):
    return next(i for i, p in enumerate(PHASES) if p[0] <= w <= p[1])


def paper_name(p):
    year, rnd, slug = p
    return f"BdMO {n(year)} {ROUND_BN[rnd]}" + (f" ({SET_BN[slug]})" if SET_BN[slug] else "")


def week_of(i):
    return i // 2 + 1


def check(module, cat):
    """Every promise the plan makes about itself."""
    problems = []
    if len(module.S) != 52:
        problems.append(f"{len(module.S)} sessions, not 52")
    seen, met_extra = set(), set()
    for i, s in enumerate(module.S):
        where = f"{cat} session {i + 1} {s['title']}"
        for c in s["core"] + s["stretch"]:
            if c not in CONCEPTS:
                problems.append(f"{where}: unknown topic {c}")
        for c in s["core"]:
            missing = [p for p in PRE[c] if p not in seen and p not in s["core"]]
            # Junior pupils bring the four operations and fractions from school; the diagnostic checks them
            if missing and not (cat == "junior" and set(missing) <= {"ops", "frac"}):
                problems.append(f"{where}: {c} comes before {missing}")
        # champion extras need their groundwork too (met in a lesson or as an earlier extra)
        for c in s["stretch"]:
            met = seen | met_extra | set(s["core"]) | set(s["stretch"])
            missing = [p for p in PRE[c] if p not in met]
            if missing and not (cat == "junior" and set(missing) <= {"ops", "frac"}):
                problems.append(f"{where}: extra topic {c} comes before {missing}")
        if s["kind"] != "lesson":
            minutes = sum(int(re.match(r"([০-৯]+) মিনিট", x).group(1).translate(str.maketrans("০১২৩৪৫৬৭৮৯", "0123456789")))
                          for x in s["steps"])
            if minutes != 50:
                problems.append(f"{where}: class steps add to {minutes} minutes")
        seen |= set(s["core"])
        met_extra |= set(s["stretch"])
        if s["kind"] == "lesson" and eval(s["check"]) is not True:
            problems.append(f"{where}: answer check failed")
    for d in module.DIAG:
        if eval(d["check"]) is not True:
            problems.append(f"{cat} diagnostic: {d['q']}")
    listed = seen | {c for s in module.S for c in s["stretch"]}
    if set(CONCEPTS) - listed:
        problems.append(f"{cat}: never taught {sorted(set(CONCEPTS) - listed)}")
    return problems


def plan(module, cat, rows, years):
    mine = [r for r in rows if r["cat"] == cat]
    paper_rows = lambda p: sorted((r for r in mine if (r["year"], r["rnd"], r["slug"]) == p),   # noqa: E731
                                  key=lambda r: r["q"]["no"])
    held = [s["paper"] for s in module.S if s["kind"] == "mock"] + [module.RESERVE]
    kept = {r["g"] for p in held for r in paper_rows(p)}
    used, taught, first, stretch_at = set(), set(), {}, {}
    known = {"ops", "frac"} if cat == "junior" else set()

    def card(r):
        q = r["q"]
        return dict(id=q["id"], text=" ".join(q["text_bn"].split()),
                    raw=q["review"].startswith("auto-extracted, automated"))

    def pick(want, pool, taken):
        for r in pool:
            if len(taken) >= want:
                break
            if r["g"] not in used:
                used.add(r["g"])
                taken.append(r)
        return taken

    sessions = []
    for i, s in enumerate(module.S):
        week = week_of(i)
        review = []
        for back in (1, 3, 6):
            if week - back >= 1:
                for x in module.S[(week - back - 1) * 2:(week - back) * 2]:
                    review += [c for c in x["core"] if c not in review and c not in s["core"]]
        out = dict(s, week=week, slot="ক" if i % 2 == 0 else "খ", no=i + 1, review=review[:6])
        taught |= set(s["core"])
        for c in s["core"]:
            first.setdefault(c, week)
        for c in s["stretch"]:
            stretch_at.setdefault(c, week)
        if s["kind"] == "lesson":
            ok = [r for r in mine if r["g"] not in kept and not r["q"]["figures"] and not r["q"].get("note")
                  and set(r["tags"]) <= taught | known]
            ok.sort(key=lambda r: (r["q"]["review"].startswith("auto-extracted, automated"),
                                   position_of(r) if position_of(r) is not None else 0.5, -int(r["year"]), r["q"]["id"]))
            main = [r for r in ok if r["tags"][0] in s["core"]]
            touch = [r for r in ok if set(r["tags"]) & set(s["core"])]
            late = lambda r: (position_of(r) or 0) > 0.5                      # noqa: E731
            base = pick(3, [r for r in main if not late(r)], [])
            base = pick(3, [r for r in touch if not late(r)], base)
            more = pick(2, [r for r in main if late(r)], [])
            more = pick(2, [r for r in touch if late(r)] + main + touch, more)
            again = pick(2, [r for r in ok if r["tags"][0] in out["review"]], [])
            ahead = []
            short = 4 - len(base) - len(more) - len(again)
            if short > 0:
                pool = [r for r in mine if r["g"] not in kept and not r["q"]["figures"] and not r["q"].get("note")
                        and r["tags"][0] in s["core"] and len(set(r["tags"]) - taught - known) == 1]
                pool.sort(key=lambda r: (r["q"]["review"].startswith("auto-extracted, automated"),
                                         position_of(r) if position_of(r) is not None else 0.5, r["q"]["id"]))
                ahead = pick(short, pool, [])
            out["home"] = {"base": [card(r) for r in base], "more": [card(r) for r in more],
                           "again": [card(r) for r in again], "ahead": [card(r) for r in ahead]}
            assert not {r["g"] for r in base + more + again + ahead} & kept, "a mock question reached the homework"
            tip = next((TIPS[c] for c in s["core"] if c in TIPS), None)
            out["master"] = tip[0] if tip else ""
        if s["kind"] == "mock":
            qs = paper_rows(s["paper"])
            assert qs, s["paper"]
            out["paper_name"] = paper_name(s["paper"])
            out["questions"] = [card(r) for r in qs]
            before = taught - set(s["core"])
            out["ready"] = [sum(set(r["tags"]) <= before for r in qs),
                            sum(r["tags"][0] in before for r in qs), len(qs)]
        out.pop("check", None)
        sessions.append(out)

    gates = []
    for label, last in GATES:
        core = {c for s in module.S[:last * 2] for c in s["core"]}
        wide = core | {c for s in module.S[:last * 2] for c in s["stretch"]}
        gates.append(dict(label=label, week=last, topics=len(core),
                          main=balanced(mine, years, lambda r: r["tags"][0] in core),
                          every=balanced(mine, years, lambda r: set(r["tags"]) <= core),
                          wide=balanced(mine, years, lambda r: r["tags"][0] in wide)))
    stats = json.load(open(os.path.join(ROOT, "topic-stats.json"), encoding="utf-8"))["cats"][cat]["concepts"]
    nodes = [dict(id=c, name=CONCEPTS[c][1], area=CONCEPTS[c][0], week=first.get(c, stretch_at.get(c)),
                  stretch=c not in first, share=round(stats[c]["share"], 4),
                  sessions=[s["no"] for s in sessions if c in s["core"] or c in s["stretch"]], pre=PRE[c])
             for c in CONCEPTS]
    return dict(name=module.NAME, diag=[{k: d[k] for k in ("q", "a", "topic")} for d in module.DIAG],
                sessions=sessions, gates=gates, nodes=nodes,
                homework=sum(len(v) for s in sessions for v in s.get("home", {}).values()),
                reserve=dict(name=paper_name(module.RESERVE), questions=[card(r) for r in paper_rows(module.RESERVE)]))


def names(ids):
    return ", ".join(CONCEPTS[c][1] for c in ids)


def cell(text):
    return text.replace("|", "\\|")


def table(head, rows):
    return "\n".join(["| " + " | ".join(head) + " |", "|" + "---|" * len(head)]
                     + ["| " + " | ".join(cell(str(c)) for c in r) + " |" for r in rows])


def overview(data):
    """The generated half of the guide: calendar, roadmap and what the plan reaches by each round."""
    out = ["## ক্যালেন্ডার ও রোডম্যাপ", "",
           f"প্রস্তাবিত শুরু **{day(START)} {n(START.year)}** (শনিবার)। পরীক্ষার তারিখ ঘোষিত হয়নি; আগের চক্রের "
           "(বাছাই ১৯ ডিসেম্বর, আঞ্চলিক ১৬ জানুয়ারি – ৭ ফেব্রুয়ারি, জাতীয় ৭ মার্চ) সঙ্গে মিলিয়ে সপ্তাহ সাজানো। "
           "অন্য তারিখে শুরু করলেও সপ্তাহের ক্রম একই থাকবে। আঞ্চলিক ভেন্যুর তারিখ আগে পড়লে বস ফাইট ৩–৪ এগিয়ে আনো।", ""]
    rows = []
    for w in range(1, 27):
        row = [n(w), week_dates(w), PHASES[phase(w)][2]]
        for cat in ("primary", "junior"):
            row.append(" / ".join(s["title"] for s in data[cat]["sessions"] if s["week"] == w))
        row.append(EVENTS.get(w, ""))
        rows.append(row)
    out += [table(["সপ্তাহ", "তারিখ", "ধাপ", "প্রাইমারি", "জুনিয়র", "ঘটনা"], rows), "",
            "## পরিকল্পনা কতটা ঢাকে (বিগত প্রশ্ন দিয়ে যাচাই)", "",
            "২০১৯–২০২৬-এর প্রশ্নে মাপা। **মূল ধারণা** = প্রশ্নের প্রধান টপিক ততদিনে পড়ানো হয়েছে। **সব টপিক** = প্রশ্নের প্রতিটি টপিক "
            "পড়ানো হয়েছে। টপিক পড়ানো মানেই প্রশ্ন পারা নয়।", ""]
    rows = [[data[c]["name"][0], g["label"], f"{n(g['week'])} সপ্তাহ", n(g["topics"]), f"{n(round(g['main'] * 100))}%",
             f"{n(round(g['every'] * 100))}%", f"{n(round(g['wide'] * 100))}%"] for c in data for g in data[c]["gates"]]
    out += [table(["ক্যাটাগরি", "কখন", "শেষ হয়েছে", "টপিক", "মূল ধারণা", "সব টপিক", "মূল ধারণা (🌳 সহ)"], rows), ""]
    rows = [[data[c]["name"][0], n(s["week"]), s["paper_name"], f"{n(s['ready'][1])}/{n(s['ready'][2])}",
             f"{n(s['ready'][0])}/{n(s['ready'][2])}"] for c in data for s in data[c]["sessions"] if s["kind"] == "mock"]
    out += ["### মক পেপারে বসার সময় কতটা প্রস্তুত", "",
            table(["ক্যাটাগরি", "সপ্তাহ", "পেপার", "মূল ধারণা পড়া", "সব টপিক পড়া"], rows), ""]
    return "\n".join(out)


def mermaid(c):
    nodes = {x["id"]: x for x in c["nodes"]}
    out = ["```mermaid", "flowchart LR"]
    for p, (a, b, label, _) in enumerate(PHASES):
        group = [x for x in c["nodes"] if a <= x["week"] <= b]
        if group:
            out.append(f'  subgraph P{p}["{label}"]')
            out += [f'    c_{x["id"]}["{x["name"]}{" 🌳" if x["stretch"] else ""}"]' for x in group]
            out.append("  end")
    out += [f"  c_{p} --> c_{x}" for x, v in nodes.items() for p in v["pre"]]
    return "\n".join(out + ["```"])


def course_md(c):
    L = [f"# {c['name'][0]} কোর্স ({c['name'][1]}): ২৬ সপ্তাহ, ৫২টি লাইভ ক্লাস", "",
         "সাধারণ নিয়ম (সপ্তাহের রুটিন, ক্লাসের ছক, গেম, মূল্যায়ন) আছে [guide.md](guide.md)-তে।", "",
         "## শেখার গ্রাফ", "", "তীর মানে আগে এটি, পরে ওটি। 🌳 = শিখর পথের বাড়তি টপিক।", "", mermaid(c), "",
         "## সপ্তাহ ১-এর ডায়াগনস্টিক", "",
         table(["#", "প্রশ্ন", "উত্তর (শিক্ষকের জন্য)", "টপিক"],
               [[n(i), d["q"], d["a"], CONCEPTS[d["topic"]][1]] for i, d in enumerate(c["diag"], 1)]), ""]
    last = -1
    for s in c["sessions"]:
        if phase(s["week"]) != last:
            last = phase(s["week"])
            a, b, label, level = PHASES[last]
            L += [f"## ধাপ {n(last + 1)}: {label} (সপ্তাহ {n(a)}–{n(b)}, স্তর “{level}”)", ""]
        if s["slot"] == "ক":
            L += [f"### সপ্তাহ {n(s['week'])} · {week_dates(s['week'])}"
                  + (f" · {EVENTS[s['week']]}" if s["week"] in EVENTS else ""), ""]
            if s["review"]:
                L += [f"**এ সপ্তাহের দৈনিক ৫ (পুরোনো টপিক):** {names(s['review'])}", ""]
        L += [f"#### ক্লাস {n(s['no'])} ({s['slot']}): {s['title']}", ""]
        if s["core"]:
            L.append(f"- **টপিক:** {names(s['core'])}" + (f" · 🌳 {names(s['stretch'])}" if s["stretch"] else ""))
        elif s["stretch"]:
            L.append(f"- **🌳 টপিক:** {names(s['stretch'])}")
        if s["kind"] == "lesson":
            L += [f"- **বাস্তব সূত্র:** {s['hook']}", f"- **হাতে-কলমে / খেলা:** {s['play']}"]
            if s["master"]:
                L.append(f"- **আয়ত্ত করবে:** {s['master']}")
            L += [f"- **সমাধান-করা উদাহরণ:** {s['q']}", f"  - ধাপ: {s['how']}", f"  - উত্তর: **{s['a']}**",
                  f"- **বের হওয়ার টিকিট:** {s['xq']} *(উত্তর: {s['xa']})*", f"- **সাধারণ ভুল:** {s['trap']}",
                  f"- **মিশন:** {s['mission']}", ""]
            for key, label in (("base", "🌱 ভিত"), ("more", "🌿 বিস্তার"), ("again", "🔁 ফিরে দেখা"), ("ahead", "🧗 আরেক ধাপ (একটি না-পড়া ধারণা লাগতে পারে)")):
                if s["home"][key]:
                    L.append(f"**বাড়ির সেট · {label}**\n")
                    L += [f"1. {q['text']}{' ✱' if q['raw'] else ''} `{q['id']}`" for q in s["home"][key]]
                    L.append("")
        else:
            if s["kind"] == "mock":
                r = s["ready"]
                L.append(f"- **পেপার:** {s['paper_name']}, {n(r[2])}টি প্রশ্ন (মূল ধারণা পড়া {n(r[1])}টির)")
            L.append("- **ক্লাসের ধাপ:**")
            L += [f"  - {x}" for x in s["steps"]]
            L += [f"- **মিশন:** {s['mission']}", ""]
            if s["kind"] == "mock":
                L.append("**প্রশ্ন**\n")
                L += [f"{i}. {q['text']}{' ✱' if q['raw'] else ''} `{q['id']}`" for i, q in enumerate(s["questions"], 1)]
                L.append("")
    L += [f"## বাড়তি পেপার (কেউ মক দিতে না পারলে): {c['reserve']['name']}", ""]
    L += [f"{i}. {q['text']}{' ✱' if q['raw'] else ''} `{q['id']}`" for i, q in enumerate(c["reserve"]["questions"], 1)]
    L += ["", "✱ = প্রশ্নের লেখা এখনো মূল পাতার সঙ্গে মেলানো হয়নি; ব্যবহারের আগে মিলিয়ে নাও।", ""]
    return "\n".join(L)


def inline(text):
    text = html.escape(text, quote=False)
    text = re.sub(r"\[([^\]]+)\]\((https?://[^)\s]+)\)", r'<a href="\2" target="_blank" rel="noopener">\1</a>', text)
    return re.sub(r"\*\*(.+?)\*\*", r"<b>\1</b>", text)


def to_html(md):
    """Only what guide.md uses: ## and ### headings, paragraphs, tables, flat lists."""
    sections, body, title = [], [], None
    lines = md.split("\n") + [""]
    i = 0
    while i < len(lines):
        line = lines[i]
        if line.startswith("## "):
            if title:
                sections.append((title, "".join(body)))
            title, body = line[3:], []
        elif line.startswith("### "):
            body.append(f"<h4>{inline(line[4:])}</h4>")
        elif line.startswith("|"):
            block = []
            while lines[i].startswith("|"):
                block.append([c.strip() for c in re.split(r"(?<!\\)\|", lines[i])[1:-1]])
                i += 1
            body.append('<div class="tscroll"><table><thead><tr>' + "".join(f"<th>{inline(c)}</th>" for c in block[0])
                        + "</tr></thead><tbody>" + "".join(
                            "<tr>" + "".join(f"<td>{inline(c)}</td>" for c in r) + "</tr>" for r in block[2:])
                        + "</tbody></table></div>")
            continue
        elif re.match(r"(- |\d+\. )", line):
            tag = "ul" if line.startswith("- ") else "ol"
            items = []
            while re.match(r"(- |\d+\. )", lines[i]):
                items.append(re.sub(r"^(- |\d+\. )", "", lines[i]))
                i += 1
            body.append(f"<{tag}>" + "".join(f"<li>{inline(x)}</li>" for x in items) + f"</{tag}>")
            continue
        elif line.strip():
            body.append(f"<p>{inline(line)}</p>")
        i += 1
    if title:
        sections.append((title, "".join(body)))
    return sections


def main():
    problems = check(primary, "primary") + check(junior, "junior")
    if problems:
        raise SystemExit("course checks failed:\n" + "\n".join(problems))
    db, rows, _ = load()
    for r in rows:
        r.setdefault("rnd", r["round"])
    years = sorted({r["year"] for r in rows})
    data = {"primary": plan(primary, "primary", rows, years), "junior": plan(junior, "junior", rows, years)}

    folder = os.path.join(BOOK, "bdmo-course")
    os.makedirs(folder, exist_ok=True)
    guide = open(os.path.join(COURSE, "guide.md"), encoding="utf-8").read()
    over = overview(data)
    head = ("# চিন্তর অলিম্পিয়াড অভিযান: ৬ মাসের কোর্স পরিকল্পনা\n\n"
            "প্রাইমারি ও জুনিয়র · ২৬ সপ্তাহ · সপ্তাহে ৫ ঘণ্টা · ৫০ মিনিটের ২টি অনলাইন লাইভ ক্লাস · বই ও স্লাইডভিত্তিক\n\n"
            "পাঠগুলো: [প্রাইমারি](primary.md) · [জুনিয়র](junior.md) · ইন্টার‌্যাক্টিভ পাতা: [bdmo-course.html](../bdmo-course.html)\n\n")
    out = {"guide.md": head + guide + "\n" + over + "\n", "primary.md": course_md(data["primary"]),
           "junior.md": course_md(data["junior"])}
    for name, text in out.items():
        open(os.path.join(folder, name), "w", encoding="utf-8", newline="\n").write(text)

    web = dict(cats=data, phases=PHASES, events=EVENTS, weeks=[week_dates(w) for w in range(1, 27)],
               areas={k: v[0] for k, v in AREAS.items()}, topics={k: v[1] for k, v in CONCEPTS.items()})
    sections = to_html(guide + "\n" + over)
    docs = "".join(f'<details class="doc" id="doc{i}"><summary>{inline(t)}</summary><div class="body">{b}</div></details>'
                   for i, (t, b) in enumerate(sections))
    topic_map = open(os.path.join(BOOK, "bdmo-topic-map.html"), encoding="utf-8").read()
    page = open(os.path.join(COURSE, "page.html"), encoding="utf-8").read()
    for mark, value in (("__FAVICON__", re.search(r'<link rel="icon"[^>]*>', topic_map).group()),
                        ("__SPRITE__", re.search(r'<svg class="sprite".*?</svg>', topic_map, re.S).group()),
                        ("__DOCS__", docs),
                        ("__DATA__", json.dumps(web, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/"))):
        assert mark in page, mark
        page = page.replace(mark, value)
    open(os.path.join(BOOK, "bdmo-course.html"), "w", encoding="utf-8", newline="\n").write(page)

    print("all checks passed")
    for cat, c in data.items():
        print(cat, "| homework questions", c["homework"],
              "| gates", [(g["week"], round(g["main"] * 100), round(g["every"] * 100)) for g in c["gates"]])
        print("  mocks", [(s["week"], s["ready"]) for s in c["sessions"] if s["kind"] == "mock"])
        thin = [(s["no"], sum(map(len, s["home"].values()))) for s in c["sessions"]
                if "home" in s and sum(map(len, s["home"].values())) < 4]
        print("  lessons with fewer than 4 past questions:", thin)


if __name__ == "__main__":
    main()
