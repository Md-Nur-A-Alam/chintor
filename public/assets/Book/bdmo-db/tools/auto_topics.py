"""Keyword rules that guess topic-map ids from a problem's English (and Bangla) text.
Used for years without a hand-made topics_<year>.txt; the database marks these "auto"."""
import re

# (pattern, primary id, junior id), in priority order
RULES = [
    (r"probabilit|chance of|সম্ভাবনা কত", "p45", "j49"),
    (r"pigeonhole|guarantee|to be sure|certain that|নিশ্চিত", "p44", "j47"),
    (r"winning strategy|who (will )?wins?|play(s|ing)? a game|\bgame\b", "p46", "j53"),
    (r"liar|truth|lying|always lies", "p49", "j55"),
    (r"remainder|\bmod\b|ভাগশেষ", "p13", "j04"),
    (r"\bgcd\b|\blcm\b|greatest common|least common|গসাগু|লসাগু", "p12", "j03"),
    (r"trailing zero|zeros? at the end|factorial|\d!|\bn!", "p16", "j11"),
    (r"prime", "p11", "j05"),
    (r"divisors?|factors?\b", "p11", "j02"),
    (r"perfect (square|cube)|square number|cube number|পূর্ণবর্গ", "p14", "j13"),
    (r"divisible|multiples?\b|বিভাজ্য", "p10", "j01"),
    (r"units? digit|last (two )?digits?|\d+(th|st|nd|rd) digit", "p13", "j06"),
    (r"digits?\b|অঙ্ক|অংক", "p01", "j01"),
    (r"floor|greatest integer|⌊|integer part", "p19", "j11"),
    (r"base[- ]\d|binary", "p18", "j12"),
    (r"function|f\s*\(", "p21", "j25"),
    (r"polynomial", "p21", "j26"),
    (r"inequalit|maximum value|minimum value", "p23", "j24"),
    (r"sequence|series|\bterm\b|pattern|ধারা|অনুক্রম", "p20", "j21"),
    (r"\bsum of\b.*consecutive|consecutive.*\bsum", "p15", "j21"),
    (r"how many ways|number of ways|arrang|permutation|কতভাবে", "p38", "j45"),
    (r"paths?\b|stairs?|staircase|steps? at a time", "p40", "j50"),
    (r"colou?r|paint|chessboard|\bgrid\b|\bboard\b", "p42", "j44"),
    (r"handshake|graph|roads?\b.*cit|friends? with", "p48", "j51"),
    (r"circle|radius|circumference|diameter|tangent|chord|বৃত্ত", "p30", "j34"),
    (r"incircle|incenter|incentre|circumcent|circumcircle|orthocent|centroid", "p30", "j36"),
    (r"cyclic|concyclic", "p35", "j35"),
    (r"similar triangle|ratio of the areas?|ratio of.*area", "p27", "j32"),
    (r"shaded|shadow|area of|ক্ষেত্রফল", "p27", "j32"),
    (r"right[- ]angled|pythag|hypotenuse", "p31", "j31"),
    (r"cube\b|cuboid|volume|surface area|sphere|cylinder|cone\b", "p32", "j39"),
    (r"angle|∠|কোণ", "p24", "j29"),
    (r"perimeter|rectangle|square\b|পরিসীমা|আয়ত", "p26", "j32"),
    (r"triangle|quadrilateral|polygon|parallelogram|trapezi|rhombus|ত্রিভুজ", "p25", "j30"),
    (r"\bclock\b|hour hand|minute hand|calendar|birthday|day of the week|which day|monday|saturday", "p07", "j55"),
    (r"speed|km/h|km per|distance|tap|pipe|fill(s)? the|days? to (finish|complete)|workers?", "p06", "j19"),
    (r"average", "p08", "j18"),
    (r"percent|%|profit|discount|ratio|প্রতিশত|শতকরা|অনুপাত", "p04", "j18"),
    (r"fraction|decimal|ভগ্নাংশ", "p03", "j17"),
    (r"\bage[sd]?\b|years old|legs|বয়স", "p05", "j17"),
    (r"equation|solve|solutions?\b|real numbers?|find x|value of x", "p21", "j17"),
    (r"odd|even\b|parity", "p09", "j05"),
    (r"integer", "p11", "j08"),
    (r"how many", "p36", "j44"),
]
COMPILED = [(re.compile(p, re.I), a, b) for p, a, b in RULES]


def guess(category, text_en, text_bn=""):
    text = text_en + " " + text_bn
    ids = []
    for rx, p, j in COMPILED:
        if rx.search(text):
            i = p if category == "primary" else j
            if i not in ids:
                ids.append(i)
            if len(ids) == 2:
                break
    return ids or (["p02"] if category == "primary" else ["j60"])
