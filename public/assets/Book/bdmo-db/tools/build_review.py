"""Write review-<year>.html next to bdmo-questions.json: every question with its Bangla, English
and figures, filterable, so a person can check the extraction. Works from the file system
(the data is embedded; figures are relative paths).

usage: python -I -X utf8 build_review.py <year> [<year> ...]
"""
import base64
import html
import json
import os
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def main(year):
    db = json.load(open(os.path.join(ROOT, "bdmo-questions.json"), encoding="utf-8"))
    y = db["years"][year]
    rows = []
    for cat in ("primary", "junior"):
        for rnd, v in y.get(cat, {}).items():
            if rnd == "national":
                for q in v["questions"]:
                    rows.append(dict(q, cat=cat, round=rnd, set="national", set_bn="জাতীয়", set_en="National", date=v["date"]))
            else:
                for slug, st in v.items():
                    for q in st["questions"]:
                        rows.append(dict(q, cat=cat, round=rnd, set=f"{rnd}/{slug}", set_bn=st["name_bn"],
                                         set_en=st["name_en"], date=st["date"]))
    # embed the figures so the page works as a single file (opened anywhere, or shared)
    for r in rows:
        r["figure_src"] = []
        for f in r["figures"]:
            b = open(os.path.join(ROOT, f), "rb").read()
            r["figure_src"].append("data:image/png;base64," + base64.b64encode(b).decode())
    data = json.dumps(rows, ensure_ascii=False).replace("</", "<\\/")
    notes = "".join(f"<li>{html.escape(n)}</li>" for n in
                    y.get("notes", []) + list(y.get("rounds_missing", {}).values()))
    page = (TEMPLATE.replace("__YEAR__", html.escape(year)).replace("__NOTES__", f"<ul>{notes}</ul>" if notes else "")
            .replace("__DATA__", data))
    out = os.path.join(ROOT, f"review-{year}.html")
    open(out, "w", encoding="utf-8").write(page)
    print("wrote", out, len(rows), "questions")


TEMPLATE = r"""<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>BdMO __YEAR__ প্রশ্ন যাচাই</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800&family=Hind+Siliguri:wght@400;500;600&display=swap">
<style>
:root{--brand:#044647;--accent:#FE704D;--accent-ink:#B93F17;--bg:#FFFAF5;--paper:#fff;--ink:#0E2726;--mut:#4F6866;--faint:#7C9491;--line:#E7E8E2;--soft:#E2F0EE;--gold:#FBF0D6;--gold-ink:#875800}
@media (prefers-color-scheme:dark){:root{--brand:#06302F;--accent:#FF8460;--accent-ink:#FF9677;--bg:#071919;--paper:#0C2322;--ink:#E6F2F0;--mut:#A0B8B5;--faint:#6F8B88;--line:#173533;--soft:#10312F;--gold:#33280F;--gold-ink:#F3C371;color-scheme:dark}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.7 "Hind Siliguri",system-ui,sans-serif}
header{background:var(--brand);color:#fff;padding:28px max(16px,5vw) 22px}
header ul{margin:10px 0 0;padding-left:20px;color:#A8CBC7;font-size:.85rem}header h1{font:800 1.8rem/1.2 "Anek Bangla",sans-serif;margin:0 0 6px}header p{margin:0;color:#A8CBC7}
.bar{position:sticky;top:0;z-index:5;background:var(--bg);border-bottom:1px solid var(--line);padding:12px max(16px,5vw);display:flex;flex-wrap:wrap;gap:10px;align-items:center}
select,input{font:inherit;font-size:.95rem;padding:7px 10px;border:1px solid var(--line);border-radius:10px;background:var(--paper);color:var(--ink)}
input{flex:1 1 200px;min-width:0}.count{color:var(--mut);font-size:.9rem}
main{padding:20px max(16px,5vw) 60px;display:grid;gap:14px;max-width:1100px;margin:0 auto}
.q{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:16px 18px;display:grid;gap:10px}
.top{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.no{font:800 1.1rem "Anek Bangla",sans-serif;background:var(--brand);color:#fff;border-radius:9px;padding:2px 10px}
.chip{font-size:.78rem;font-weight:600;padding:2px 9px;border-radius:999px;background:var(--soft);color:var(--ink)}
.chip.ed{background:var(--gold);color:var(--gold-ink)}.chip.warn{background:var(--accent);color:#1B0A04}
.note{margin:0;font-size:.88rem;background:var(--gold);color:var(--gold-ink);border-radius:10px;padding:6px 10px}.id{margin-left:auto;font:12px ui-monospace,Consolas,monospace;color:var(--faint)}
.txt{display:grid;grid-template-columns:1fr 1fr;gap:16px}.txt p{margin:0}.txt .en{color:var(--mut)}
.lbl{display:block;font:700 .7rem "Anek Bangla",sans-serif;letter-spacing:.06em;color:var(--faint);margin-bottom:2px}
.figs{display:flex;flex-wrap:wrap;gap:10px}.figs figure{margin:0;border:1px solid var(--line);border-radius:10px;padding:8px;background:#fff}
.figs img{display:block;max-width:min(420px,100%);height:auto}.figs figcaption{font:11px ui-monospace,Consolas,monospace;color:#555;margin-top:4px;word-break:break-all}
.meta{font-size:.82rem;color:var(--faint)}
@media (max-width:760px){.txt{grid-template-columns:1fr}}
</style>
</head>
<body>
<header><h1>BdMO __YEAR__ · প্রশ্ন যাচাই</h1><p>প্রাইমারি ও জুনিয়র · bdmo-questions.json থেকে তৈরি</p>__NOTES__</header>
<div class="bar">
  <select id="cat" aria-label="Category"><option value="">সব ক্যাটাগরি</option><option value="primary">প্রাইমারি</option><option value="junior">জুনিয়র</option></select>
  <select id="round" aria-label="Round"><option value="">সব পর্ব</option></select>
  <select id="set" aria-label="Set"><option value="">সব সেট</option></select>
  <select id="rev" aria-label="Review"><option value="">সব প্রশ্ন</option><option value="edited">হাতে সংশোধিত</option><option value="flag">যন্ত্রের সন্দেহ আছে</option><option value="note">নোটসহ</option><option value="fig">ছবিসহ</option><option value="dup">একই প্রশ্ন অন্য সেটেও</option></select>
  <input id="q" type="search" placeholder="খোঁজো (বাংলা/English/id/টপিক)">
  <span class="count" id="count"></span>
</div>
<main id="list"></main>
<script>
const DATA=__DATA__;
const $=id=>document.getElementById(id);
const esc=s=>String(s).replace(/[&<>"]/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[c]));
const ROUND={selection:"বাছাই",regional:"আঞ্চলিক",divisional:"বিভাগীয়",national:"জাতীয়"};
$("round").insertAdjacentHTML("beforeend",[...new Set(DATA.map(d=>d.round))].sort((a,b)=>Object.keys(ROUND).indexOf(a)-Object.keys(ROUND).indexOf(b)).map(k=>`<option value="${k}">${ROUND[k]}</option>`).join(""));
const sets=[...new Map(DATA.map(d=>[d.set,ROUND[d.round]+": "+d.set_bn+" · "+d.set_en])).entries()];
$("set").insertAdjacentHTML("beforeend",sets.map(([k,v])=>`<option value="${k}">${esc(v)}</option>`).join(""));
function render(){
  const c=$("cat").value,o=$("round").value,s=$("set").value,r=$("rev").value,q=$("q").value.trim().toLowerCase();
  const rows=DATA.filter(d=>(!c||d.cat===c)&&(!o||d.round===o)&&(!s||d.set===s)&&
    (!r||(r==="edited"&&d.review.startsWith("hand"))||(r==="flag"&&d.check_flags.length)||(r==="note"&&d.note)||(r==="fig"&&d.figures.length)||(r==="dup"&&d.same_as.length))&&
    (!q||[d.id,d.text_bn,d.text_en,d.topics.join(" ")].join(" ").toLowerCase().includes(q)));
  $("count").textContent=rows.length+"টি প্রশ্ন";
  $("list").innerHTML=rows.map(d=>`<article class="q">
    <div class="top"><span class="no">${d.no}</span>
      <span class="chip">${d.cat==="primary"?"প্রাইমারি":"জুনিয়র"}</span>
      <span class="chip">${ROUND[d.round]}</span>${d.round==="national"?"":`<span class="chip">${esc(d.set_bn)}</span>`}${d.date?`<span class="chip">${esc(d.date)}</span>`:""}
      ${d.marks?`<span class="chip">${d.marks} নম্বর</span>`:""}
      ${d.review.startsWith("hand")?`<span class="chip ed">হাতে সংশোধিত</span>`:""}
      ${d.check_flags.length?`<span class="chip warn" title="${esc(d.check_flags.join(", "))}">যন্ত্রের সন্দেহ</span>`:""}
      <span class="id">${esc(d.id)}</span></div>
    <div class="txt"><p><span class="lbl">বাংলা</span>${esc(d.text_bn)}</p><p class="en"><span class="lbl">ENGLISH</span>${esc(d.text_en)}</p></div>
    ${d.figures.length?`<div class="figs">${d.figures.map((f,i)=>`<figure><img src="${d.figure_src[i]}" alt="figure for ${esc(d.id)}" loading="lazy"><figcaption>${esc(f.split("/").pop())}</figcaption></figure>`).join("")}</div>`:""}
    ${d.note?`<p class="note">${esc(d.note)}</p>`:""}
    <div class="meta">টপিক: ${d.topics.join(", ")} · পৃষ্ঠা ${d.source_page}${d.same_as.length?" · একই প্রশ্ন: "+d.same_as.map(esc).join(", "):""}</div>
  </article>`).join("");
}
["cat","round","set","rev"].forEach(id=>$(id).addEventListener("change",render));$("q").addEventListener("input",render);render();
</script>
</body>
</html>
"""

if __name__ == "__main__":
    for year_ in sys.argv[1:]:
        main(year_)
