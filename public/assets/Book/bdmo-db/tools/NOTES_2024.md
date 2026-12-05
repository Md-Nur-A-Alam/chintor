> 2026-11-30: the steps below are done (see ../README.md). Kept as history.

# 2024 progress (stopped at usage limit)

Done
- `extract_bdmo_word.py` + `kalpurush_glyphs.py` -> `raw_2024.json`: 304 problems
  (18 regions x 2 categories x 8 = 288, national 8 + 8), 60 figure PNGs in `figures/2024/`.
- Text dump for reading: `raw_2024_view.txt`.

Left
1. Read through the text. `python -I -X utf8 tools/qa_checks.py tools/raw_2024.json` lists suspects
   (stacked fractions / scripts, digit mismatches between Bangla and English).
2. Check the 60 figures on a contact sheet (not yet looked at).
3. Check the region name of pages 27-28 (assumed Narayanganj) against the page image.
4. Write `overrides_2024.json` (hand fixes) and `topics_2024.txt`.
5. Add a "2024" entry to `YEAR_META` in `build_db.py` (regional dates not printed in the PDFs),
   then run `build_db.py 2024` and `build_review.py 2024`.
6. `bangla_fix.py` and `row_text()` changed for 2024: if 2026 is re-extracted, compare its text with
   the current `bdmo-questions.json`.
