"""Per-year facts that the question booklets do not carry in a machine-readable way."""

YEAR_META = {
    "2026": {
        "edition": 24,
        "read_through": True,
        "source": {
            "file": "sources/2026/bdmo2026_regional_national.pdf",
            "title": "BdMO 2026 Regional & National Rounds — Questions",
            "url": "https://drive.google.com/file/d/13ny5HrwFQ8tJo2Gel5OqAyTDXSCvHixZ/view",
        },
        "rounds_missing": {"online": "Online selection (19 December 2025) questions are not in the official booklet."},
        "national_date": "2026-03-07",
        "sets": {
            "khulna-sirajganj": {"name_en": "Khulna & Sirajganj", "name_bn": "খুলনা ও সিরাজগঞ্জ", "regions": ["khulna", "sirajganj"]},
            "chattogram-cumilla": {"name_en": "Chattogram & Cumilla", "name_bn": "চট্টগ্রাম ও কুমিল্লা", "regions": ["chattogram", "cumilla"]},
            "dhaka": {"name_en": "Dhaka", "name_bn": "ঢাকা", "regions": ["dhaka"]},
            "sylhet": {"name_en": "Sylhet", "name_bn": "সিলেট", "regions": ["sylhet"]},
            "kushtia-rajshahi-rangpur": {"name_en": "Kushtia, Rajshahi & Rangpur", "name_bn": "কুষ্টিয়া, রাজশাহী ও রংপুর", "regions": ["kushtia", "rajshahi", "rangpur"]},
            "mymensingh-barishal": {"name_en": "Mymensingh & Barishal", "name_bn": "ময়মনসিংহ ও বরিশাল", "regions": ["mymensingh", "barishal"]},
            "dinajpur": {"name_en": "Dinajpur", "name_bn": "দিনাজপুর", "regions": ["dinajpur"]},
        },
    },
    "2024": {
        "read_through": False,
        "source": {"file": "sources/2024/", "title": "BdMO 2024 — Primary, Junior and National papers"},
        "rounds_missing": {"selection": "No online selection paper in the 2024 folder."},
    },
    "2023": {
        "read_through": False,
        "source": {"file": "sources/2023/", "title": "BdMO 2023 — Selection, Regional and National question papers"},
        "national_date": "2023-02-10",
    },
    "2022": {
        "read_through": True,
        "source": {"file": "sources/2022/", "title": "BdMO 2022 — Selection, Regional, Divisional and National question papers"},
        "national_date": "2022-03-11",
    },
    "2021": {
        "read_through": True,
        "source": {"file": "sources/2021/", "title": "BdMO 2021 — Selection (Dhaka district), Regional and National question papers"},
        "notes": ["The regional and national papers do not print their dates."],
        "sets": {"all": {"name_en": "Regional", "name_bn": "আঞ্চলিক", "regions": []}},
    },
    "2020": {
        "read_through": True,
        "source": {"file": "sources/2020/BdMO-2020-All-Problem-Set.pdf", "title": "BdMO 2020 Full Problemset"},
        "notes": ["The compilation prints no question numbers or dates; questions are numbered here in printed order.",
                  "Several rows are repeated inside the regional sections; they are kept as printed (see same_as)."],
        "sets": {"preliminary": {"name_en": "Preliminary", "name_bn": "প্রিলিমিনারি", "regions": []},
                 "all": {"name_en": "Regional", "name_bn": "আঞ্চলিক", "regions": []}},
    },
    "2019": {
        "read_through": False,
        "source": {"file": "sources/2019/", "title": "BdMO 2019 — Selection, Regional and National question papers"},
        "national_date": "2019-03-01",
        "notes": ["The selection papers print no date. Papers named 'Sample N' in the source folder do not say which district they are from, except where the page does."],
        "sets": {
                 "sample-1": {"name_en": "Sample 1", "name_bn": "নমুনা ১", "regions": []},
                 "sample-2": {"name_en": "Sample 2", "name_bn": "নমুনা ২", "regions": []},
                 "sample-3": {"name_en": "Sample 3", "name_bn": "নমুনা ৩", "regions": []},
                 "sample-4": {"name_en": "Sample 4", "name_bn": "নমুনা ৪", "regions": []},
                 "sample-5": {"name_en": "Sample 5 (headed Panchagarh)", "name_bn": "নমুনা ৫ (পঞ্চগড় লেখা)", "regions": ["panchagarh"]},
                 "sample-6": {"name_en": "Sample 6", "name_bn": "নমুনা ৬", "regions": []},
                 "sample-7": {"name_en": "Sample 7", "name_bn": "নমুনা ৭", "regions": []},
                 "sample-8": {"name_en": "Sample 8", "name_bn": "নমুনা ৮", "regions": []},
        },
    },
}
