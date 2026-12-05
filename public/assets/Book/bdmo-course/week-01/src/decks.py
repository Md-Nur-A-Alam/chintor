"""The four week-1 class decks (content only).  make.py writes them out and builds the HTML.
Slide order follows the 50-minute class protocol of the course guide; "মিনিট" in a label is the plan time."""
from data import bn


def B(s):
    return f'<span class="bn">{s}</span>'


FOOT = ""


def slide(tip, body, bg="white", sid="", top=False):
    i = f' id="{sid}"' if sid else ""
    t = ' style="justify-content:flex-start;gap:16px"' if top else ""
    return (f'<section class="slide {bg}"{i} data-t="{tip}">\n  <div class="inner"{t}>\n{body}\n  </div>\n'
            f'  <div class="sf"><span>{{{{BRAND}}}} · {FOOT}</span><span class="sn"></span></div>\n</section>')


def head(label, title="", sub=""):
    h = f'<span class="label rv"><i></i><span class="inl">{B(label)}</span></span>'
    if title:
        h += f'<h2 class="rv d1">{B(title)}</h2>'
    if sub:
        h += f'<p class="lead rv d2">{B(sub)}</p>'
    return h


def cover(chip, line1, line2, lead):
    return f'''<section class="slide dark" data-t="শুরু">
  <span class="blob" style="width:420px;height:420px;background:var(--accent);top:-140px;right:-90px;opacity:.35"></span>
  <span class="blob" style="width:360px;height:360px;background:var(--hot);bottom:-170px;left:-110px;opacity:.22"></span>
  <div class="inner"><div class="hero"><div>
    <span class="chip rv"><i></i>{B(chip)}</span>
    <h1 style="margin-top:22px"><span class="bn words">{line1}<br><em>{line2}</em></span></h1>
    <p class="lead rv d4" style="margin-top:18px">{B(lead)}</p>
    <div class="row rv d5" style="margin-top:22px"><button class="btn b-sun" data-go="1">{B("ক্লাস শুরু করি")}</button></div>
  </div>
  <div class="orbitwrap rv-s d3" aria-hidden="true"><div class="ring"><b style="left:50%;top:0">?</b><b style="left:100%;top:50%">✓</b><b style="left:50%;top:100%">✗</b><b style="left:0;top:50%">=</b></div><div class="core"><img data-icon alt=""></div></div>
  </div></div>
  <div class="sf"><span>{{{{BRAND}}}} · {FOOT}</span><span class="sn"></span></div>
</section>'''


def agenda(items):
    fills = ["bg-primary", "bg-hot", "bg-deep", "bg-accent"]
    out = [head("আজকের ক্লাস · ৫০ মিনিট", "আজ যা করব"), '<div class="agenda">']
    for k, (name, sub, go) in enumerate(items):
        out.append(f'<button class="ag rv d{k + 1} {fills[k]}" data-go="{go}"><span class="n">{bn(k + 1)}</span>'
                   f'<span><b>{B(name)}</b><br><small>{B(sub)}</small></span></button>')
    out.append("</div>")
    return slide("আজকের ক্লাস", "\n".join(out), "warm")


def qlist(label, title, qs, start, timer=0):
    rows = "".join(f'<li><i>{bn(start + k)}</i><span>{B(q)}</span></li>' for k, q in enumerate(qs))
    tm = f'<div data-timer="{timer}"></div>' if timer else ""
    return (f'<div class="row" style="justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap">'
            f'<div>{head(label, title)}</div>{tm}</div><ol class="qlist rv d2">{rows}</ol>')


def steps(lines, cls="note"):
    return "".join(f'<div class="{cls} step">{B(x)}</div>' for x in lines)


def problem(tip, label, question, answer_lines, bg="white", extra="", hint=""):
    """A group problem: space to work, answer revealed step by step with the clicker."""
    h = f'<p class="mut rv d2">{B("ইঙ্গিত: " + hint)}</p>' if hint else ""
    body = (head(label) + f'<p class="bigq rv d1" style="max-width:52ch;font-size:clamp(1.3rem,2.3vw,1.9rem)">{B(question)}</p>{extra}{h}'
            + f'<div class="workspace grid-bg rv d3" style="min-height:150px"></div>' + steps(answer_lines, "note mint"))
    return slide(tip, body, bg, top=True)


def closing(next_line):
    return f'''<section class="slide dark" data-t="শেষ">
  <span class="blob" style="width:480px;height:480px;background:var(--accent);top:-170px;left:30%;opacity:.25"></span>
  <div class="inner" style="align-items:center;text-align:center">
    <div class="close-logo rv-s"><img data-logo alt=""></div>
    <h2 style="margin-top:24px"><span class="bn words">দেখা হবে পরের ক্লাসে!</span></h2>
    <p class="lead rv d4" style="margin:0 auto">{B(next_line)}</p>
  </div>
  <div class="sf"><span>{{{{BRAND}}}}</span><span class="sn"></span></div>
</section>'''


def mission(text, proof):
    body = (head("মিশন", "বাড়ির মিশন") + f'<p class="bigq rv d2" style="max-width:36ch">{B(text)}</p>'
            + f'<div class="grid g3 rv d3" style="margin-top:14px">'
            + "".join(f'<div class="card"><h3>{B(a)}</h3><p>{B(b)}</p></div>' for a, b in proof) + "</div>")
    return slide("মিশন", body, "lilac")


MISSION_PROOF = [("প্রমাণ", "একটি ছবি আর তিন লাইনের লেখা। ছবিতে মুখ বা ঠিকানা লাগবে না।"),
                 ("দৈনিক ৫", "প্রতিদিন ১০ মিনিট, বইয়ের পাতায়, খাতা-বই বন্ধ রেখে।"),
                 ("পয়েন্ট", "মিশন জমা দিলে ১৫ XP, ভুল বিশ্লেষণে ১০ XP।")]


def teams_slide():
    xp = [("লাইভ ক্লাসে অংশ", 10), ("বের হওয়ার টিকিট (চেষ্টা করলেই)", 5), ("দৈনিক ৫", 5),
          ("বাস্তব মিশন জমা", 15), ("সতীর্থকে ইঙ্গিত দিয়ে সাহায্য", 10), ("কঠিন (🌳) সমস্যায় গোছানো চেষ্টা", 20)]
    rows = "".join(f'<tr class="y"><td>{B(a)}</td><td>{B(bn(b) + " XP")}</td></tr>' for a, b in xp)
    body = (head("দল গঠন", "চিন্তর অভিযান শুরু")
            + '<div class="split" style="align-items:start"><div>'
            + f'<div class="note sun rv d2">{B("<b>৪–৫ জনের দল।</b> দলের একটি নাম আর একটি চিহ্ন ঠিক করো।")}</div>'
            + f'<p class="rv d3" style="margin-top:14px">{B("স্তর: বীজ → অঙ্কুর → চারা → গাছ → বটগাছ")}</p>'
            + f'<p class="rv d3 mut">{B("দলের স্কোর হলো সবার গড় অগ্রগতি। ভুলের জন্য কোনো পয়েন্ট কাটা যায় না।")}</p></div>'
            + f'<table class="ttab rv d3">{rows}</table></div>')
    return slide("দল ও পয়েন্ট", body, "warm", "team")


def mistake_slide(example):
    cols = ["প্রশ্ন", "আমার ভুল", "কেন হলো", "ঠিক পথ"]
    ths = "".join(f'<div class="card"><h3>{B(c)}</h3><p>{B(x)}</p></div>' for c, x in zip(cols, example))
    body = (head("ভুলের খাতা", "ভুল আমাদের মানচিত্র", "প্রতিটি ভুল চার ঘরে লেখো।") + f'<div class="grid g4 rv d3">{ths}</div>'
            + f'<div class="note mint rv d4">{B("একই প্রশ্ন আবার করো <b>১, ৩, ৭ আর ২১ দিন</b> পরে। পরপর দুবার ঠিক হলে প্রশ্নটি বন্ধ।")}</div>')
    return slide("ভুলের খাতা", body, "white")


def diag_rules(minutes):
    cards = [("নম্বরের পরীক্ষা নয়", "কোথা থেকে শুরু করব, শুধু সেটা জানার জন্য।"),
             ("নিজে করো", "অন্যেরটা দেখলে তোমার মানচিত্র ভুল হবে।"),
             ("আটকে গেলে", "পরেরটায় যাও। পরে ফিরে এসো। ফাঁকা থাকলেও ক্ষতি নেই।"),
             ("খাতায় লেখো", "প্রশ্নের নম্বর, উত্তর, আর অল্প একটু হিসাব।")]
    body = (head(f"ডায়াগনস্টিক · {bn(minutes)} মিনিট", "শুরুর আগে চারটি কথা")
            + '<div class="grid g2 rv d2">' + "".join(f'<div class="card"><h3>{B(a)}</h3><p>{B(b)}</p></div>' for a, b in cards) + "</div>")
    return slide("ডায়াগনস্টিক", body, "lilac", "diag")


def four_steps():
    st = [("বুঝি", "কী দেওয়া আছে? কী চাওয়া হয়েছে? নিজের ভাষায় বলো।"),
          ("পরিকল্পনা করি", "ছবি, সারণি, ছোট সংখ্যা: কোনটা কাজে লাগবে?"),
          ("করি", "এক ধাপ এক লাইন। হিসাব দেখা যাক।"),
          ("ফিরে দেখি", "উত্তরটা কি মানায়? অন্য পথে মেলে?")]
    return ('<div class="steps4 rv d2">' + "".join(f'<div class="st"><b>{B(a)}</b><p>{B(b)}</p></div>' for a, b in st) + "</div>")


# --------------------------------------------------------------------------- primary, class 1
def p1():
    s = [cover("প্রাইমারি · সপ্তাহ ১ · ক্লাস ১", "অভিযান শুরু", "আমি এখন কোথায়?", "আজ পরিচয়, একটা মজার মানচিত্র-পরীক্ষা, আর চিন্তার চার ধাপ।"),
         agenda([("পরিচয় খেলা", "১০ মিনিট", "intro"), ("ডায়াগনস্টিক", "২৫ মিনিট", "diag"),
                 ("চিন্তার চার ধাপ", "১০ মিনিট", "steps"), ("দল ও ভুলের খাতা", "৫ মিনিট", "team")]),
         slide("পরিচয় খেলা", head("পরিচয় খেলা · ১০ মিনিট", "তোমার প্রিয় সংখ্যা কোনটি, কেন?", "নাম বলো, সংখ্যা বলো, একটা কারণ বলো।")
               + '<div class="grid g3 rv d3">'
               + f'<div class="card"><h3>{B("৬")}</h3><p>{B("১ + ২ + ৩ = ৬। যেগুলো দিয়ে ভাগ যায়, সেগুলোর যোগফলই ৬!")}</p></div>'
               + f'<div class="card"><h3>{B("৭")}</h3><p>{B("এক সপ্তাহে সাত দিন।")}</p></div>'
               + f'<div class="card"><h3>{B("০")}</h3><p>{B("কিছুই না, তবু ১-এর পরে বসলে ১০!")}</p></div></div>', "warm", "intro"),
         diag_rules(25),
         slide("প্রশ্ন ১–৫", qlist("ডায়াগনস্টিক · ১", "প্রশ্ন ১ থেকে ৫", [
             "25 + 26 + 27 + 28 + 29 = ?", "2, 6, 12, 20, 30, এরপর কত?",
             "একটি আয়তক্ষেত্রের দৈর্ঘ্য 9, প্রস্থ 4। পরিসীমা কত?",
             "এমন সবচেয়ে ছোট সংখ্যা কত, যা 4 ও 6 দুটি দিয়েই ভাগ যায়?",
             "3টি টুপি আর 5টি জামা থেকে একটি টুপি ও একটি জামা কত রকমে বাছা যায়?"], 1, 25), top=True),
         slide("প্রশ্ন ৬–১০", qlist("ডায়াগনস্টিক · ২", "প্রশ্ন ৬ থেকে ১০", [
             "একটি সংখ্যার দ্বিগুণের সাথে 7 যোগ করলে 31 হয়। সংখ্যাটি কত?",
             "ত্রিভুজের দুটি কোণ 90° ও 35°। তৃতীয় কোণ কত?",
             "1 থেকে 50 পর্যন্ত সংখ্যা লিখতে 4 অঙ্কটি কতবার লাগে?", "আজ শুক্রবার হলে 30 দিন পরে কী বার?",
             "লাল ও নীল বল একই থলেতে। না দেখে কমপক্ষে কয়টি তুললে একই রঙের দুটি পাবেই?"], 6), top=True),
         slide("চার ধাপ", head("চিন্তার অভ্যাস · ১০ মিনিট", "চিন্তার চার ধাপ", "অঙ্ক দেখলেই কষা শুরু নয়।") + four_steps(), "lilac", "steps"),
         slide("উদাহরণ", head("চার ধাপে একটি উদাহরণ")
               + f'<p class="bigq rv d1" style="max-width:40ch">{B("10 মিটার লম্বা একটি দড়ি 2 মিটার করে টুকরো করবে। কয়বার কাটতে হবে?")}</p>'
               + '<svg class="rv d2" viewBox="0 0 800 90" role="img" aria-label="10 মিটার দড়ি" style="width:100%;max-width:900px">'
               + '<path d="M20 45H780" stroke="var(--primary)" stroke-width="10" stroke-linecap="round"/>'
               + "".join(f'<g class="step" data-step="cut"><path d="M{20 + 152 * k} 18V72" stroke="var(--hot)" stroke-width="5" stroke-dasharray="7 5"/></g>' for k in range(1, 5))
               + "</svg>"
               + steps(["<b>বুঝি:</b> দড়ি 10 মি., টুকরো 2 মি.। চাই কাটার সংখ্যা, টুকরোর সংখ্যা নয়।",
                        "<b>পরিকল্পনা ও কাজ:</b> টুকরো 10 ÷ 2 = 5টি। ছবি আঁকলে দেখা যায় কাটা 4টি।",
                        "<b>ফিরে দেখি:</b> 1 বার কাটলে 2 টুকরো, 4 বার কাটলে 5 টুকরো। মিলেছে।"]), "white", top=True),
         slide("তুমি করো", head("তোমার পালা", "চার ধাপে নিজে করো")
               + '<div class="grid g2" style="align-items:start"><div class="qa rv d2" data-q="poles" data-n="১"></div>'
               + '<div class="qa rv d3" data-q="singara" data-n="২"></div></div>'),
         teams_slide(),
         mistake_slide(["টুকরো 5টি, কাটা কয়টি?", "লিখেছিলাম 5", "ছবি আঁকিনি", "কাটা = টুকরো − 1 = 4"]),
         mission("বাড়ির একজনকে চিন্তার চার ধাপ বুঝিয়ে বলো।", MISSION_PROOF),
         closing("পরের ক্লাস: গোয়েন্দা স্কুল। বিস্কুট কে খেল?")]
    data = '''window.Q = {
  poles: { src: T('অনুশীলন','Practice'), a: 12, q: T('এক সারিতে 5টি খুঁটি। পাশাপাশি দুটি খুঁটির দূরত্ব 3 মিটার। প্রথম থেকে শেষ খুঁটি কত মিটার?','5 poles'), h: T('খুঁটি নয়, ফাঁক গোনো।','count gaps'), s: T('ফাঁক 4টি, তাই 4 × 3 = <b>12</b> মিটার','12') },
  singara: { src: T('অনুশীলন','Practice'), a: 11, q: T('থালায় 12টি সিঙ্গারা ছিল। 5টি খাওয়া হলো, তারপর আরও 4টি আনা হলো। এখন কয়টি?','singara'), h: T('ঘটনাগুলো পরপর লেখো।','in order'), s: T('12 − 5 + 4 = <b>11</b>','11') }
};'''
    return "প্রাইমারি · ক্লাস ১", s, data


# --------------------------------------------------------------------------- primary, class 2
def p2():
    s = [cover("প্রাইমারি · সপ্তাহ ১ · ক্লাস ২", "গোয়েন্দা স্কুল", "সূত্র থেকে সিদ্ধান্ত", "আন্দাজ নয়। সূত্র ধরে, সারণি এঁকে, নিশ্চিত হয়ে বলব।"),
         slide("মনে করো", head("মনে করো · ৫ মিনিট", "খাতা বন্ধ রেখে উত্তর দাও")
               + '<div class="grid g3" style="align-items:start"><div class="qa rv d2" data-q="r1" data-n="১"></div>'
               + '<div class="qa rv d3" data-q="r2" data-n="২"></div><div class="qa rv d4" data-q="r3" data-n="৩"></div></div>'),
         slide("বিস্কুট রহস্য", head("কৌতূহল · ৩ মিনিট", "বয়ামের বিস্কুট কে খেল?")
               + '<div class="split" style="align-items:start">'
               + f'<div class="card rv d2"><h3>{B("সন্দেহভাজন")}</h3><p class="bigq" style="font-size:1.6rem">{B("তুতুল · গোল্লা · পিকু · কাক ভাই")}</p><p class="mut">{B("এই চারজনের ঠিক একজন খেয়েছে।")}</p></div>'
               + '<ol class="clues">' + "".join(f'<li class="step">{B(c)}</li>' for c in [
                   "তুতুল তখন ঘুমিয়ে ছিল।", "পিকু উঁচু তাকে হাত পায় না।", "গোল্লা তখন নানাবাড়িতে ছিল।"]) + "</ol></div>"
               + f'<p class="bigq rv d3">{B("চ্যাটে লেখো: কে? কোন সূত্রে নিশ্চিত হলে?")}</p>', "warm", top=True),
         slide("কাজের নিয়ম", head("হাতে-কলমে · ব্রেকআউট রুম", "রহস্য খাম")
               + '<div class="steps4 rv d2">' + "".join(f'<div class="st"><b>{B(a)}</b><p>{B(b)}</p></div>' for a, b in [
                   ("পড়ো", "দলের একজন সূত্র তিনটি জোরে পড়বে।"), ("সারণি আঁকো", "পাশে নাম, ওপরে জিনিস।"),
                   ("চিহ্ন দাও", "অসম্ভব হলে ✗। নিশ্চিত হলে ✓।"), ("বুঝিয়ে বলো", "প্রতিটি ✓-এর পক্ষে কোন সূত্র?")]) + "</div>"
               + f'<div data-timer="7"></div>', "lilac"),
         slide("রহস্য খাম", head("অন্বেষণের বোর্ড · ১০ মিনিট", "কে কোন খাবার নিল?")
               + '<div class="split" style="align-items:start"><ol class="clues rv d2">'
               + "".join(f"<li>{B(c)}</li>" for c in ["ফাহিম ঠান্ডা কিছু খায় না।", "নিতু পিঠা নেয়নি।", "জয় চটপটি নেয়নি, পিঠাও নেয়নি।"])
               + f'<li class="mut" style="list-style:none">{B("তিনজন তিনটি আলাদা খাবার নিয়েছে।")}</li></ol><div class="rv d3" data-grid="food"></div></div>', top=True),
         slide("ধারণা", head("ধারণা", "সারণির তিন নিয়ম", "যে যুক্তি মিলিয়ে নিশ্চিত হওয়া যায়, তাকে বলে <b>অনুমান-সিদ্ধান্ত</b>।")
               + '<div class="grid g3">'
               + f'<div class="card step"><h3>{B("✗ বসাও")}</h3><p>{B("সূত্র যা <b>না</b> করছে, সেই ঘর কেটে দাও।")}</p></div>'
               + f'<div class="card step"><h3>{B("✓ বসাও")}</h3><p>{B("এক সারিতে বা কলামে একটিই ঘর খালি? সেটাই ✓।")}</p></div>'
               + f'<div class="card step"><h3>{B("ছড়িয়ে দাও")}</h3><p>{B("✓ বসলে সেই সারি ও কলামের বাকি সব ✗।")}</p></div></div>'
               + f'<div class="note sun step">{B("<b>বিস্কুট রহস্য:</b> তুতুল ✗, পিকু ✗, গোল্লা ✗। বাকি থাকে <b>কাক ভাই</b>।")}</div>'),
         slide("উদাহরণ", head("সমাধান-করা উদাহরণ", "তিনটি ছাতা")
               + f'<p class="defn rv d2">{B("রিয়া, সামি ও তনুর তিনটি ছাতা: লাল, নীল, সবুজ। রিয়ার ছাতা লালও নয়, নীলও নয়। সামির ছাতা লাল নয়। <mark>তনুর ছাতার রং কী?</mark>")}</p>'
               + steps(["<b>১.</b> রিয়ার লাল ✗, নীল ✗। বাকি <b>সবুজ</b> ✓।",
                        "<b>২.</b> সামির লাল ✗, সবুজ আগেই গেছে। তাই সামি <b>নীল</b>।",
                        "<b>৩.</b> বাকি রইল লাল। <b>তনুর ছাতা লাল।</b>",
                        "<b>ফিরে দেখি:</b> তিনটি সূত্রই মিলল, তিনটি রং তিনজনের।"]), "white", top=True),
         slide("আধখানা উদাহরণ", head("আধখানা উদাহরণ · ৪ মিনিট", "শেষ দুই ধাপ তোমার")
               + f'<p class="defn rv d2">{B("মিতু, গোল্লা ও তুতুল আলাদা ফল পছন্দ করে: আম, কলা, লিচু। গোল্লা কলাও পছন্দ করে না, আমও না। মিতু আম পছন্দ করে না।")}</p>'
               + f'<div class="note rv d3">{B("<b>১.</b> গোল্লার কলা ✗, আম ✗। তাই গোল্লা ______।")}</div>'
               + f'<div class="note rv d3">{B("<b>২.</b> মিতুর আম ✗। তাই মিতু ______।")}</div>'
               + f'<div class="note rv d4">{B("<b>৩.</b> তাহলে তুতুল ______।")}</div>'
               + steps(["গোল্লা <b>লিচু</b> · মিতু <b>কলা</b> · তুতুল <b>আম</b>"], "note mint"), "warm", top=True),
         slide("সাধারণ ভুল", head("সাবধান", "যা বলা নেই, তা ধরে নিও না")
               + f'<p class="bigq rv d2">{B("সূত্র: “সামি লাল ছাতা নেয়নি।”")}</p>'
               + '<div class="vs rv d3"><div class="side school">' + f'<h3>{B("ভুল সিদ্ধান্ত ✗")}</h3><ul><li>{B("সামি লাল রং অপছন্দ করে।")}</li><li>{B("সামি তাহলে নীল নিয়েছে।")}</li></ul></div>'
               + f'<div class="mid">{B("বনাম")}</div><div class="side olymp"><h3>{B("ঠিক সিদ্ধান্ত ✓")}</h3><ul><li>{B("সামির লাল ঘরে ✗।")}</li><li>{B("নীল না সবুজ, এখনো জানি না।")}</li></ul></div></div>'),
         problem("খেলা ১", "দলগত সমস্যা · 🌱 ভিত", "রিমা, সুমন আর তানি দৌড়ে প্রথম, দ্বিতীয় ও তৃতীয় হলো। সুমন প্রথম হয়নি। রিমা এসেছে সুমনের পরে। কে কত নম্বর?",
                 ["সুমন প্রথম নয়, আর তার পরে রিমা আছে। তাই সুমন <b>দ্বিতীয়</b>, রিমা <b>তৃতীয়</b>, তানি <b>প্রথম</b>।"]),
         problem("খেলা ২", "দলগত সমস্যা · 🌿 বিস্তার", "তিনটি বাক্স ক, খ, গ। একটিতে চকলেট। ক-তে লেখা “চকলেট এখানে”। খ-তে লেখা “চকলেট এখানে নেই”। গ-তে লেখা “চকলেট ক-তে নেই”। ঠিক একটি লেখা সত্য হলে চকলেট কোথায়?",
                 ["চকলেট ক-তে ধরলে <b>দুটি</b> লেখা সত্য। গ-তে ধরলেও দুটি সত্য।", "খ-তে ধরলে শুধু “চকলেট ক-তে নেই” সত্য। উত্তর: <b>খ</b>।"], "lilac", hint="তিনটি বাক্সের প্রতিটিকে একবার করে ধরে নাও।"),
         problem("খেলা ৩", "দলগত সমস্যা · 🌳 শিখর", "আনা, বিনু, চয়ন, দিয়া পোষে বিড়াল, পাখি, মাছ, খরগোশ (প্রত্যেকে একটি)। আনা ও বিনুর প্রাণীর চার পা নেই। বিনুর প্রাণী পানিতে থাকে না। চয়নের প্রাণী ম্যাঁও ডাকে না। কে কী পোষে?",
                 ["আনা ও বিনু: পাখি বা মাছ। বিনু পানির প্রাণী নয়, তাই বিনু <b>পাখি</b>, আনা <b>মাছ</b>।", "বাকি বিড়াল ও খরগোশ। চয়ন বিড়াল নয়, তাই চয়ন <b>খরগোশ</b>, দিয়া <b>বিড়াল</b>।"], "white", hint="৪ × ৪ সারণি আঁকো।"),
         slide("বের হওয়ার টিকিট", head("বের হওয়ার টিকিট · ৪ মিনিট", "একা করো, উত্তর শিক্ষককে আলাদা পাঠাও")
               + f'<p class="bigq rv d2" style="max-width:44ch">{B("পাশাপাশি 1, 2, 3, 4 নম্বর ঘরে বিড়াল, কুকুর, খরগোশ, পাখি। বিড়াল 1 নম্বরে। কুকুর 2 বা 4 নম্বরে নয়। খরগোশ 4 নম্বরে নয়। পাখি কত নম্বরে?")}</p>'
               + '<div class="tiles rv d3">' + "".join(f'<span class="tile"><b>?</b><small>{bn(k)}</small></span>' for k in range(1, 5)) + "</div>"
               + '<div class="workspace grid-bg" style="min-height:140px"></div>', "warm", top=True),
         mission("বাড়ির তিনজনের পছন্দের খাবার নিয়ে একটি সূত্র-ধাঁধা বানাও। উত্তর যেন একটাই হয়।", MISSION_PROOF),
         closing("পরের সপ্তাহ: দ্রুত হিসাবের কৌশল আর অঙ্কের ঘর।")]
    data = '''window.Q = {
  r1: { src: T('মনে করো','Recall'), opts: [T('করি','do'), T('ফিরে দেখি','check'), T('বুঝি','read')], a: 1, q: T('চিন্তার চার ধাপের শেষ ধাপ কোনটি?','last step') },
  r2: { src: T('মনে করো','Recall'), a: 3, q: T('8 মিটার দড়ি থেকে 2 মিটার করে টুকরো করতে কয়বার কাটতে হবে?','rope'), s: T('টুকরো 4টি, কাটা <b>3</b>টি','3') },
  r3: { src: T('মনে করো','Recall'), a: 100, q: T('মনে মনে: 37 + 63 = ?','add'), s: T('<b>100</b>','100') }
};
window.GRIDS = { food: { rows: ['ফাহিম','নিতু','জয়'], cols: ['পিঠা','চটপটি','আইসক্রিম'], sol: [0,1,2] } };'''
    return "প্রাইমারি · ক্লাস ২", s, data


# --------------------------------------------------------------------------- junior, class 1
def j1():
    weapons = [("ছোট সংখ্যা", "100-এর বদলে আগে 1, 2, 3 দিয়ে দেখো।"), ("ছবি", "দূরত্ব, বয়স, আকৃতি: আঁকলে ফাঁদ ধরা পড়ে।"),
               ("তালিকা ও সারণি", "সব সম্ভাবনা গুছিয়ে লেখো, কিছু বাদ যাবে না।"), ("উল্টো দিক", "শেষ থেকে শুরুতে ফেরো।"),
               ("প্যাটার্ন", "কী বদলাচ্ছে, কী একই থাকছে?")]
    s = [cover("জুনিয়র · সপ্তাহ ১ · ক্লাস ১", "অভিযান শুরু", "চিন্তার অভ্যাস", "ডায়াগনস্টিক, পোলিয়ার চার ধাপ, আর আটকে গেলে পাঁচ অস্ত্র।"),
         agenda([("পরিচয় ও দল", "৫ মিনিট", "team"), ("ডায়াগনস্টিক", "৩০ মিনিট", "diag"),
                 ("চার ধাপ ও পাঁচ অস্ত্র", "১০ মিনিট", "steps"), ("ভুলের খাতা ও লক্ষ্য", "৫ মিনিট", "log")]),
         teams_slide(),
         diag_rules(30),
         slide("প্রশ্ন ১–৫", qlist("ডায়াগনস্টিক · ১", "প্রশ্ন ১ থেকে ৫", [
             "1 + 3 + 5 + … + 39 = ?", "360-এর ভাজক কয়টি?", "3x + 7 = 5x − 9 হলে x = ?",
             "একটি ত্রিভুজের ভূমি 14, উচ্চতা 9। ক্ষেত্রফল কত?", "7<sup>100</sup>-এর শেষ অঙ্ক কত?"], 1, 30), top=True),
         slide("প্রশ্ন ৬–১০", qlist("ডায়াগনস্টিক · ২", "প্রশ্ন ৬ থেকে ১০", [
             "5 জন থেকে 2 জনের দল কত রকমে বাছা যায়?", "সমকোণী ত্রিভুজের অতিভুজ 17, এক বাহু 8। অন্যটি?",
             "একটি দাম 20% বাড়িয়ে পরে 20% কমানো হলো। শেষে মোট কত শতাংশ বদল?", "2<sup>5</sup> × 4<sup>3</sup> = 2<sup>n</sup> হলে n = ?",
             "10 জনের মধ্যে কমপক্ষে কতজনের জন্মবার (সপ্তাহের দিন) একই হবেই?"], 6), top=True),
         slide("চার ধাপ", head("পোলিয়ার পদ্ধতি", "সমাধানের চার ধাপ", "গণিতবিদ জর্জ পোলিয়ার ‘How to Solve It’ বই থেকে।") + four_steps(), "lilac", "steps"),
         slide("পাঁচ অস্ত্র", head("আটকে গেলে", "পাঁচ অস্ত্র")
               + '<div class="grid g3">' + "".join(f'<div class="card step"><h3>{B(bn(k + 1) + ". " + a)}</h3><p>{B(b)}</p></div>' for k, (a, b) in enumerate(weapons)) + "</div>", "warm"),
         slide("উদাহরণ", head("অস্ত্র: ছবি")
               + f'<p class="bigq rv d1" style="max-width:44ch">{B("একটি ঘড়ি 6টা বাজাতে 5 সেকেন্ড নেয়। 12টা বাজাতে কত সেকেন্ড নেবে?")}</p>'
               + '<svg class="rv d2" viewBox="0 0 800 100" role="img" aria-label="ছয়টি ঘণ্টাধ্বনি ও পাঁচটি ফাঁক" style="width:100%;max-width:900px">'
               + '<path d="M60 40H740" stroke="var(--line-2)" stroke-width="4"/>'
               + "".join(f'<circle cx="{60 + 136 * k}" cy="40" r="14" fill="var(--primary)"/>' for k in range(6))
               + "".join(f'<text class="step" data-step="gap" x="{128 + 136 * k}" y="82" text-anchor="middle" font-size="22" font-weight="700" fill="var(--ink)">১ সে.</text>' for k in range(5))
               + "</svg>"
               + steps(["<b>বুঝি:</b> সময় লাগে ধ্বনির <b>মাঝের ফাঁকে</b>।",
                        "<b>করি:</b> 6 ধ্বনিতে 5 ফাঁক = 5 সেকেন্ড। 12 ধ্বনিতে 11 ফাঁক = <b>11 সেকেন্ড</b>।",
                        "<b>ফিরে দেখি:</b> 10 সেকেন্ড বললে ভুল কোথায় হতো?"]), top=True),
         slide("তুমি করো", head("তোমার পালা", "কোন অস্ত্র লাগল?")
               + '<div class="grid g2" style="align-items:start"><div class="qa rv d2" data-q="evens" data-n="১"></div>'
               + '<div class="qa rv d3" data-q="trees" data-n="২"></div></div>'),
         mistake_slide(["12টা বাজাতে কত সেকেন্ড?", "লিখেছিলাম 10", "ধ্বনি গুনেছি, ফাঁক নয়", "11 ফাঁক = 11 সেকেন্ড"]),
         slide("লক্ষ্য", head("লক্ষ্য লেখো", "ছয় মাস পরে আমি…")
               + '<div class="grid g3 rv d2">' + "".join(f'<div class="card"><h3>{B(a)}</h3><p>{B(b)}</p><div class="workspace" style="min-height:110px"></div></div>' for a, b in [
                   ("পারতে চাই", "একটি টপিক, যেটা এখন ভয় লাগে।"), ("প্রতিদিন করব", "কখন ১০ মিনিট দেব?"), ("সাহায্য নেব", "আটকে গেলে কাকে জিজ্ঞেস করব?")]) + "</div>", "lilac", "log"),
         mission("ডায়াগনস্টিকের দুটি প্রশ্ন অন্য পথে সমাধান করো।", MISSION_PROOF),
         closing("পরের ক্লাস: যুক্তির প্রথম পাঠ। কে সত্য বলছে?")]
    data = '''window.Q = {
  evens: { src: T('অনুশীলন','Practice'), a: 110, q: T('প্রথম 10টি ধনাত্মক জোড় সংখ্যার যোগফল কত?','evens'), h: T('প্রথম আর শেষটিকে জোড়া বাঁধো।','pair'), s: T('(2 + 20) × 5 = <b>110</b>','110') },
  trees: { src: T('অনুশীলন','Practice'), a: 11, q: T('100 মিটার রাস্তার দুই প্রান্তসহ 10 মিটার পরপর গাছ লাগানো হলো। কয়টি গাছ?','trees'), h: T('20 মিটার রাস্তার ছবি আঁকো।','small'), s: T('ফাঁক 10টি, গাছ <b>11</b>টি','11') }
};'''
    return "জুনিয়র · ক্লাস ১", s, data


# --------------------------------------------------------------------------- junior, class 2
def j2():
    s = [cover("জুনিয়র · সপ্তাহ ১ · ক্লাস ২", "যুক্তির প্রথম পাঠ", "কে সত্য বলছে?", "ধরে নাও, এগিয়ে যাও, বিরোধ খোঁজো।"),
         slide("মনে করো", head("মনে করো · ৫ মিনিট", "খাতা বন্ধ রেখে উত্তর দাও")
               + '<div class="grid g3" style="align-items:start"><div class="qa rv d2" data-q="r1" data-n="১"></div>'
               + '<div class="qa rv d3" data-q="r2" data-n="২"></div><div class="qa rv d4" data-q="r3" data-n="৩"></div></div>'),
         slide("দুই সাক্ষী", head("কৌতূহল · ৭ মিনিট", "আদালতে দুই সাক্ষী")
               + '<div class="split" style="align-items:start">'
               + f'<div class="card rv d2"><h3>{B("সাক্ষী ১")}</h3><p class="bigq">{B("“গাড়িটা লাল ছিল।”")}</p></div>'
               + f'<div class="card rv d3"><h3>{B("সাক্ষী ২")}</h3><p class="bigq">{B("“সাক্ষী ১ ভুল বলছে।”")}</p></div></div>'
               + steps(["দুজনই কি সত্য হতে পারে?", "দুজনই কি ভুল হতে পারে?", "কোন বাড়তি তথ্য পেলে তুমি নিশ্চিত হবে?"], "note sun"), "warm"),
         slide("দ্বীপের নিয়ম", head("হাতে-কলমে · ভূমিকা খেলা", "সত্য-মিথ্যার দ্বীপ")
               + f'<p class="defn rv d2">{B("এই দ্বীপে প্রত্যেকে হয় <mark>সবসময় সত্য</mark> বলে, নয় <mark>সবসময় মিথ্যা</mark>।")}</p>'
               + '<div class="steps4 rv d3">' + "".join(f'<div class="st"><b>{B(a)}</b><p>{B(b)}</p></div>' for a, b in [
                   ("ভূমিকা", "একজন গোপন কার্ড পায়: সত্যবাদী বা মিথ্যাবাদী।"), ("প্রশ্ন", "বাকিরা তিনটি হ্যাঁ-না প্রশ্ন করে।"),
                   ("ধরো", "কার্ডটা কী, যুক্তি দিয়ে বলো।"), ("ভাবো", "কোন প্রশ্নে কিছুই জানা যায় না?")]) + "</div>"
               + '<div data-timer="5"></div>', "lilac"),
         slide("অন্বেষণ", head("অন্বেষণের বোর্ড · ব্রেকআউট", "দুই দ্বীপবাসী", "বোতামে চাপ দিয়ে ধরে নাও। কোন কেসে বিরোধ নেই?")
               + '<div class="card rv d3" data-truth="explore"></div>', top=True),
         slide("ধারণা", head("ধারণা", "ধরে নাও, বিরোধ খোঁজো")
               + '<div class="grid g3">'
               + f'<div class="card step"><h3>{B("১. ধরে নাও")}</h3><p>{B("একজনকে সত্যবাদী ধরো।")}</p></div>'
               + f'<div class="card step"><h3>{B("২. এগিয়ে যাও")}</h3><p>{B("সত্যবাদীর কথা সত্য, মিথ্যাবাদীর কথা মিথ্যা।")}</p></div>'
               + f'<div class="card step"><h3>{B("৩. মিলাও")}</h3><p>{B("বিরোধ পেলে ধরাটা ভুল। না পেলে একটি সমাধান।")}</p></div></div>'
               + f'<div class="note sun step">{B("<b>সব কেস দেখো।</b> দুজন হলে 4টি কেস, তিনজন হলে 8টি। একটি সমাধান পেলেই থামবে না।")}</div>'),
         slide("উদাহরণ", head("সমাধান-করা উদাহরণ", "ক আর খ")
               + f'<p class="defn rv d2">{B("ক বলল, “খ মিথ্যাবাদী।” খ বলল, “আমরা দুজন একই ধরনের।” <mark>কে কী?</mark>")}</p>'
               + steps(["<b>ধরি ক সত্যবাদী।</b> তাহলে খ মিথ্যাবাদী। খ-এর “একই ধরনের” কথাটি মিথ্যা। ✓ মিলল।",
                        "<b>ধরি ক মিথ্যাবাদী।</b> তাহলে “খ মিথ্যাবাদী” মিথ্যা, অর্থাৎ খ সত্যবাদী।",
                        "তখন খ-এর কথা সত্য হওয়ার কথা, কিন্তু দুজন ভিন্ন ধরনের। ✗ বিরোধ।",
                        "<b>উত্তর: ক সত্যবাদী, খ মিথ্যাবাদী।</b>"]), top=True),
         slide("আধখানা উদাহরণ", head("আধখানা উদাহরণ · ৪ মিনিট", "শেষ দুই ধাপ তোমার")
               + f'<p class="defn rv d2">{B("ক বলল, “আমরা দুজনই মিথ্যাবাদী।” <mark>ক ও খ কী?</mark>")}</p>'
               + f'<div class="note rv d3">{B("<b>১.</b> ধরি ক সত্যবাদী। তাহলে তার কথা সত্য, মানে ক নিজেও ______। বিরোধ।")}</div>'
               + f'<div class="note rv d3">{B("<b>২.</b> তাই ক ______। তার কথাটি তাহলে ______।")}</div>'
               + f'<div class="note rv d4">{B("<b>৩.</b> “দুজনই মিথ্যাবাদী” মিথ্যা, তাই খ ______।")}</div>'
               + steps(["ক <b>মিথ্যাবাদী</b>, খ <b>সত্যবাদী</b>"], "note mint"), "warm", top=True),
         slide("সাধারণ ভুল", head("সাবধান", "একটি কেস দেখেই থেমে যেও না")
               + '<div class="vs rv d2"><div class="side school">' + f'<h3>{B("ভুল ✗")}</h3><ul><li>{B("“ক সত্যবাদী ধরলাম, মিলল, শেষ।”")}</li><li>{B("অন্য কেসেও মিলতে পারত।")}</li></ul></div>'
               + f'<div class="mid">{B("বনাম")}</div><div class="side olymp"><h3>{B("ঠিক ✓")}</h3><ul><li>{B("দুটি কেসই লিখে দেখাই।")}</li><li>{B("একটি মেলে, অন্যটিতে বিরোধ। তাই উত্তর একটাই।")}</li></ul></div></div>'),
         problem("খেলা ১", "দলগত সমস্যা · 🌱 ভিত", "ক বলল, “খ সত্যবাদী।” খ বলল, “আমরা দুজন ভিন্ন ধরনের।” কে কী?",
                 ["ক সত্যবাদী ধরলে খ সত্যবাদী, কিন্তু খ বলছে “ভিন্ন”। বিরোধ।", "ক মিথ্যাবাদী ধরলে খ মিথ্যাবাদী, “ভিন্ন” কথাটিও মিথ্যা। <b>দুজনই মিথ্যাবাদী।</b>"]),
         slide("খেলা ২", head("দলগত সমস্যা · 🌿 বিস্তার", "তিন দ্বীপবাসী") + '<div class="card rv d2" data-truth="three"></div>'
               + f'<p class="mut rv d3">{B("কেস কয়টি? বোতাম চাপার আগে খাতায় ভাবো।")}</p>', "lilac", top=True),
         problem("খেলা ৩", "দলগত সমস্যা · 🌳 শিখর", "পাঁচজন সারিতে দাঁড়িয়ে। 1 নম্বর বলল “আমাদের মধ্যে ঠিক 1 জন মিথ্যাবাদী”, 2 নম্বর বলল “ঠিক 2 জন”, এভাবে 5 নম্বর বলল “ঠিক 5 জন”। কে সত্যবাদী?",
                 ["পাঁচটি কথা একে অন্যের উল্টো, তাই <b>বড়জোর একটি</b> সত্য।",
                  "কেউ সত্যবাদী না হলে মিথ্যাবাদী 5 জন, তখন 5 নম্বরের কথা সত্য। বিরোধ।",
                  "ঠিক একজন সত্যবাদী, মিথ্যাবাদী 4 জন। <b>শুধু 4 নম্বর সত্যবাদী।</b>"], "white", hint="একসাথে কয়টি কথা সত্য হতে পারে?"),
         slide("বের হওয়ার টিকিট", head("বের হওয়ার টিকিট · ৪ মিনিট", "একা করো, যুক্তিসহ উত্তর পাঠাও")
               + f'<p class="bigq rv d2" style="max-width:40ch">{B("ক বলল, “আমাদের দুজনের অন্তত একজন মিথ্যাবাদী।” ক কী? খ কী?")}</p>'
               + '<div class="workspace grid-bg" style="min-height:230px"></div>', "warm", top=True),
         mission("বাড়ির জন্য তিন চরিত্রের একটি সত্য-মিথ্যার ধাঁধা বানাও। উত্তর যেন একটাই হয়।", MISSION_PROOF),
         closing("পরের সপ্তাহ: অঙ্কের বীজগণিত আর জোড়-বিজোড়।")]
    data = '''window.Q = {
  r1: { src: T('মনে করো','Recall'), opts: [T('করি','do'), T('বুঝি','read'), T('পরিকল্পনা','plan')], a: 1, q: T('পোলিয়ার প্রথম ধাপ কোনটি?','first') },
  r2: { src: T('মনে করো','Recall'), a: 6, q: T('একটি ঘড়ি 4টা বাজাতে 3 সেকেন্ড নেয়। 7টা বাজাতে কত সেকেন্ড?','bell'), s: T('3 ফাঁকে 3 সে., 6 ফাঁকে <b>6</b> সে.','6') },
  r3: { src: T('মনে করো','Recall'), a: 21, q: T('50 মিটার রাস্তার দুই প্রান্তসহ 2.5 মিটার পরপর খুঁটি। কয়টি?','poles'), s: T('ফাঁক 20টি, খুঁটি <b>21</b>টি','21') }
};
window.TRUTH = {
  explore: { people: [['ক','আমরা দুজনই সত্যবাদী'], ['খ','ক মিথ্যাবাদী']], truth: [t => t[0] && t[1], t => !t[0]] },
  three: { people: [['ক','খ মিথ্যাবাদী'], ['খ','গ মিথ্যাবাদী'], ['গ','ক ও খ দুজনই মিথ্যাবাদী']], truth: [t => !t[1], t => !t[2], t => !t[0] && !t[1]] }
};'''
    return "জুনিয়র · ক্লাস ২", s, data


DECKS = [("primary-class-1", p1), ("primary-class-2", p2), ("junior-class-1", j1), ("junior-class-2", j2)]
