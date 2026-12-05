# BdMO question database (Primary & Junior)

`bdmo-questions.json` holds Primary and Junior questions from the BdMO papers of 2019–2024 and 2026,
in Bangla and English, with figures cut out as PNGs. `review-<year>.html` shows one year on a single
page for checking (figures embedded; filter by category, round, set, flags and notes).

## What is in it

| year | selection | regional | divisional | national | total | how far checked |
|---|---|---|---|---|---|---|
| 2026 | – | 112 | – | 20 | 132 | read through |
| 2024 | – | 288 | – | 16 | 304 | partly compared with the pages; rest automated |
| 2023 | 28 | 304 | – | 18 | 350 | selection and problem spots checked; rest automated |
| 2022 | 20 | 16 | 24 | 16 | 76 | read through |
| 2021 | 20 | 16 | – | 24 | 60 | read through |
| 2020 | 20 | 59 | – | 22 | 101 | read through |
| 2019 | 170 | 240 | – | 18 | 428 | mostly automated checks |

1451 questions, 240 figures. Regional sets often share questions (`same_as` links them).

Limits to keep in mind:

- `review` on each question says how far it was checked. "auto-extracted, automated checks only" means
  nobody has compared that text with the page. `check_flags` lists what the automated checks doubt
  (often a real difference between the Bangla and English lines).
- `concepts` (and from them `topics`) were assigned by reading each question once; they are one reader's judgement.
  Figure-only details were not studied when tagging. 2026 keeps its earlier hand-made `topics`.
- `answer` is always `null`: the papers print no answers.
- Spelling and mistakes printed in the papers are kept. Where the Bangla and English disagree and this was
  noticed, `note` says so; there may be more.
- 2020 prints no question numbers or dates (numbered here in printed order; repeated rows are kept).
- The 2021 regional and national papers and the 2019 selection papers print no date.
- 2004–2018 are not done.

## Question analysis page

`../bdmo-questions.html` (linked from `../bdmo-topic-map.html`) filters all questions by year, category,
round, region, topic, figures and text, and shows topic counts and a year × topic table. Rebuild it after
changing the database:

```
python -I -X utf8 tools/build_analysis.py
```

New questions need tags in `tools/concept_tags.json` first; the builder stops if one is missing.
It reads figures from `bdmo-db/figures/`, so keep the page next to the `bdmo-db` folder.

## Structure (schema 1.1)

```
years → <year>
          edition, source, rounds_included, rounds_missing, notes
          primary | junior
            selection | regional | divisional → <set> → name_en, name_bn, regions[], date, questions[]
            national → date, time_minutes, total_marks, questions[]
```

Each question:

| field | meaning |
|---|---|
| `id` | `2023-primary-regional-khulna-q01`, `2022-junior-national-q07` |
| `no`, `marks` | problem number; marks where the paper prints them |
| `text_bn`, `text_en` | Bangla and English, plain Unicode maths: a/b, n², a^b, a_i, √b, ∠ABC, △ABC |
| `figures` | paths like `figures/2023/2023_regional_dhaka_primary_q06_fig1.png` |
| `answer` | `null` |
| `concepts` | question-analysis tags, main idea first (`tools/concepts.py` has the 65 names) |
| `topics`, `topics_source` | ids from the Chintor topic map (p01–p58 Primary, j01–j64 Junior); `hand` or `analysed` |
| `same_as` | ids of other problems of the same year with (nearly) the same text |
| `source_file`, `source_page` | paper and page, relative to this folder |
| `review`, `check_flags`, `note` | see "Limits" |

Figure names: `<year>_<round>[_<set>]_<category>_qNN_figK.png`.

## Tools (`tools/`)

Copy a year's papers into `sources/<year>/`, then:

| years | extract |
|---|---|
| 2019–2023 | `python -I -X utf8 tools/extract_bdmo.py <year>` (papers listed in `jobs.py`) |
| 2024 | `python -I -X utf8 tools/extract_bdmo_word.py sources/2024 2024 tools/raw_2024.json figures/2024` |
| 2026 | `python -I -X utf8 tools/extract_bdmo_latex.py sources/2026/<booklet>.pdf 2026 tools/raw_2026.json figures/2026` |

`extract_bdmo.py` empties `figures/<year>/` before writing it again. Then:

```
python -I -X utf8 tools/show_suspects.py tools/raw_<year>.json    # questions the checks doubt
#   hand fixes go in tools/overrides_<year>.json, year facts in tools/years.py
python -I -X utf8 tools/build_db.py <year>
python -I -X utf8 tools/check_db.py
python -I -X utf8 tools/build_review.py <year>
```

Bangla in these PDFs cannot be copied as text. It is rebuilt from font glyph ids
(`kalpurush_glyphs.py`, `glyph_uni.json`) and reordered by `bangla_fix.py`; Cambria Math letters
come from `cambria_math.json`. A new font or font version needs its glyphs labelled first
(`glyph_table.py` draws sheets of the unknown ones). Scanned papers would need OCR.

## Statistics, report and topic map

Run these in order after any change to the questions or tags:

    python -I -X utf8 tools/build_db.py 2019 2020 2021 2022 2023 2024 2026
    python -I -X utf8 tools/build_analysis.py       # ../bdmo-questions.html
    python -I -X utf8 tools/topic_stats.py          # topic-stats.json (shares, ranges, coverage, repeats)
    python -I -X utf8 tools/build_report.py         # ../bdmo-analysis.md
    python -I -X utf8 tools/update_topic_map.py     # statistics inside ../bdmo-topic-map.html

- `topic_stats.py` explains its definitions at the top: the 2019 sample sets are left out, each year is worked out
  separately and then averaged, and intervals come from resampling distinct questions.
- `../bdmo-topic-map.html` is now the source of the page itself: edit it directly. Only the parts between the
  `STATS` markers are overwritten, from `tools/page/` and the statistics. The page as it was before the statistics
  were added is `tools/bdmo-topic-map.v1.html`.
- Topic tiers are set by hand in the page. One was changed because of the counts (p23, Best to Should; see
  `MOVED` in `update_topic_map.py`). The report's wording about that change is also written by hand.
- Study advice per topic is in `tools/tips.py` and `tools/tips_en.py`.
- The question page accepts links such as `bdmo-questions.html#cat=1&t=parity,prime&year=2026`.

## Six-month courses (Primary and Junior)

    python -I -X utf8 tools/build_course.py     # ../bdmo-course.html and ../bdmo-course/*.md

- Sources are in `tools/course/`: `primary.py` and `junior.py` (52 sessions each, in teaching order), `graph.py`
  (which topic needs which), `guide.md` (rules, teaching method, assessment) and `page.html`.
- The build stops if a worked answer does not pass its check, a topic is taught before what it needs, a topic is
  missing, a clinic or mock class does not add to 50 minutes, or a mock-paper question reaches the homework.
- Homework is picked from the question bank so that its topics have been taught by then. The bank has no answers:
  an answer key still has to be written.

## Topic blueprint page

`python -I -X utf8 tools/build_blueprint.py` writes `../bdmo-blueprint.html`: every topic-map topic in learning
order (no time limits) with subtopics, three guiding questions, activity, common mistake, worked examples from the
course, a ladder of past questions and mastery ticks.

- Order, prerequisites and the hand-written text: `tools/blueprint/data.py`.  Look and behaviour: `tools/blueprint/page.html`.
- Topic names and subtopics are read from `../bdmo-topic-map.html`; rebuild after editing them there.
- The course's mock and reserve papers are left out of the question ladder.

