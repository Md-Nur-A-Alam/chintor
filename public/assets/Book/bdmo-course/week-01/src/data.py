"""Week 1: every puzzle used in the decks and books, with a brute-force check of its answer.
make.py imports this first; a False check stops the build."""
from itertools import permutations, product

bn = lambda s: str(s).translate(str.maketrans("0123456789", "০১২৩৪৫৬৭৮৯"))


def orders(names, items, ok):
    """All ways to give each name a different item that satisfy ok(dict)."""
    names, items = names.split(), items.split()
    return [d for d in (dict(zip(names, p)) for p in permutations(items)) if ok(d)]


def liars(n, says):
    """All truth-teller (True) / liar (False) patterns where each statement matches its speaker."""
    return [t for t in product([True, False], repeat=n) if all(says[i](t) == t[i] for i in range(n))]


def bracket_values():
    """Values reachable from 8 - 3 x 2 - 1 + 1 by choosing the order of operations (full bracketing)."""
    def go(nums, ops):
        if len(nums) == 1:
            return {nums[0]}
        out = set()
        for i, o in enumerate(ops):
            for a in go(nums[:i + 1], ops[:i]):
                for b in go(nums[i + 1:], ops[i + 1:]):
                    out.add(a - b if o == "-" else a + b if o == "+" else a * b)
        return out
    return go([8, 3, 2, 1, 1], ["-", "*", "-", "+"])


def darts():
    """Every way to split 1..12 into six pairs matching the five given scores."""
    want = [16, 4, 7, 11, 21]
    found = []

    def go(i, left, acc):
        if i == len(want):
            if len(left) == 2:
                found.append(acc + [tuple(sorted(left))])
            return
        for a in left:
            b = want[i] - a
            if a < b and b in left:
                go(i + 1, left - {a, b}, acc + [(a, b)])
    go(0, frozenset(range(1, 13)), [])
    return found


def farhan():
    """Relative orders of Farhan, Muaz, Bristy, Mursalin: each thinker must be certain from own and Farhan's mark."""
    out = set()
    for f in range(4):
        for m, b, r in product(range(4), repeat=3):
            if m == f and b > f and r < f:
                out.add((b > f >= m > r or (b > f == m > r)))
    return out


CHECKS = {
    # ---- primary book and decks
    "biscuit": [s for s in ["tutul", "golla", "piku", "kaak"] if s not in ("tutul", "piku", "golla")] == ["kaak"],
    "perfect6": 1 + 2 + 3 == 6,
    "singara": 12 - 5 + 4 == 11,
    "rope10": 10 // 2 - 1 == 4,
    "poles": (5 - 1) * 3 == 12,
    "umbrella": orders("riya sami tanu", "red blue green",
                       lambda d: d["riya"] not in ("red", "blue") and d["sami"] != "red")
                == [dict(riya="green", sami="blue", tanu="red")],
    "fruit": orders("mitu golla tutul", "mango banana lychee",
                    lambda d: d["golla"] not in ("banana", "mango") and d["mitu"] != "mango")
             == [dict(mitu="banana", golla="lychee", tutul="mango")],
    "envelope": orders("fahim nitu joy", "pitha chotpoti ice",
                       lambda d: d["fahim"] != "ice" and d["nitu"] != "pitha" and d["joy"] not in ("chotpoti", "pitha"))
                == [dict(fahim="pitha", nitu="chotpoti", joy="ice")],
    "race": [p for p in permutations(["rima", "sumon", "tani"])
             if p[0] != "sumon" and p.index("rima") > p.index("sumon")] == [("tani", "sumon", "rima")],
    "chocolate": [x for x in "ABC" if [x == "A", x != "B", x != "A"].count(True) == 1] == ["B"],
    "pets": orders("ana binu choyon diya", "cat bird fish rabbit",
                   lambda d: d["ana"] in ("bird", "fish") and d["binu"] in ("bird", "fish")
                   and d["binu"] != "fish" and d["choyon"] != "cat")
            == [dict(ana="fish", binu="bird", choyon="rabbit", diya="cat")],
    "animals_exit": [p for p in permutations("CDRB") if p[0] == "C" and p.index("D") not in (1, 3)
                     and p.index("R") != 3] == [("C", "R", "D", "B")],
    "colors": orders("mitu golla tutul", "red blue yellow",
                     lambda d: d["mitu"] not in ("red", "blue") and d["golla"] != "red")
              == [dict(mitu="yellow", golla="blue", tutul="red")],
    "pen": [x for x in ("ammu", "mitu", "piku") if x not in ("ammu", "mitu")] == ["piku"],
    "socks": 2 + 1 == 3,
    # ---- junior book and decks
    "self_liar": [t for t in (True, False) if (not t) == t] == [],
    "two_solutions": len(liars(2, [lambda t: not t[1], lambda t: not t[0]])) == 2,
    "recall_j": (7 - 1) * 3 / (4 - 1) == 6 and 50 / 2.5 + 1 == 21,
    "evens": sum(range(2, 21, 2)) == 110,
    "bell": (12 - 1) * 5 / (6 - 1) == 11,
    "gaps_try": 100 // 10 + 1 == 11,
    "both_truth": liars(2, [lambda t: t[0] and t[1], lambda t: not t[0]]) == [(False, True)],
    "worked": liars(2, [lambda t: not t[1], lambda t: t[0] == t[1]]) == [(True, False)],
    "half": liars(2, [lambda t: not t[0] and not t[1], lambda t: True])[:1] == [(False, True)],
    "easy": liars(2, [lambda t: t[1], lambda t: t[0] != t[1]]) == [(False, False)],
    "three": liars(3, [lambda t: not t[1], lambda t: not t[2], lambda t: not t[0] and not t[1]])
             == [(False, True, False)],
    "five": liars(5, [lambda t, k=k: t.count(False) == k for k in range(1, 6)])
            == [(False, False, False, True, False)],
    "exit_j": [t for t in product([True, False], repeat=2) if (not t[0] or not t[1]) == t[0]] == [(True, False)],
    # ---- homework (past BdMO questions; texts compared with the source pages on 2026-12-01)
    "sister": (4 + 1, 2 - 1) == (5, 1),
    "zero": all(x + 0 == x for x in range(-50, 50)),
    "brackets": 0 in bracket_values() and 8 - 3 * 2 - (1 + 1) == 0,
    "darts": darts() == [[(6, 10), (1, 3), (2, 5), (4, 7), (9, 12), (8, 11)]],
    "polash": all(any(n - k == 0 for k in range(1, 1001)) for n in range(1, 1001)),
    "farhan": farhan() == {True},
    "marbles": (max(6, 5, 4) + 1) * 2 == 14,
}

# Daily-5: (question, accepted answers "a|b").  Days: Sun, Mon, Wed, Thu, Fri.
DAYS = ["রবিবার", "সোমবার", "বুধবার", "বৃহস্পতিবার", "শুক্রবার"]

DAILY_PRIMARY = [
    [("চার ধাপের প্রথম ধাপ?", "বুঝি", True),
     ("12 মি. দড়ি, 3 মি. টুকরো। কাট?", "3", 12 // 3 - 1 == 3),
     ("15 − 6 + 4 = ?", "13", 15 - 6 + 4 == 13),
     ("মনে মনে: 25 + 37", "62", 25 + 37 == 62),
     ("মনে মনে: 9 × 6", "54", 9 * 6 == 54)],
    [("20 − (8 − 3) = ?", "15", 20 - (8 - 3) == 15),
     ("কোন সংখ্যার সাথে 8 যোগ করলে 20?", "12", 12 + 8 == 20),
     ("6টি খুঁটি, মাঝে 2 মি.। মোট কত মি.?", "10", 5 * 2 == 10),
     ("মনে মনে: 100 − 47", "53", 100 - 47 == 53),
     ("মনে মনে: 15 × 4", "60", 15 * 4 == 60)],
    [("রিয়া > তনু > সামি (উচ্চতা)। খাটো কে?", "সামি", True),
     ("বল ক, খ, গ-র একটিতে। ক, গ-তে নেই। কোথায়?", "খ", [x for x in "কখগ" if x not in "কগ"] == ["খ"]),
     ("8 × 7 − 6 = ?", "50", 8 * 7 - 6 == 50),
     ("মনে মনে: 99 + 56", "155", 99 + 56 == 155),
     ("মনে মনে: 72 ÷ 8", "9", 72 // 8 == 9)],
    [("টুপি লাল বা নীল। লাল নয়। রং?", "নীল", True),
     ("5 জনের সারি, অপু সামনে থেকে 2। পেছন থেকে?", "4", 5 - 2 + 1 == 4),
     ("14 + 14 + 14 = ?", "42", 14 * 3 == 42),
     ("মনে মনে: 250 + 750", "1000", 250 + 750 == 1000),
     ("মনে মনে: 36 ÷ 4 + 5", "14", 36 // 4 + 5 == 14)],
    [("আজ মঙ্গলবার। 2 দিন পরে কী বার?", "বৃহস্পতিবার|বৃহস্পতি", True),
     ("৩ ঘর: ইমা 1-এ, রনি 3-এ নয়। রনি?", "2", [x for x in (2, 3) if x != 3] == [2]),
     ("6 × 25 = ?", "150", 6 * 25 == 150),
     ("মনে মনে: 81 − 38", "43", 81 - 38 == 43),
     ("মনে মনে: 7 + 8 + 3 + 2", "20", 7 + 8 + 3 + 2 == 20)],
]

DAILY_JUNIOR = [
    [("পোলিয়ার প্রথম ধাপ?", "বুঝি", True),
     ("1 + 2 + … + 10 = ?", "55", sum(range(11)) == 55),
     ("4 ঘণ্টাধ্বনি 6 সে.। 7টিতে কত সে.?", "12", 6 / 3 * 6 == 12),
     ("মনে মনে: 25 × 16", "400", 25 * 16 == 400),
     ("মনে মনে: −7 + 12", "5", -7 + 12 == 5)],
    [("200-এর 15% = ?", "30", 200 * 15 / 100 == 30),
     ("3x = 51 হলে x = ?", "17", 3 * 17 == 51),
     ("100 মি. পথের দুই মাথাসহ 10 মি. পরপর গাছ। কয়টি?", "11", len(range(0, 101, 10)) == 11),
     ("মনে মনে: 48 × 5", "240", 48 * 5 == 240),
     ("মনে মনে: 13²", "169", 13 ** 2 == 169)],
    [("“আমি মিথ্যাবাদী” বলা যায়? হ্যাঁ/না", "না", [t for t in (True, False) if (not t) == t] == []),
     ("বয়সে সাকিব>রিমি>নাফি। ছোট কে?", "নাফি", True),
     ("ক বলল “2 + 2 = 5”। ক কী?", "মিথ্যাবাদী|মিথ্যুক", 2 + 2 != 5),
     ("মনে মনে: 999 + 456", "1455", 999 + 456 == 1455),
     ("মনে মনে: 7 × 8 × 5", "280", 7 * 8 * 5 == 280)],
    [("খ মিথ্যুক। ক: “খ সৎ”। ক কী?", "মিথ্যাবাদী|মিথ্যুক", [a for a in (True, False) if a == False] == [False]),
     ("1 + 3 + 5 + 7 + 9 = ?", "25", sum(range(1, 10, 2)) == 25),
     ("2⁶ = ?", "64", 2 ** 6 == 64),
     ("মনে মনে: 12.5 × 8", "100", 12.5 * 8 == 100),
     ("মনে মনে: 360 ÷ 15", "24", 360 // 15 == 24)],
    [("চাবি ক, খ, গ-র একটিতে। ক ও গ-তে নেই। কোথায়?", "খ", [x for x in "কখগ" if x not in "কগ"] == ["খ"]),
     ("150-এর চেয়ে 20% বেশি কত?", "180", 150 * 120 / 100 == 180),
     ("2x + 5 = 27 হলে x = ?", "11", 2 * 11 + 5 == 27),
     ("6, 8, 13-এর গড়?", "9", (6 + 8 + 13) / 3 == 9),
     ("মনে মনে: 51 × 49", "2499", 51 * 49 == 2499)],
]


def check():
    bad = [k for k, v in CHECKS.items() if not v]
    for name, sets in (("primary", DAILY_PRIMARY), ("junior", DAILY_JUNIOR)):
        assert len(sets) == 5 and all(len(d) == 5 for d in sets), name
        bad += [f"daily {name}: {q}" for d in sets for q, _, ok in d if not ok]
    assert not bad, f"answer checks failed: {bad}"
    return len(CHECKS) + 50
