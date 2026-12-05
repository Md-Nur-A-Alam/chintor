"""Unicode for the Kalpurush conjunct glyphs that have no name inside the BdMO 2024 PDFs.

The PDFs' own text mapping is wrong for these (অলিম্পিয়াড extracts as অণলণিয়াড), but the embedded
font keeps the original glyph names / ids, so each glyph can be mapped exactly.  Labels were
read from rendered outlines and the words they appear in."""
import json
import os
import re

LABELS = {
    150: "্য", 153: "ক্ট", 154: "ক্ত", 159: "ক্র", 160: "ক্ল", 162: "ক্ষ", 167: "ক্স",
    170: "গু", 176: "গ্ন", 178: "গ্র", 181: "গ্ল", 186: "ঙ্ক", 191: "ঙ্গ", 196: "চ্চ", 197: "চ্ছ",
    209: "জ্ঞ", 213: "ঞ্চ", 215: "ঞ্ছ", 216: "ঞ্জ", 219: "ট্ট", 222: "ট্র", 228: "ড্র",
    243: "ত্ত", 244: "ত্ত্ব", 246: "ত্ন", 247: "ত্ম", 248: "ত্র", 252: "ত্ব",
    262: "দ্ধ", 265: "দ্ভ", 268: "দ্র", 271: "দ্ব", 278: "ন্ট", 281: "ন্ড", 284: "ন্ত",
    285: "ন্তু", 290: "ন্দ", 291: "ন্দ্র", 293: "ন্ধ", 296: "ন্ন", 297: "ন্ম", 299: "ন্ব",
    300: "ন্স", 302: "প্ত", 308: "প্র", 328: "ব্ল", 335: "ম্ন", 336: "ম্প", 340: "ম্ব",
    341: "ম্ভ", 347: "রু", 348: "রূ", 353: "ল্ট", 359: "ল্প", 364: "ল্ল", 365: "শু",
    366: "শ্চ", 369: "শ্ন", 371: "শ্ব", 372: "শ্র", 379: "ষ্ট", 381: "ষ্ঠ", 389: "স্ক",
    393: "স্ট", 394: "স্ট্র", 396: "স্ত", 400: "স্থ", 402: "স্প", 407: "স্ব", 413: "হু",
    414: "হৃ", 416: "হ্ন", 433: "ে", 434: "ৈ", 435: "র্",
}


# ShonarBangla has its own glyph numbering (Kushtia and Rangpur pages of 2024).
#  = an i-kar already inside a ligature (see bangla_fix.PARK).
SHONAR = {
    321: "ে", 322: "ৈ", 369: "র্", 422: "্য", 423: "ক্র", 438: "ত্র", 444: "প্র", 460: "ট",
    462: "ঠ", 474: "ক্ল", 479: "ক্ষ", 493: "ঙ্ক", 501: "চ্চ", 559: "ন্ড", 562: "ন্ত্র", 568: "ন্দ",
    571: "ন্ধ", 572: "ন্ন", 579: "প্ত", 597: "ম্ন", 619: "ল্প", 632: "ষ্ক", 634: "ষ্ট", 645: "স্ক",
    657: "স্প", 661: "স্ল", 670: "ীর্", 678: "গু", 689: "জ্ব", 703: "দ্ব", 735: "ম্ব", 740: "শু",
    760: "হু", 830: "দু",
}


FAMILIES = {"Kalpurush": "Kalpurush", "ShonarBangla": "ShonarBangla", "Shonar Bangla": "ShonarBangla",
            "SolaimanLipi": "SolaimanLipi", "SolaimanLipiNormal": "SolaimanLipiNormal"}
# hand labels per family
SOLAIMAN = {}
SOLAIMANNORMAL = {}

LABELS.update({0: '', 47: '×', 48: '÷', 55: 'ঈ', 109: '্', 148: '−', 152: 'ক্ক', 164: 'ক্ষ্ম', 206: 'জ্জ', 211: 'জ্ব', 231: 'ণ্ট', 235: 'ণ্ড', 249: 'ত্রু', 275: 'ধ্রু', 277: 'ধ্ব', 282: 'ন্ড্র', 286: 'ন্ত্র', 305: 'প্ন', 311: 'প্ল', 315: 'ফ্ল', 320: 'ব্দ', 323: 'ব্ব', 325: 'ব্র', 326: 'ব্রু', 329: 'ভ্র', 343: 'ম্ম', 344: 'ম্র', 355: 'ল্ড', 367: 'শ্ছ', 370: 'শ্ম', 373: 'শ্রী', 376: 'শ্ল', 377: 'ষ্ক', 383: 'ষ্প', 390: 'স্ক্র', 397: 'স্তু', 398: 'স্ত্র', 408: 'স্ম', 409: 'স্র', 418: 'হ্ম', 432: 'ৗঁ', 456: 'দ্', 465: 'র্', 471: 'হ্', 535: '·'})

SOLAIMAN.update({134: 'ে', 135: 'ৈ', 136: 'র্', 177: '্য', 178: 'ক্র', 181: 'গ্র', 186: 'ট্র', 190: 'ত্র', 193: 'দ্র', 197: 'প্র', 199: 'ব্র', 204: 'শ্র', 208: 'হ্র', 213: 'ক্ট', 215: 'ক্ত', 224: 'ক্ল', 225: 'ক্ষ', 227: 'ক্ষ্ম', 228: 'ক্স', 233: 'গ্ন', 237: 'ঙ্ক', 242: 'ঙ্গ', 247: 'চ্চ', 248: 'চ্ছ', 253: 'জ্জ', 257: 'ঞ্চ', 259: 'ঞ্জ', 261: 'ট্ট', 277: 'ত্ত', 280: 'ত্ন', 281: 'ত্ম', 289: 'দ্ধ', 292: 'দ্ভ', 298: 'ন্ট', 301: 'ন্ড', 302: 'ন্ড্র', 304: 'ন্ত', 309: 'ন্দ', 311: 'ন্দ্র', 312: 'ন্ধ', 315: 'ন্ন', 316: 'ন্ম', 319: 'প্ত', 323: 'প্ল', 326: 'ফ্ল', 328: 'ব্দ', 338: 'ম্ন', 340: 'ম্প', 342: 'ম্প্ল', 345: 'ম্ভ', 349: 'ম্ল', 353: 'ল্ক', 355: 'ল্ট', 357: 'ল্ড', 358: 'ল্ড্র', 363: 'ল্ফ', 366: 'ল্ল', 368: 'শ্চ', 370: 'শ্ন', 372: 'শ্ল', 373: 'ষ্ক', 375: 'ষ্ট', 377: 'ষ্ঠ', 384: 'স্ক', 387: 'স্ট', 388: 'স্ট্র', 389: 'স্ত', 391: 'স্ত্র', 392: 'স্ত্র', 393: 'স্থ', 394: 'স্ন', 395: 'স্প', 396: 'স্প্র', 397: 'স্প্ল', 398: 'স্ফ', 399: 'স্ফ্র', 400: 'স্ম', 401: 'স্ল', 404: 'হ্ন', 418: 'ত্ব', 420: 'দ্ব', 426: 'ম্ব', 429: 'শ্ব', 430: 'স্ব', 435: 'গু', 436: 'গ্রু', 446: 'দু', 451: 'ন্তু', 458: 'ব্রু', 468: 'রু', 469: 'রূ', 471: 'শু', 487: 'হু', 548: ''})
SOLAIMANNORMAL.update({392 + i: d for i, d in enumerate("০১২৩৪৫৬৭৮৯")})
SOLAIMANNORMAL.update({344: "ে", 349: "ট"})
SOLAIMANNORMAL.update({322: "।", 325: "ং", 327: "অ", 328: "আ", 331: "উ", 335: "এ", 339: "ক", 340: "খ",
                       341: "গ", 345: "ছ", 351: "ড", 353: "ণ", 354: "ত", 355: "থ", 356: "দ", 357: "ধ",
                       358: "ন", 359: "প", 360: "ফ", 361: "ব", 363: "ম", 364: "য", 365: "র", 366: "ল",
                       367: "শ", 369: "স", 370: "হ", 372: "া", 373: "ি", 374: "ী", 375: "ু", 379: "ে",
                       385: "ড়", 387: "য়", 435: "ন্", 490: "্য", 493: "র্", 494: "ে", 503: "ক্র",
                       563: "ত্র", 608: "ম্ন", 612: "ম্ভ", 668: "গু", 674: "দু", 675: "শু", 707: "কু"})
SOLAIMANNORMAL.update({329: "ই", 342: "ঘ", 346: "জ", 562: "ত্ত", 595: "প্র", 631: "শ্র",
                       637: "ষ্ট", 638: "ষ্ঠ", 649: "স্থ"})
TABLES = {"Kalpurush": LABELS, "ShonarBangla": SHONAR, "SolaimanLipi": SOLAIMAN,
          "SolaimanLipiNormal": SOLAIMANNORMAL}


def family_of(font):
    """'ABCDEF+Kalpurush,Bold' -> 'Kalpurush'; None for non-Bangla fonts."""
    name = font.split("+")[-1]
    if name.startswith("SolaimanLipi-Bold"):
        return "SolaimanLipiNormal"          # the 2023 bold face shares the "Normal" build's ids
    return FAMILIES.get(name.split("-")[0].split(",")[0])


def unicode_for(name, fallback, family="Kalpurush"):
    """name: glyph name in the embedded font; fallback: what the PDF claims the glyph is."""
    if re.fullmatch(r"(?:uni(?:[0-9A-F]{4})+)", name):
        h = name[3:]
        return "".join(chr(int(h[i:i + 4], 16)) for i in range(0, len(h), 4))
    m = re.fullmatch(r"glyph(\d{5})", name)
    table = LABELS if family == "Kalpurush" else SHONAR
    if m and int(m.group(1)) in table:
        return table[int(m.group(1))]
    return fallback


_UNI = None


def unicode_gid(family, gid, fallback):
    """Unicode for glyph id `gid` of a Bangla family: hand label, else the name some subset gave
    the glyph (glyph_uni.json), else whatever the PDF claims."""
    global _UNI
    if _UNI is None:
        path = os.path.join(os.path.dirname(os.path.abspath(__file__)), "glyph_uni.json")
        _UNI = {f: {int(g): u for g, u in t.items()} for f, t in json.load(open(path, encoding="utf-8")).items()}
    table = TABLES.get(family, {})
    if gid in table:
        return table[gid]
    return _UNI.get(family, {}).get(gid, fallback)
