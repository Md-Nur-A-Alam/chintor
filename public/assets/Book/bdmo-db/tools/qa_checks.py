"""Flag extracted problems that need a human look.

usage: python -I -X utf8 qa_checks.py tools/raw_<year>.json
"""
import collections
import json
import re
import sys

BN = str.maketrans("০১২৩৪৫৬৭৮৯", "0123456789")
SUP = str.maketrans("⁰¹²³⁴⁵⁶⁷⁸⁹₀₁₂₃₄₅₆₇₈₉", "01234567890123456789")


def digits(t):
    return collections.Counter(re.findall(r"\d", t.translate(BN).translate(SUP)))


def check(p):
    why = []
    bn, en = p["text_bn"], p["text_en"]
    both = bn + " " + en
    if "�" in both:
        why.append("unmapped-char")
    if re.search(r"\^\(|_\(", both):
        why.append("script")
    if "stack" in p["flags"] and re.search(r"[₀-₉]|[¹²³⁴-⁹]\s*[A-Za-z(]|(?:^|\s)[⁰-⁹₀-₉]+(?:\s|$)", both):
        why.append("stacked")
    if re.search(r"(?:^|[\s(“])[া-্]|্(?![ক-হড়-য়])|[-]|[ািীুূৃেৈোৌ]{2}", bn):
        why.append("bangla")
    if not en or not bn:
        why.append("missing-language")
    a, b = digits(bn), digits(en)
    diff = (a - b) + (b - a)
    if sum(diff.values()) >= 2:
        why.append("digits:bn-%s/en-%s" % ("".join(sorted((a - b).elements())), "".join(sorted((b - a).elements()))))
    if re.search(r"[.?।]\s*$", bn) is None:
        why.append("bn-end")
    if re.search(r"[.?)\]]\s*$", en) is None:
        why.append("en-end")
    return why


if __name__ == "__main__":
    data = json.load(open(sys.argv[1], encoding="utf-8"))
    n = 0
    for p in data["problems"]:
        w = check(p)
        if w:
            n += 1
            print(p["category"][0], p["set_slug"], p["no"], "p%d" % p["page"], " ".join(w))
    print("to check:", n, "of", len(data["problems"]))
