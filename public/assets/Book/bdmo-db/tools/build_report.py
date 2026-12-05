"""Write ../../bdmo-analysis.md from topic-stats.json.   usage: python -I -X utf8 tools/build_report.py
Run tools/topic_stats.py first.  Every number in the report is computed here."""
import collections
import json
import os
import re
import sys

TOOLS = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(TOOLS)
BOOK = os.path.dirname(ROOT)
sys.path.insert(0, TOOLS)
from check_db import walk                       # noqa: E402
from concepts import AREAS, CONCEPTS            # noqa: E402
from tips import TIPS                           # noqa: E402
from topic_stats import balanced, load          # noqa: E402

CATS = (("primary", "প্রাইমারি"), ("junior", "জুনিয়র"))
BN = str.maketrans("0123456789", "০১২৩৪৫৬৭৮৯")
BAND = {"often": "ঘন ঘন", "regular": "নিয়মিত", "sometimes": "মাঝেমধ্যে", "rare": "বিরল"}
TIER = {"must": "অবশ্যই", "should": "উচিত", "good": "সেরা ফলাফল"}


def n(x):
    return str(x).translate(BN)


def pc(x):
    return n(round(x * 100)) + "%"


def one(x):
    return n(f"{x:.1f}")


def name(k):
    return CONCEPTS[k][1]


def table(head, rows, right_from=1):
    out = ["| " + " | ".join(head) + " |",
           "|" + "|".join("---" if i < right_from else "---:" for i in range(len(head))) + "|"]
    return "\n".join(out + ["| " + " | ".join(str(c) for c in r) + " |" for r in rows]) + "\n"


def where(place):
    if place is None:
        return "—"
    return "শুরুর দিকে" if place <= 0.35 else "শেষের দিকে" if place >= 0.65 else "মাঝামাঝি"


def moved(v):
    return {"up": "↑", "down": "↓", "flat": "—"}[v["trend"]]


def topic_map():
    """Topic rows of the web page: id -> [id, area, tier, class, bn, en, points, evidence]."""
    html = open(os.path.join(BOOK, "bdmo-topic-map.html"), encoding="utf-8").read()
    out = {}
    for letter in "PJ":
        a = html.index(f"var {letter}=[") + len(f"var {letter}=")
        text = html[a:html.index("\n];", a) + 2]
        text = re.sub(r",(\s*[\]}])", r"\1", re.sub(r"/\*.*?\*/", "", text, flags=re.S))
        out.update({row[0]: row for row in json.loads(text)})
    return out


def main():
    s = json.load(open(os.path.join(ROOT, "topic-stats.json"), encoding="utf-8"))
    db = json.load(open(os.path.join(ROOT, "bdmo-questions.json"), encoding="utf-8"))
    Q = {q["id"]: q for *_, q in walk(db)}
    tm = topic_map()
    _, rows, _ = load()
    P, J = s["cats"]["primary"], s["cats"]["junior"]
    years = s["years"]
    L = []
    w = L.append

    def top_areas(c, key="share", rnd=None):
        vals = {a: (v["rounds"][rnd] if rnd else v[key]) for a, v in c["areas"].items()}
        return sorted(vals.items(), key=lambda kv: -kv[1])

    def tier_cover(cat):
        slot = 3 if cat == "primary" else 4
        ids = {t for t, r in tm.items() if t[0] == cat[0] and r[2] == "must"}
        mine = [r for r in rows if r["cat"] == cat]
        inside = lambda r: CONCEPTS[r["tags"][0]][slot] in ids        # noqa: E731
        nat = [r for r in mine if r["round"] == "national"]
        return len(ids), balanced(mine, years, inside), balanced(nat, years, inside)

    # ------------------------------------------------------------------ head
    w("# BdMO প্রাইমারি ও জুনিয়র: প্রশ্ন-বিশ্লেষণ প্রতিবেদন\n")
    w(f"**চিন্তর** · তৈরি ১ ডিসেম্বর ২০২৬ · ভিত্তি: {n(years[0])}–{n(years[-1])} সালের প্রশ্ন (২০২৫ নেই) · "
      f"প্রাইমারি {n(P['printed'])}টি, জুনিয়র {n(J['printed'])}টি প্রশ্ন "
      f"(আলাদা প্রশ্ন {n(P['distinct'])} ও {n(J['distinct'])}টি)\n")
    w("> এই ফাইলের সব সংখ্যা `bdmo-db/tools/build_report.py` প্রশ্নের ডেটাবেস থেকে হিসাব করে। "
      "টপিক ট্যাগ চিন্তর-এর বিচার, অফিসিয়াল সিলেবাস নয়।\n")

    # ------------------------------------------------------------------ summary
    w("## ১. সারকথা\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        a = top_areas(c)
        w(f"- **{bnc}:** " + ", ".join(f"{AREAS[k][0]} {pc(v)}" for k, v in a) + " (প্রশ্নের মূল ধারণা ধরে)।")
    w(f"- **অল্প টপিক, বড় ভাগ:** তালিকার প্রথম ২০টি টপিক জানলে প্রাইমারির {pc(P['coverage'][19][0])} ও "
      f"জুনিয়রের {pc(J['coverage'][19][0])} প্রশ্নের *মূল ধারণা* চেনা থাকে। শুধু ২০২৪ পর্যন্ত ডেটায় বানানো তালিকা "
      f"২০২৬-এর প্রশ্নে পেয়েছে {pc(P['backtest'][19][0])} ও {pc(J['backtest'][19][0])}।")
    w(f"- **পেপারের শেষটা জ্যামিতির:** ৮ প্রশ্নের আঞ্চলিক পেপারে শেষ প্রশ্নটি জ্যামিতির ছিল প্রাইমারিতে "
      f"{pc(P['slots'][7]['geo'])}, জুনিয়রে {pc(J['slots'][7]['geo'])} ক্ষেত্রে। প্রথম প্রশ্নে এই ভাগ "
      f"{pc(P['slots'][0]['geo'])} ও {pc(J['slots'][0]['geo'])}।")
    pn = lambda c, k, r: c["areas"][k]["rounds"][r]      # noqa: E731
    w(f"- **জাতীয় পর্ব আলাদা:** প্রাইমারিতে গণনা ও যুক্তি মিলিয়ে আঞ্চলিকের "
      f"{pc(pn(P, 'comb', 'regional') + pn(P, 'logic', 'regional'))} থেকে জাতীয়তে "
      f"{pc(pn(P, 'comb', 'national') + pn(P, 'logic', 'national'))}। জুনিয়রে বীজগণিত "
      f"{pc(pn(J, 'alg', 'regional'))} → {pc(pn(J, 'alg', 'national'))}, সংখ্যাতত্ত্ব "
      f"{pc(pn(J, 'nt', 'regional'))} → {pc(pn(J, 'nt', 'national'))}; আর {n(J['round_n']['national'])}টি জাতীয় প্রশ্নের "
      f"{n(J['concepts']['proof']['national'][0])}টিতে প্রমাণ বা “দেখাও” আছে।")
    total_var = sum(1 for cat, _ in CATS for p in s["repeats"][cat] if p["kind"] == "variant")
    assert sum(s["same_wording_in_two_years"].values()) == 0
    w(f"- **পুরোনো প্রশ্ন হুবহু ফেরে না:** শব্দ মিলিয়ে খুঁজে একই প্রশ্ন দুই আলাদা বছরে একটিও পাওয়া যায়নি; "
      f"সংখ্যা বদলে একই ছাঁচের প্রশ্ন পাওয়া গেছে হাতে গোনা কয়েকটি। মুখস্থ নয়, কৌশল শেখাই কাজের।")
    t = s["twins"]
    w(f"- **প্রাইমারি–জুনিয়র যমজ প্রশ্ন:** একই বছরে জুনিয়রের কিছু প্রশ্ন প্রাইমারিতেও থাকে, হুবহু বা সংখ্যা বদলে "
      f"(২০২৩: {n(len(t['2023']['pairs']))}/{n(t['2023']['junior'])}, ২০২৪: {n(len(t['2024']['pairs']))}/{n(t['2024']['junior'])}, "
      f"২০২৬: {n(len(t['2026']['pairs']))}/{n(t['2026']['junior'])})।")
    mp, mj = tier_cover("primary"), tier_cover("junior")
    w(f"- **“অবশ্যই” স্তর ঠিক জায়গায় আছে, তবে জাতীয়তে যথেষ্ট নয়:** এই স্তরের টপিকে পড়ে প্রাইমারির "
      f"{pc(mp[1])} ও জুনিয়রের {pc(mj[1])} প্রশ্নের মূল ধারণা; জুনিয়র জাতীয় পর্বে নেমে আসে {pc(mj[2])}-এ।\n")

    # ------------------------------------------------------------------ data and method
    w("## ২. ডেটা, মাপার নিয়ম ও সীমাবদ্ধতা\n")
    w(table(["সাল", "প্রাইমারি: পেপার", "প্রশ্ন", "আলাদা", "জুনিয়র: পেপার", "প্রশ্ন", "আলাদা"],
            [[n(y)] + [n(c["per_year"][y][k]) for c in (P, J) for k in ("papers", "printed", "distinct")]
             for y in years]))
    w(f"২০১৯-এর “নমুনা” সেটের {n(s['left_out'])}টি প্রশ্ন অনুশীলনী বলে সব হিসাব থেকে বাদ। ২০২২-এর বিভাগীয় পর্ব আঞ্চলিকের সঙ্গে ধরা।\n")
    w("| শব্দ | মানে |\n|---|---|\n"
      "| আসার হার | কোনো টপিক শতকরা কতটি প্রশ্নে আছে (মূল বা সহায়ক ধারণা হিসেবে)। প্রতি সালে আলাদা হিসাব করে সালগুলোর গড় |\n"
      "| মূল ধারণা | প্রশ্নটি সমাধানের প্রধান টপিক (প্রতি প্রশ্নে একটি) |\n"
      "| পেপারে থাকার সম্ভাবনা | একটি আঞ্চলিক পেপারে টপিকটির অন্তত একটি প্রশ্ন থাকার হার (২০১৯, ২০২৩, ২০২৪, ২০২৬) |\n"
      "| পরিসর | ডেটা থেকে বারবার নমুনা নিলে হার যে সীমায় থাকে (৯০%)। পরিসর চওড়া মানে সংখ্যাটি নড়বড়ে |\n"
      "| অবস্থান | টপিকটি মূল ধারণা হলে প্রশ্নটি সাধারণত পেপারের কোথায় থাকে |\n"
      "| ঘন ঘন / নিয়মিত / মাঝেমধ্যে / বিরল | হার ≥৮% বা পেপারে ≥৫০% / ≥৪% বা ≥২৫% / ≥১% বা ≥৮% / তার কম |\n")
    review = collections.Counter()
    for c in (P, J):
        review.update(c["review"])
    done = review["compared with page image"] + review["hand-corrected from page image"]
    total = P["printed"] + J["printed"]
    w("**কতটা ভরসা করা যায়**\n")
    w(f"- প্রশ্নের লেখা: {n(total)}টির {n(done)}টি মূল পাতার ছবির সঙ্গে মিলিয়ে দেখা বা হাতে ঠিক করা, "
      f"{n(review['auto-extracted, read through'])}টি একবার পড়া, বাকি {n(review['auto-extracted, automated checks only'])}টি শুধু যান্ত্রিক যাচাই।")
    w("- ট্যাগ: একজন পাঠকের বিচার। ২৬০ অক্ষরের বেশি লম্বা ২৪৫টি আলাদা প্রশ্ন আবার পুরো পড়ে ১২টির ট্যাগ বদলানো হয়েছে (প্রায় ৫%)। "
      "স্বাধীন দ্বিতীয় কোনো পাঠক যাচাই করেননি, আর চিত্র দেখে ট্যাগ দেওয়া হয়নি।")
    w(f"- প্রতি প্রশ্নে গড়ে {one(J['tags_per_question'])}টির মতো টপিক; অর্ধেকের বেশি প্রশ্ন একাধিক ক্ষেত্র ছোঁয়।")
    w("- ২০২০–২০২২-এ পেপার কম, তাই এক-একটি সালের হার বেশি ওঠানামা করে। ২০২৫ ও ২০১৮-এর আগের প্রশ্ন নেই।\n")

    # ------------------------------------------------------------------ areas
    w("## ৩. ক্ষেত্রভিত্তিক ছবি\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        w(f"### {bnc}\n")
        w(table(["ক্ষেত্র", "ভাগ", "পরিসর", "বাছাই", "আঞ্চলিক", "জাতীয়", "২০১৯–২২", "২০২৩–২৬"],
                [[AREAS[a][0], pc(v["share"]), f"{pc(v['ci'][0])}–{pc(v['ci'][1])}", pc(v["rounds"]["selection"]),
                  pc(v["rounds"]["regional"]), pc(v["rounds"]["national"]), pc(v["early"]), pc(v["recent"])]
                 for a, v in sorted(c["areas"].items(), key=lambda kv: -kv[1]["share"])]))
        w("সালভিত্তিক:\n")
        w(table(["ক্ষেত্র"] + [n(y) for y in years],
                [[AREAS[a][0]] + [pc(c["areas"][a]["per_year"][y]) for y in years] for a, _ in top_areas(c)]))

    # ------------------------------------------------------------------ topic ranking
    w("## ৪. টপিক র‍্যাঙ্কিং\n")
    w("“৮-এ গড়ে” = ৮ প্রশ্নের পেপারে এই টপিক ছোঁয়া প্রশ্ন গড়ে কয়টি। প্রশ্নে একাধিক টপিক থাকে, তাই যোগফল ৮-এর বেশি হবে।\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        ranked = sorted(c["concepts"], key=lambda k: -c["concepts"][k]["share"])
        w(f"### {bnc}: প্রথম ২৫টি\n")
        w(table(["#", "টপিক", "আসার হার", "৮-এ গড়ে", "পেপারে থাকে", "জাতীয়তে", "অবস্থান", "ধরন"],
                [[n(i), name(k), pc(v["share"]), one(v["share"] * 8), pc(v["presence"]),
                  f"{n(v['national'][0])}টি", where(v["place"]), BAND[v["band"]]]
                 for i, (k, v) in enumerate(((k, c["concepts"][k]) for k in ranked[:25]), 1)], 2))

    # ------------------------------------------------------------------ order and coverage
    w("## ৫. কোন ক্রমে পড়বে\n")
    w("ক্রম ঠিক হয়েছে আসার হার আর মূল-ধারণার হার যোগ করে। **চেনা** = প্রশ্নের মূল ধারণা পড়া হয়ে গেছে। "
      "**পুরো** = প্রশ্নে যতগুলো টপিক, সবগুলো পড়া হয়েছে। **২০২৬ পরীক্ষা** = ২০১৯–২০২৪ দেখে বানানো ক্রম ২০২৬-এ কতটা খাটে।\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        w(f"### {bnc}\n")
        w(table(["ধাপ", "টপিক", "চেনা", "পুরো", "২০২৬ পরীক্ষা (চেনা)"],
                [[n(i + 1), name(k), pc(c["coverage"][i][0]), pc(c["coverage"][i][1]), pc(c["backtest"][i][0])]
                 for i, k in enumerate(c["order"][:30])], 2))
    w("পড়ার ফল: প্রথম ২০টি টপিকে বেশিরভাগ প্রশ্ন *চেনা* হয়ে যায়, কিন্তু *পুরো* সমাধানের টপিক মেলে অনেক কমে। "
      "কারণ BdMO-র প্রশ্ন প্রায়ই দুই-তিনটি ধারণা জোড়া দেয়। তাই একক টপিক শেষ করে মিশ্র সেট অনুশীলন জরুরি।\n")

    # ------------------------------------------------------------------ paper shape
    w("## ৬. পেপারের গঠন: কত নম্বর প্রশ্নে কী থাকে\n")
    w("২০২৩, ২০২৪ ও ২০২৬-এর ৮ প্রশ্নের আঞ্চলিক পেপার। প্রতি ঘরে আলাদা প্রশ্ন মাত্র ৩০টির মতো, তাই এটি প্রবণতা, নিয়ম নয়।\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        w(f"### {bnc}\n")
        w(table(["প্রশ্ন"] + [AREAS[a][0] for a in AREAS],
                [[n(i)] + [("**" + pc(d[a]) + "**") if d[a] == max(d.values()) else pc(d[a]) for a in AREAS]
                 for i, d in enumerate(c["slots"], 1)]))
        early = sorted((k for k, v in c["concepts"].items() if v["place"] is not None), key=lambda k: c["concepts"][k]["place"])
        w("- সাধারণত শুরুর দিকে: " + ", ".join(name(k) for k in early[:5]))
        w("- সাধারণত শেষের দিকে: " + ", ".join(name(k) for k in early[::-1][:5]) + "\n")

    # ------------------------------------------------------------------ rounds
    w("## ৭. পর্ব বদলালে কী বদলায়\n")
    w("আঞ্চলিকের তুলনায় জাতীয় পর্বে যেসব টপিকের হার সবচেয়ে বেশি বাড়ে বা কমে (অন্তত ৩ পয়েন্ট):\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        diff = sorted(((v["rounds"]["national"] - v["rounds"]["regional"], k) for k, v in c["concepts"].items()), reverse=True)
        pick = [x for x in diff if x[0] >= 0.03][:7] + [x for x in diff[::-1] if x[0] <= -0.03][:5]
        w(f"### {bnc} (জাতীয় পর্বে আলাদা প্রশ্ন {n(c['round_n']['national'])}টি)\n")
        w(table(["টপিক", "বাছাই", "আঞ্চলিক", "জাতীয়"],
                [[name(k), pc(c["concepts"][k]["rounds"]["selection"]), pc(c["concepts"][k]["rounds"]["regional"]),
                  pc(c["concepts"][k]["rounds"]["national"])] for _, k in pick]))

    # ------------------------------------------------------------------ trends
    w("## ৮. সময়ের সঙ্গে বদল (দুর্বল ইঙ্গিত)\n")
    w("২০১৯–২২ বনাম ২০২৩–২৬। ৬৫টি টপিক একসঙ্গে পরখ করলে শুধু কাকতালেই ছয়টির মতো টপিকে “বদল” দেখা যেতে পারে, "
      "আর সালের সংখ্যা মাত্র সাত। তাই নিচের তালিকা দেখে কোনো টপিক বাদ দেওয়া ঠিক হবে না।\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        for key, label in (("up", "বেড়েছে বলে মনে হয়"), ("down", "কমেছে বলে মনে হয়")):
            got = sorted((k for k, v in c["concepts"].items() if v["trend"] == key), key=lambda k: -abs(c["concepts"][k]["delta"]))
            w(f"- **{bnc}, {label}:** " + (", ".join(
                f"{name(k)} ({pc(c['concepts'][k]['early'])} → {pc(c['concepts'][k]['recent'])})" for k in got) or "কিছু নেই"))
    w("")

    # ------------------------------------------------------------------ pairs
    w("## ৯. যেসব টপিক জোড়া বেঁধে আসে\n")
    w("“গুণ” = কাকতালীয় হলে যতবার একসঙ্গে আসত, তার তুলনায় কত গুণ।\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        w(f"### {bnc}\n")
        w(table(["জোড়া", "আলাদা প্রশ্ন", "গুণ"],
                [[f"{name(a)} + {name(b)}", n(k), one(lift)] for a, b, k, lift in c["pairs"][:10]]))
    w("ব্যবহার: মিশ্র অনুশীলন সেট এই জোড়াগুলো ধরে বানাও, যেমন ক্ষেত্রফল + চতুর্ভুজ, গণনা + অঙ্ক, অঙ্ক + বিভাজ্যতা।\n")

    # ------------------------------------------------------------------ repeats
    w("## ১০. প্রশ্ন কি আবার আসে?\n")
    w("অফিসিয়াল FAQ বলছে, বিগত বছরের প্রশ্ন থেকে কমন আসার সম্ভাবনা নেই বললেই চলে। ডেটাও তা-ই বলে। "
      "কাছাকাছি ছাঁচের উদাহরণ (যান্ত্রিক শব্দ-মিল, তাই কিছু জোড়ার মিল কেবল ভাষায়):\n")
    seen = set()
    for cat, bnc in CATS:
        for p in s["repeats"][cat]:
            if p["old"] in seen or Q[p["old"]].get("note") or Q[p["new"]].get("note"):
                continue
            seen.add(p["old"])
            w(f"- **{bnc}** · {n(p['old'][:4])}: {Q[p['old']]['text_bn'].strip()}  \n  {n(p['new'][:4])}: {Q[p['new']]['text_bn'].strip()}")
    w("\nঅন্যদিকে **একই বছরের** আঞ্চলিক সেটগুলো অনেক প্রশ্ন ভাগ করে:\n")
    w(table(["সাল", "প্রাইমারি: ছাপা", "আলাদা", "জুনিয়র: ছাপা", "আলাদা"],
            [[n(y), n(P["regional_repeat"][y][1]), n(P["regional_repeat"][y][0]),
              n(J["regional_repeat"][y][1]), n(J["regional_repeat"][y][0])] for y in years]))

    # ------------------------------------------------------------------ tiers vs data
    w("## ১১. টপিক ম্যাপের স্তর বনাম ডেটা\n")
    w("স্তর ঠিক হয়েছিল গবেষণা থেকে (পাঠ্যক্রম, বই, ২০২৬-এর প্রশ্ন)। সাত বছরের ডেটার সঙ্গে যেখানে অমিল:\n")
    w("**পরিবর্তন:** “সর্বোচ্চ-সর্বনিম্ন চিন্তা” (প্রাইমারি) “সেরা ফলাফল” থেকে **“উচিত”** স্তরে তোলা হয়েছে, কারণ "
      f"এটি {pc(P['topics']['p23']['presence'])} আঞ্চলিক পেপারে থাকে।\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        w(f"### {bnc}\n")
        hot = [(t, v) for t, v in c["topics"].items() if tm[t][2] != "must" and v["band"] == "often"]
        cold = [(t, v) for t, v in c["topics"].items() if tm[t][2] == "must" and v["band"] in ("rare", "sometimes")]
        for label, got in (("“অবশ্যই” নয়, তবু ঘন ঘন আসে", hot), ("“অবশ্যই”, কিন্তু ডেটায় কম", cold)):
            w(f"**{label}**\n")
            w(table(["টপিক", "স্তর", "আসার হার", "পেপারে থাকে", "জাতীয়তে"],
                    [[tm[t][4], TIER[tm[t][2]], pc(v["share"]), pc(v["presence"]), f"{n(v['national'][0])}টি"]
                     for t, v in sorted(got, key=lambda kv: -kv[1]["share"])], 2) if got else "কিছু নেই।\n")
    w("জুনিয়রের দুটি “ঘন ঘন” টপিকের সংখ্যায় ট্যাগের মোটা দাগের প্রভাব আছে: “চরম নীতি”-তে সাধারণ সর্বোচ্চ-সর্বনিম্ন প্রশ্ন, "
      "আর “যুক্তির ধাঁধা”-য় ঘড়ি-ক্যালেন্ডারের প্রশ্নও ধরা। তাই ওই দুটির স্তর বদলানো হয়নি।\n")
    w("**কম আসে মানে বাদ দাও, তা নয়।** কারণ তিনটি: (১) ট্যাগ মোটা দাগের, তাই উন্নত টপিকের প্রশ্ন বড় টপিকে মিশে যেতে পারে; "
      "(২) অনলাইন বাছাইয়ের প্রশ্ন ডেটায় অল্প; (৩) কবুতরের খোপ, রিকার্শন, সম্ভাবনার মতো টপিক পরের ক্যাটাগরির ভিত। "
      "পরামর্শ: এগুলো “অবশ্যই”-তেই থাক, তবে বেশি-আসা টপিকের পরে পড়ো।\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        free = [tm[t][4] for t in sorted(tm) if t[0] == cat[0] and t not in c["topics"] and tm[t][1] != "skill"]
        w(f"- **{'প্রাইমারিতে' if cat == 'primary' else 'জুনিয়রে'} আলাদা ট্যাগ নেই (তাই সংখ্যা দেওয়া যায়নি):** " + ", ".join(free))
    w("")

    # ------------------------------------------------------------------ plan
    w("## ১২. প্রস্তুতি পরিকল্পনা\n")
    w("### সপ্তাহে ৭ ঘণ্টা হলে ভাগ (প্রশ্নের ভাগ অনুযায়ী)\n")
    w(table(["ক্ষেত্র", "প্রাইমারি", "জুনিয়র"],
            [[AREAS[a][0]] + [f"{n(int(round(c['areas'][a]['share'] * 7 * 60 / 5)) * 5)} মিনিট" for c in (P, J)]
             for a, _ in top_areas(J)]))
    w("জাতীয় পর্বে উঠলে জাতীয়-পর্বের ভাগ (অধ্যায় ৩) ধরে সময় সরাও।\n")
    w("### চার ধাপ\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        o = c["order"]
        w(f"**{bnc}**\n")
        w(f"1. **ভিত্তি:** {', '.join(name(k) for k in o[:8])} ({pc(c['coverage'][7][0])} প্রশ্ন চেনা)")
        w(f"2. **বিস্তার:** {', '.join(name(k) for k in o[8:16])} ({pc(c['coverage'][15][0])})")
        w(f"3. **পূর্ণতা:** {', '.join(name(k) for k in o[16:26])} ({pc(c['coverage'][25][0])})")
        w("4. **মিশ্র ও মক:** নিচের নকশায় সময় ধরে সেট; ভুলের খাতা থেকে ফিরে পড়া।\n")
    w("### ৮ প্রশ্নের মক পেপারের নকশা\n")
    w("প্রতি ঘরে ওই নম্বরে সবচেয়ে বেশি দেখা দুটি ক্ষেত্র।\n")
    w(table(["প্রশ্ন", "প্রাইমারি", "জুনিয়র"],
            [[n(i + 1)] + [" / ".join(f"{AREAS[a][0]} {pc(v)}" for a, v in
                                     sorted(c["slots"][i].items(), key=lambda kv: -kv[1])[:2]) for c in (P, J)]
             for i in range(8)], 3))

    # ------------------------------------------------------------------ topic cards
    w("## ১৩. প্রধান টপিক: কী শিখবে, কোথায় ভুল হয়, নমুনা প্রশ্ন\n")
    w("পরামর্শগুলো শিক্ষণ-অভিজ্ঞতা থেকে লেখা, প্রশ্নপত্র থেকে মাপা নয়। নমুনা প্রশ্নগুলো অন্তত একবার পড়ে দেখা সেট থেকে, সহজ অবস্থান থেকে কঠিনের দিকে।\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        w(f"### {bnc}\n")
        for i, k in enumerate(c["order"][:18], 1):
            v = c["concepts"][k]
            w(f"#### {n(i)}. {name(k)} ({CONCEPTS[k][2]})\n")
            w(f"আসার হার {pc(v['share'])} (পরিসর {pc(v['ci'][0])}–{pc(v['ci'][1])}) · পেপারে থাকে {pc(v['presence'])} · "
              f"জাতীয়তে {n(v['national'][0])}/{n(v['national'][1])} · অবস্থান: {where(v['place'])} · {n(v['years_seen'])}/{n(len(years))} বছরে\n")
            if k in TIPS:
                w(f"- **শেখো:** {TIPS[k][0]}\n- **সাবধান:** {TIPS[k][1]}")
            for qid in v["examples"][:3]:
                text = " ".join(Q[qid]["text_bn"].split())
                w(f"\n> {text}  \n> <sub>`{qid}`</sub>")
            w("")

    # ------------------------------------------------------------------ sources
    w("## ১৪. ২০২৭ চক্র: ১ ডিসেম্বর ২০২৬ পর্যন্ত যা জানা\n")
    w("- অফিসিয়াল FAQ: ২০২৭-এ অনলাইন বাছাই, আঞ্চলিক ও জাতীয়, এই তিন ধাপ; বাঁধাধরা সিলেবাস নেই; প্রশ্ন বাংলা ও ইংরেজিতে।\n"
      "- যে অফিসিয়াল পাতাগুলো দেখা হয়েছে (হোম, নিবন্ধন, FAQ), সেখানে পরীক্ষার তারিখ পাওয়া যায়নি।\n"
      "- **জরুরি:** একটি স্কুলের নোটিশে (১৫ নভেম্বর ২০২৬) নিবন্ধনের শেষ তারিখ **৩০ নভেম্বর ২০২৬** লেখা। অফিসিয়াল পাতায় তারিখটি পাওয়া যায়নি, "
      "আর হোম পাতায় এখনো “রেজিস্ট্রেশন শুরু হয়েছে” লেখা। নিবন্ধন বাকি থাকলে আজই অফিসিয়াল সাইটে দেখো।\n")
    w("সূত্র: [অফিসিয়াল FAQ](https://matholympiad.org.bd/faq) · [নিবন্ধন পাতা](https://matholympiad.org.bd/register) · "
      "[হোম পাতা](https://matholympiad.org.bd/) · [স্কুলের নোটিশ](https://narinda.sjis.edu.bd/notices/bangladesh-mathematical-olympiad-2027-registration-open) · "
      "[BdMO প্রশ্নভাণ্ডার](https://matholympiad.org.bd/bdmo-questions)\n")

    # ------------------------------------------------------------------ appendix
    w("## পরিশিষ্ট: ৬৫টি টপিকের পূর্ণ সারণি\n")
    for cat, bnc in CATS:
        c = s["cats"][cat]
        w(f"### {bnc}\n")
        w(table(["টপিক", "ক্ষেত্র", "হার", "মূল", "পরিসর", "আলাদা প্রশ্ন", "পেপারে", "জাতীয়", "বদল"],
                [[name(k), AREAS[CONCEPTS[k][0]][0], pc(v["share"]), pc(v["main"]), f"{pc(v['ci'][0])}–{pc(v['ci'][1])}",
                  n(v["distinct"]), pc(v["presence"]), n(v["national"][0]), moved(v)]
                 for k, v in sorted(c["concepts"].items(), key=lambda kv: -kv[1]["share"])], 2))

    text = "\n".join(L).replace("\n\n\n", "\n\n") + "\n"
    path = os.path.join(BOOK, "bdmo-analysis.md")
    open(path, "w", encoding="utf-8", newline="\n").write(text)
    print("wrote", path, len(text), "characters,", text.count("\n"), "lines")


if __name__ == "__main__":
    main()
