"""The question-analysis tags: what each one is called, its area, and the topic-map ids it stands for.

CONCEPTS: tag -> (area, Bangla name, English name, Primary topic id, Junior topic id)
The per-question tags are in concept_tags.json (question id -> [tags], main idea first).
"""
AREAS = {"ar": ("পাটিগণিত", "Arithmetic"), "nt": ("সংখ্যাতত্ত্ব", "Number Theory"), "alg": ("বীজগণিত", "Algebra"),
         "geo": ("জ্যামিতি", "Geometry"), "comb": ("গণনা ও সম্ভাবনা", "Combinatorics"),
         "logic": ("যুক্তি ও ধাঁধা", "Logic & Puzzles")}

_ROWS = """
ops|ar|চার প্রক্রিয়া ও হিসাব|Operations & Calculation|p02|j16
frac|ar|ভগ্নাংশ ও দশমিক|Fractions & Decimals|p03|j18
pct|ar|শতকরা ও লাভ-ক্ষতি|Percentage & Profit|p03|j18
ratio|ar|অনুপাত ও ঐকিক নিয়ম|Ratio & Unitary Method|p04|j18
avg|ar|গড়|Average|p08|j17
age|ar|বয়সের অঙ্ক|Age Problems|p05|j17
money|ar|টাকা-পয়সা ও কেনাকাটা|Money & Shopping|p05|j17
work|ar|কাজ ও হার|Work & Rate|p06|j19
speed|ar|গতি, সময় ও দূরত্ব|Speed, Time & Distance|p06|j19
clock|ar|ঘড়ি, সময় ও ক্যালেন্ডার|Clock, Time & Calendar|p07|j55
digits|nt|অঙ্ক ও স্থানীয় মান|Digits & Place Value|p01|j01
palin|nt|প্যালিনড্রোম|Palindromes|p01|j01
parity|nt|জোড় ও বিজোড়|Parity (Odd & Even)|p09|j05
divis|nt|বিভাজ্যতা ও গুণিতক|Divisibility & Multiples|p10|j01
factors|nt|গুণনীয়ক ও উৎপাদক|Factors & Divisors|p11|j02
prime|nt|মৌলিক সংখ্যা|Prime Numbers|p11|j05
gcdlcm|nt|গসাগু ও লসাগু|GCD & LCM|p12|j03
remainder|nt|ভাগশেষ ও চক্র|Remainders & Cycles|p13|j04
lastdigit|nt|শেষ অঙ্ক ও n-তম অঙ্ক|Last Digit & n-th Digit|p13|j06
square|nt|পূর্ণবর্গ ও ঘন|Squares & Cubes|p14|j13
factorial|nt|ফ্যাক্টোরিয়াল|Factorials|p16|j02
consec|nt|ক্রমিক সংখ্যা|Consecutive Numbers|p15|j21
dioph|nt|পূর্ণসাংখ্যিক সমীকরণ|Integer Equations|p21|j08
base|nt|সংখ্যা পদ্ধতি|Number Bases|p18|j12
seq|alg|ধারা, ক্রম ও প্যাটার্ন|Sequences & Patterns|p20|j21
eq|alg|সমীকরণ গঠন ও সমাধান|Equations|p21|j17
poly|alg|দ্বিঘাত ও বহুপদী|Quadratics & Polynomials|p21|j22
ident|alg|বীজগাণিতিক সূত্র ও সরলীকরণ|Identities & Simplification|p02|j16
expo|alg|সূচক ও করণী|Exponents & Surds|p14|j20
func|alg|ফাংশন ও নতুন অপারেটর|Functions & New Operations|p21|j25
ineq|alg|অসমতা ও সীমা|Inequalities & Bounds|p23|j24
maxmin|alg|সর্বোচ্চ ও সর্বনিম্ন|Maximum & Minimum|p23|j54
floor|alg|পূর্ণাংশ (ফ্লোর) ফাংশন|Floor Function|p19|j11
angle|geo|কোণ ও সমান্তরাল রেখা|Angles & Parallel Lines|p24|j29
triangle|geo|ত্রিভুজ|Triangles|p25|j30
quad|geo|চতুর্ভুজ, বর্গ ও আয়ত|Quadrilaterals|p26|j32
polygon|geo|বহুভুজ|Polygons|p25|j29
perim|geo|পরিসীমা ও দৈর্ঘ্য|Perimeter & Length|p26|j32
area|geo|ক্ষেত্রফল|Area|p27|j32
circle|geo|বৃত্ত|Circles|p30|j34
cthm|geo|বৃত্তের উপপাদ্য|Circle Theorems|p35|j35
pyth|geo|পিথাগোরাস|Pythagoras|p31|j31
similar|geo|সদৃশতা ও অনুপাত|Similarity|p27|j33
centers|geo|ত্রিভুজের কেন্দ্র, মধ্যমা ও সমদ্বিখণ্ডক|Triangle Centres & Special Lines|p35|j36
coord|geo|স্থানাঙ্ক, দিক ও গ্রিড-বিন্দু|Coordinates & Lattice Points|p34|j38
solid|geo|ঘনবস্তু (ত্রিমাত্রিক)|3D Solids|p32|j39
figcount|geo|চিত্রে আকৃতি গণনা|Counting Figures|p29|j44
fold|geo|ভাঁজ, কাটা ও ঘূর্ণন|Folding, Cutting & Rolling|p28|j29
count|comb|গণনার মূলনীতি ও কেস|Counting & Casework|p36|j44
perm|comb|বিন্যাস (সাজানো)|Permutations|p38|j45
choose|comb|সমাবেশ (বাছাই)|Combinations|p41|j45
distrib|comb|বণ্টন ও ভাগ করে দেওয়া|Distributions|p36|j46
path|comb|পথ, সিঁড়ি ও রিকার্শন|Paths, Stairs & Recursion|p40|j50
prob|comb|সম্ভাবনা|Probability|p45|j49
pigeon|comb|কবুতরের খোপ নীতি|Pigeonhole Principle|p44|j47
incl|comb|অন্তর্ভুক্তি-বর্জন (সেট)|Inclusion–Exclusion|p43|j48
game|comb|খেলা ও জেতার কৌশল|Games & Strategy|p46|j53
graph|comb|সংযোগ: হ্যান্ডশেক, রাস্তা, টুর্নামেন্ট|Graphs: Handshakes, Roads, Matches|p48|j51
invar|comb|ইনভ্যারিয়েন্ট|Invariants|p47|j52
grid|comb|গ্রিড, বোর্ড ও রং করা|Grids, Boards & Colouring|p42|j44
logic|logic|যুক্তি ও অনুমান|Logical Reasoning|p50|j55
liar|logic|সত্যবাদী ও মিথ্যাবাদী|Truth-tellers & Liars|p49|j55
crypt|logic|অঙ্ক-ধাঁধা ও ম্যাজিক স্কয়ার|Cryptarithms & Magic Squares|p22|j55
optim|logic|কৌশল ও অপ্টিমাইজেশন ধাঁধা|Optimisation Puzzles|p51|j54
proof|logic|প্রমাণ করো|Proof Problems|p57|j63
"""
CONCEPTS = {r[0]: tuple(r[1:]) for r in (line.split("|") for line in _ROWS.strip().splitlines())}
