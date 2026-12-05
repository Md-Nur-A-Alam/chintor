"""Which pages of which file hold which question set, per year."""

R2023 = [("Jashore", "2023-01-05"), ("Khulna", "2023-01-06"), ("Rajshahi", "2023-01-06"), ("Faridpur", "2023-01-07"),
         ("Kushtia", "2023-01-07"), ("Narayanganj", "2023-01-09"), ("Brahmanbaria", "2023-01-11"),
         ("Dinajpur", "2023-01-12"), ("Cox's Bazar", "2023-01-12"), ("Rangpur", "2023-01-13"),
         ("Chattogram", "2023-01-13"), ("Bogura", "2023-01-14"), ("Feni", "2023-01-14"), ("Dhaka", "2023-01-20"),
         ("Cumilla", "2023-01-21"), ("Gazipur", "2023-01-23"), ("Mymensingh", "2023-01-27"),
         ("Barishal", "2023-01-28"), ("Sylhet", "2023-01-28")]


def slug(name):
    return name.lower().replace("'", "").replace(" ", "-")


D22 = "BdMO_2022_Questions/BdMO-2022-Questions/"

S19 = "BdMO_2019_Selection_round/BdMO 2019 - Selection round/"
R19 = "BdMO_2019_Regional/BdMO 2019 - Regional/"
N19 = "BdMO_2019_National/BdMO 2019 - National/"

JOBS = {
    "2023": [
        {"file": "BdMO 2023 Selection Olympiad Questions.pdf", "layout": "table", "round": "selection",
         "set": "online", "set_name": "Online", "date": "2022-12-30", "gap": 0.12,
         "small": 11.5},
        *[{"file": "BdMO 2023 All Regional Questions.pdf", "layout": "table", "round": "regional",
           "set": slug(n), "set_name": n, "date": d, "gap": 0.15, "pages": list(range(i * 8, i * 8 + 8))}
          for i, (n, d) in enumerate(R2023)],
        {"file": "BdMO 2023 National Olympiad Questions.pdf", "layout": "list", "round": "national",
         "set": "national", "set_name": "National", "date": "2023-02-10", "gap": 0.12, "footer": 60,
         "meta": {"primary": {"hours": 2}, "junior": {"hours": 3}}},
    ],
    "2022": [
        {"file": D22 + "1. BdMO-2022-Selection-Questions.pdf", "layout": "table", "round": "selection",
         "set": "online", "set_name": "Online", "date": "2022-01-28", "gap": 0.15},
        {"file": D22 + "2. BdMO-2022-Regional-Questions.pdf", "layout": "table", "round": "regional",
         "set": "online", "set_name": "Online", "date": "2022-02-04", "gap": 0.15},
        {"file": D22 + "3. BdMO-2022-Divisional-Questions.pdf", "layout": "table", "round": "divisional",
         "set": "online", "set_name": "Online", "date": "2022-02-18", "gap": 0.15},
        {"file": D22 + "4. BdMO-2022-National-Questions.pdf", "layout": "list", "round": "national",
         "set": "national", "set_name": "National", "date": "2022-03-11", "gap": 0.15, "small": 8.2,
         "header_y": 165, "footer": 87, "start": r"^সমস্যা\s*([০-৯]{1,2})\s*[:ঃ]\s*(.*)$",
         "meta": {"primary": {"hours": 1.5}, "junior": {"hours": 1.5}}},
    ],
    "2021": [
        j for c in ("Primary", "Junior") for j in (
            {"file": f"BdMO_Selection_2021_All/BdMO Selection 2021 {c}.pdf", "layout": "table",
             "round": "selection", "set": "dhaka", "set_name": "Dhaka", "date": "2021-03-12", "gap": 0.15, "small": 9.5,
             "union_figs": {"primary": [4]}},
            {"file": f"BDMO_Regional_2021_All/BDMO Regional 2021 {c}.pdf", "layout": "table",
             "round": "regional", "set": "all", "set_name": "Regional", "gap": 0.15, "small": 9.5},
            {"file": f"BDMO_National_2021_All/BDMO National 2021 {c}.pdf", "layout": "table",
             "round": "national", "set": "national", "set_name": "National", "gap": 0.15, "small": 9.5})
    ],
    "2020": [
        {"file": "BdMO-2020-All-Problem-Set.pdf", "layout": "pairs", "gap": 0.15, "points": True,
         "move_figs": [("primary", "regional", 24, 20)],
         "rounds": {"selection": {"set": "preliminary", "set_name": "Preliminary"},
                    "regional": {"set": "all", "set_name": "Regional"},
                    "national": {"set": "national", "set_name": "National"}}},
    ],
    "2019": [
        *[{"file": S19 + f"BdMO 2019 - {f}.pdf", "layout": "table", "round": "selection", "set": slug(n),
           "set_name": n, "gap": 0.15}
          for f, n in [("Dhaka question", "Dhaka"), ("Dinajpur question", "Dinajpur"),
                       ("Panchagar  question", "Panchagarh"), ("Thakurgaon question", "Thakurgaon")]
          + [(f"Selection_sample{i}", f"Sample {i}") for i in range(1, 9)]],
        *[{"file": R19 + f"BdMO 2019 - {f}.pdf", "layout": "table", "round": "regional", "set": slug(n),
           "set_name": n, "date": d, "gap": 0.15}
          for f, n, d in [("Kustia_question", "Kushtia", "2019-02-01"), ("Bagerhat_ques", "Bagerhat", "2019-02-08"),
                          ("Bogra_ques", "Bogura", "2019-02-08"), ("Cumilla_ques", "Cumilla", "2019-02-08"),
                          ("Faridpur_ques", "Faridpur", "2019-02-08"), ("Mymemsing_ques", "Mymensingh", "2019-02-08"),
                          ("Sylhet_question", "Sylhet", "2019-02-08"), ("Chittagong_question", "Chattogram", "2019-02-15"),
                          ("Rajshahi_question", "Rajshahi", "2019-02-15"), ("Rangpur_ques", "Rangpur", "2019-02-15"),
                          ("Barisal_question", "Barishal", "2019-02-22"), ("Dhaka_question", "Dhaka", "2019-02-22")]],
        *[{"file": N19 + f"BdMO 2019 - {c}.pdf", "layout": "list", "round": "national", "set": "national",
           "set_name": "National", "date": "2019-03-01", "gap": 0.15, "small": 8.2, "header_y": 198, "footer": 92, "pad": 11,
           "start": r"^সমস্যা\s*([০-৯]{1,2})\s*[:ঃ]\s*(.*)$", "meta": {k: {"hours": h}}}
          for c, k, h in [("Primary", "primary", 2), ("Junior", "junior", 3)]],
    ],
}
