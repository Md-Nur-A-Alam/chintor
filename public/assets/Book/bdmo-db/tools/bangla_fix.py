"""Turn Bangla text extracted from a PDF in *visual glyph order* back into logical Unicode.

LaTeX/fontspec PDFs (NotoSerifBengali etc.) store glyphs left-to-right as drawn, so text
extraction gives  েথেক  for  থেকে,  পযর্ন্ত  for  পর্যন্ত,  সংখয্া  for  সংখ্যা.
The fixes below undo that, in this order:
  1. ya-phala  য্  written after its consonant      -> ্য
  2. reph      র্  drawn on top of the next cluster -> moved in front of that cluster
  3. pre-base vowel signs ি ে ৈ drawn before the cluster -> moved after it
  4. NFC composes ে+া -> ো and ে+ৗ -> ৌ ;  ঁা -> াঁ
"""
import re
import unicodedata

CONS = "ক-হৎড়ঢ়য়"        # consonants incl. ৎ ড় ঢ় য়
C = f"[{CONS}]়?"                                # consonant (+ optional nukta)
CLUSTER = f"(?:র্)?{C}(?:্{C})*"                    # optional reph + conjunct
PRE = "[িেৈ]"                          # ি ে ৈ
MOVED = ""                                      # placeholder for a reph already moved
PARK = {"ি": "", "ে": "", "ৈ": ""}   # vowels already in place


YA_HOST = f"(?:{C}|[অ-ঔ])"                 # a consonant, or অ/এ (অ্যা, এ্যা)


def _ya(s):
    # ya-phala under a below-base vowel: ন ূ য্ -> ন ্য ূ   (ন্যূনতম)
    s = re.sub(f"({C})([ুূৃ])য্", lambda m: m.group(1) + "্য" + m.group(2), s)
    # plain ya-phala: X য ্ -> X ্ য
    return re.sub(f"({YA_HOST})য্", lambda m: m.group(1) + "্য", s)


def fix(s: str) -> str:
    s = s.replace("​", "").replace("‌", "")
    # 1. ya-phala: consonant + য + ্  ->  consonant + ্ + য
    s = _ya(s)
    # ya-phala glyph drawn after a below-base vowel: নূ + ্য -> ন্যূ
    s = re.sub("([ুূৃ])্য", lambda m: "্য" + m.group(1), s)
    # 2b. reph after a consonant cluster (and its ী ু ূ ৃ) belongs to that cluster:
    #     X র্ -> র্ X  (পযর্ন্ত -> পর্যন্ত),  থীর্ -> র্থী  (শিক্ষার্থী)
    #     A moved reph is parked as MOVED so the other reph rule cannot grab it again.
    s = re.sub(f"({C}(?:্{C})*)([ীুূৃ]*)র্", lambda m: MOVED + m.group(1) + m.group(2), s)
    # 2a. reph right after a pre-base vowel belongs to the following cluster:  ি র্ X -> র্ X ি
    #     the vowel it places is parked too, so step 3 does not move it a second time
    s = re.sub(f"({PRE})র্({C}(?:্{C})*)", lambda m: MOVED + m.group(2) + PARK[m.group(1)], s)
    s = s.replace(MOVED, "র্")
    # 1 again: ya-phala that sat behind a reph (ঘর্য্ -> র্ঘয্ -> র্ঘ্য)
    s = _ya(s)
    # 3. pre-base vowel signs go after their cluster (with a chandrabindu riding on them: িঁস -> সিঁ)
    s = re.sub(f"({PRE})ঁ({CLUSTER})", lambda m: m.group(2) + m.group(1) + "ঁ", s)
    s = re.sub(f"({PRE})({CLUSTER})", lambda m: m.group(2) + m.group(1), s)
    for v, p in PARK.items():
        s = s.replace(p, v)
    # 4. composition and chandrabindu order
    s = unicodedata.normalize("NFC", s)
    s = re.sub("ঁ ?া", "াঁ", s)
    s = re.sub("ঁ ?ো", "োঁ", s)
    return s


if __name__ == "__main__":
    tests = {
        "েথেক": "থেকে", "পযর্ন্ত": "পর্যন্ত", "কয়িট": "কয়টি", "পূণর্সংখয্া": "পূর্ণসংখ্যা",
        "আেছ": "আছে", "মেধয্": "মধ্যে", "অংকিট": "অংকটি", "প্রিতিট": "প্রতিটি",
        "সেবর্াচ্চ": "সর্বোচ্চ", "েপৗঁছােনার": "পৌঁছানোর", "চাির্জ​ং": "চার্জিং",
        "কঁাটা": "কাঁটা", "েমেট্রােরেলর": "মেট্রোরেলের", "ৈবধ": "বৈধ", "ৈদঘর্য্": "দৈর্ঘ্য",
        "িবভাজয্": "বিভাজ্য", "সহেমৗিলক": "সহমৌলিক", "বগর্েক্ষেত্রর": "বর্গক্ষেত্রের",
        "েকৗশল": "কৌশল", "স্পশর্": "স্পর্শ", "িনখুঁত": "নিখুঁত",
        "শূেনয্র": "শূন্যের", "ৈদেঘর্য্র": "দৈর্ঘ্যের", "সাংিখয্ক": "সাংখ্যিক",
        "অয্ান্ড্রেয়ড": "অ্যান্ড্রয়েড", "নূয্নতম": "ন্যূনতম", "নূ্যনতম": "ন্যূনতম", "বয্বহার": "ব্যবহার",
        "পরবতীর্": "পরবর্তী", "িশক্ষাথীর্": "শিক্ষার্থী", "িনির্দ​ষ্ট": "নির্দিষ্ট",
        "িঁস​িড়র": "সিঁড়ির", "অন্তবৃর্ত্ত": "অন্তর্বৃত্ত", "বজর্ন": "বর্জন", "চতুভুর্েজ": "চতুর্ভুজে",
    }
    bad = 0
    for k, v in tests.items():
        got = fix(k)
        if got != v:
            bad += 1
            print("FAIL", k, "->", got, "expected", v)
    print("ok" if not bad else f"{bad} failures")
