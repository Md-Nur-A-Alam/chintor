# চিন্তর (Chintor)

ক্লাস ৩–৮-এর শিক্ষার্থীদের জন্য গণিত অলিম্পিয়াড প্রস্তুতি, টুটুল সিরিজের বই (ছাপা ও ই-বুক) এবং কোর্সের ওয়েবসাইট ও অ্যাডমিন প্যানেল। Laravel 12 · Blade · Tailwind CSS 4 · Alpine.js · Pest।

## লোকালি চালানো

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan chintor:create-super-admin
php artisan chintor:import-olympiad        # database/data/bdmo-questions.json থেকে প্রশ্ন
composer run dev                            # সার্ভার + Vite একসাথে
```

টেস্ট: `php artisan test --compact` · ফরম্যাট: `vendor/bin/pint --dirty`

কোড লেখার নিয়ম ও কারিগরি বিস্তারিত: [resources/docs/developer-guide.md](resources/docs/developer-guide.md)। প্রোডাক্টের সিদ্ধান্ত: [public/assets/requirements/](public/assets/requirements/)।

<!-- project-structure:start (resources/docs/project-structure.md থেকে কপি; ওই ফাইল বদলালে এটাও বদলান) -->
## প্রজেক্ট কাঠামো — কোন ফাইল/ফোল্ডার কী কাজে

নতুন ফাইল বা ফোল্ডার যোগ করলে এই তালিকাও আপডেট করুন। এই লেখাটি `resources/docs/project-structure.md`-এ থাকে; একই লেখা `README.md`-তে আছে এবং অ্যাডমিন প্যানেলের **ডেভেলপার → ডেভেলপার গাইড**-এ দেখা যায়। দুই জায়গার লেখা না মিললে `tests/Feature/Admin/DeveloperToolsTest.php`-এর টেস্ট ফেল করবে।

### এক নজরে

```text
chintor/
├── app/                    PHP কোড (Laravel)
│   ├── Console/Commands/   artisan কমান্ড: ইমপোর্ট, প্রথম সুপার অ্যাডমিন
│   ├── Enums/              স্ট্যাটাস (অর্ডার, পেমেন্ট, লিড…) — বাংলা লেবেল ও রং
│   ├── Http/
│   │   ├── Controllers/Site/    পাবলিক ওয়েবসাইট
│   │   ├── Controllers/Admin/   অ্যাডমিন প্যানেল (Developer/ = ডেভেলপার টুলস)
│   │   ├── Middleware/          ভাষা, ফিচার সুইচ, সক্রিয় স্টাফ/কাস্টমার যাচাই
│   │   └── Requests/            ফর্ম ভ্যালিডেশন (Admin/, Site/)
│   ├── Models/             ডেটাবেস টেবিলের মডেল (Concerns/ = শেয়ার করা আচরণ)
│   ├── Services/           ব্যবসার নিয়ম: অর্ডার, পেমেন্ট, লিড, মিডিয়া আপলোড…
│   ├── Support/            ছোট সহায়ক ক্লাস ও অলিম্পিয়াড ডেটা লোডার
│   └── View/Components/    PHP-ভিত্তিক Blade কম্পোনেন্ট
├── bootstrap/              অ্যাপ চালু (রাউট, মিডলওয়্যার, প্রোভাইডার নিবন্ধন)
├── config/                 সেটিংস; chintor.php = চিন্তরের নিজস্ব সেটিংস
├── database/
│   ├── data/               JSON ডেটা (অলিম্পিয়াড) — নিচে বিস্তারিত
│   ├── factories/          টেস্টের নমুনা ডেটা
│   ├── migrations/         টেবিলের কাঠামো
│   └── seeders/            রোল ও পারমিশন
├── lang/bn, lang/en        ওয়েবসাইটের সব লেখা (বাংলা / ইংরেজি)
├── public/                 ব্রাউজার সরাসরি যা পায় — নিচে বিস্তারিত
├── resources/
│   ├── css/app.css         Tailwind থিম, রং, ডার্ক মোড
│   ├── js/                 Alpine.js স্ক্রিপ্ট (থিম, মোশন, লোকেশন পিকার, অলিম্পিয়াড)
│   ├── views/              Blade পেজ — site/ (পাবলিক), admin/, components/
│   └── docs/               গাইড (এই ফাইল, ডেভেলপার গাইড, রোল গাইড, অলিম্পিয়াড রিপোর্ট)
├── routes/web.php          সব URL
├── storage/                লগ, ক্যাশ, প্রাইভেট ফাইল (ই-বুক) — গিটে যায় না
├── tests/                  Pest টেস্ট (Feature/, Unit/)
└── .claude/skills/         AI সহকারীর প্রজেক্ট-নির্দেশনা
```

### কোড — কোথায় কী

| পথ | কী আছে / কখন খুলবেন |
|---|---|
| `routes/web.php` | সব পাবলিক ও অ্যাডমিন URL। নতুন পেজের রাউট এখানে। |
| `app/Http/Controllers/Site` | হোম, কোর্স, বই, অর্ডার, অ্যাকাউন্ট, এক্সাম এরিনা, ম্যাথ অলিম্পিয়াড পেজ। |
| `app/Http/Controllers/Admin` | অ্যাডমিন প্যানেলের প্রতিটি মডিউল (লিড, অর্ডার, পেমেন্ট, বই, কোর্স…)। |
| `app/Http/Controllers/Admin/Developer` | ডেটাবেস কনসোল, ER ডায়াগ্রাম, এরর লগ, স্টাফ অ্যাক্সেস, ডেভেলপার গাইড। |
| `app/Http/Requests` | ফর্মের নিয়ম ও ইনপুট → মডেলে রূপান্তর। |
| `app/Services` | `OrderPlacement`, `PaymentVerification`, `LeadCapture`, `EnrollmentRequests`, `CustomerDevices` (৩-ডিভাইস সীমা), `SiteSettings`, `SiteFeatures` (ফিচার সুইচ), `HomePageContent`, `Media/*` (ছবি আপলোড: R2 / ImgBB / লোকাল)। |
| `app/Support` | `Localization` (ভাষা ও বাংলা অঙ্ক), `Money`, `PhoneNumber`, `Districts`/`Upazilas`, `AdminNavigation` (অ্যাডমিন মেনু), `OlympiadConcepts` (৬৫টি টপিক), `OlympiadGuide`, `OlympiadQuestionSearch`, `OlympiadSolutions`, `OlympiadAnalysis`। |
| `app/Console/Commands` | `chintor:import-olympiad`, `chintor:import-tutul-books`, `chintor:create-super-admin`। |
| `resources/views/site` | পাবলিক পেজ; `site/olympiad/` = প্রশ্নভাণ্ডার, টপিক ম্যাপ, লার্নিং পাথ, রিপোর্ট, রোডম্যাপ। |
| `resources/views/admin` | অ্যাডমিন পেজ, মডিউল অনুযায়ী ফোল্ডার। |
| `resources/views/components` | পুনর্ব্যবহারযোগ্য অংশ: `site/` (পাবলিক), `admin/`, `form/` (ইনপুট), `icon`, `button`, `card`… |
| `lang/bn/site.php`, `lang/en/site.php` | ওয়েবসাইটের লেখা; `olympiad.php` = অলিম্পিয়াড গাইডের লেখা। |
| `resources/docs` | `developer-guide.md`, `project-structure.md` (এই ফাইল), `guides/*.md` (প্রতিটি রোলের ইউজার গাইড), `olympiad/bdmo-analysis.md`। |

### ডেটা — JSON ফাইল (`database/data`)

ওয়েবসাইট এগুলো সরাসরি পড়ে; গিটে থাকে এবং সার্ভারে আপলোড হয়।

| ফাইল | কী আছে | কে ব্যবহার করে |
|---|---|---|
| `bdmo-questions.json` | BdMO ২০১৯–২০২৬-এর সব প্রশ্ন (বাংলা + ইংরেজি, চিত্রের পথ, টপিক)। | `php artisan chintor:import-olympiad` → `olympiad_questions` টেবিল। |
| `olympiad-guide.json` | টপিক ম্যাপ, লার্নিং পাথ, পরিসংখ্যান, রোডম্যাপ। | `App\Support\OlympiadGuide` (সরাসরি পড়ে, ডেটাবেসে যায় না)। |
| `olympiad-solutions/{সাল}.json` | প্রতিটি প্রশ্নের সমাধান: `answer`, `steps[]`, `figure` (SVG), `topics[]`, `theorems[]`, `tricks[]` — প্রশ্নের কোড দিয়ে চাবি। | `App\Support\OlympiadSolutions` → প্রশ্ন কার্ডের "সমাধান ও উত্তর"। |

JSON বদলালে ক্যাশ নিজে নতুন হয় (ফাইলের সময় দেখে)। প্রশ্নের JSON বদলালে আবার ইমপোর্ট চালান।

### অ্যাসেট — ছবি, ফন্ট, HTML (`public/`)

| পথ | কী আছে | নোট |
|---|---|---|
| `public/images/olympiad/{সাল}/` | অলিম্পিয়াড প্রশ্নের চিত্র (PNG)। | `bdmo-questions.json`-এর `figures` এখানে নির্দেশ করে। |
| `public/images/books/` | বইয়ের কভার (`tutul-*.webp`) ও নমুনা পাতা (`samples/`)। | বইয়ের পেজ ও হোমপেজে দেখায়। |
| `public/fonts/` | Anek Bangla ফন্ট (woff2)। | নিজের সার্ভার থেকে লোড হয়। |
| `public/favicon.*` | ব্রাউজার ট্যাবের আইকন। | |
| `public/uploads/` | অ্যাডমিন থেকে আপলোড করা ছবি (লোকাল স্টোরেজ মোডে)। | গিটে যায় না; সার্ভারে ব্যাকআপ রাখুন। |
| `public/build/` | `npm run build`-এর তৈরি CSS/JS। | গিটে যায় না; ডিপ্লয়ের আগে বানাতে হয়। |
| `public/assets/logo/` | লোগোর মূল ফাইল (PSD, AI, SVG, PNG)। | ডিজাইনের কাজে। |
| `public/assets/requirements/` | SRS, ডেটাবেস স্কিমা নোট, রেফারেন্স বিশ্লেষণ। | প্রোডাক্টের সিদ্ধান্ত এখানে। |
| `public/assets/Book/` | গবেষণা ও বইয়ের মূল ফাইল (নিচে)। | **প্রাইভেট** — লাইভের আগে `public/`-এর বাইরে সরাতে হবে। |
| `public/assets/127_0_0_1.sql` | লোকাল ডেটাবেসের পুরনো ডাম্প। | **প্রাইভেট** — লাইভে যাবে না। |

`public/assets/Book/`-এর ভেতরে:

| পথ | কী আছে |
|---|---|
| `Final books/` | টুটুল সিরিজের ৪ খণ্ড: `Printed Book/` (ছাপার PDF), `khondo- (১–৪)/` (HTML ও PDF ই-বুক), `Real e-Book style/`। `chintor:import-tutul-books` এখান থেকে বই যোগ করে। |
| `Math Olympiad Questions/BdMO ২০০৪–২০২৬/` | মূল প্রশ্নপত্র (PDF/ছবি)। |
| `bdmo-db/` | প্রশ্ন-ডেটাবেস বানানোর কারখানা: `bdmo-questions.json` (মূল), `figures/`, `sources/`, `tools/` (Python স্ক্রিপ্ট), `review-*.html` (যাচাই রিপোর্ট)। |
| `bdmo-*.html`, `bdmo-analysis.md` | টপিক ম্যাপ, ব্লুপ্রিন্ট, কোর্স ও বিশ্লেষণ — `olympiad-guide.json` ও `resources/docs/olympiad/` এখান থেকে তৈরি। |
| `bdmo-course/` | কোর্সের সাপ্তাহিক পরিকল্পনা (পাবলিক নয়)। |
| `suggestions/` | নমুনা লেসন HTML ও রেফারেন্স। |

### প্রাইভেট ফাইল (`storage/`)

| পথ | কী আছে |
|---|---|
| `storage/app/private/ebooks/{বই-আইডি}/` | কেনা ই-বুকের ফাইল; শুধু যাচাই করা অর্ডারের মালিক লগইন করে পড়তে পারেন। গিটে যায় না — সার্ভারে আলাদা ব্যাকআপ। |
| `storage/logs/` | এরর লগ (অ্যাডমিনের **ডেভেলপার → এরর লগ**-এ দেখা যায়)। |

### গিটে যায় না

`.env` (পাসওয়ার্ড ও কী), `vendor/`, `node_modules/`, `public/build/`, `public/uploads/`, `storage/` এর ভেতরের ফাইল। পেমেন্ট নম্বর ও অন্য ব্যবসায়িক তথ্য কোডে নয়, অ্যাডমিনের **সেটিংস** থেকে ডেটাবেসে রাখা হয়।
<!-- project-structure:end -->
