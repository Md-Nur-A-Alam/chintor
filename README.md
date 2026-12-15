# চিন্তর (Chintor)

ক্লাস ৩–৮-এর শিক্ষার্থীদের জন্য গণিত অলিম্পিয়াড প্রস্তুতি, টুটুল সিরিজের বই (ছাপা ও ই-বুক) এবং কোর্সের ওয়েবসাইট ও অ্যাডমিন প্যানেল। Laravel 12 · Blade · Tailwind CSS 4 · Alpine.js · Pest।

### কী কী আছে (এক নজরে)

- **ওয়েবসাইট:** হোমপেজ (অ্যাডমিন থেকে সাজানো), কোর্স ও প্রোগ্রাম, বইয়ের শপ (ছাপা + ই-বুক, সেট, কুপন, রিভিউ), ম্যাথ অলিম্পিয়াড গাইড ও প্রশ্নভাণ্ডার, এক্সাম এরিনা, শেখার ভিডিও, ফ্রি অ্যাসেসমেন্ট ও "চলো একসাথে শিখি" ফর্ম। বাংলা ও ইংরেজি।
- **গ্রাহকের অ্যাকাউন্ট:** ফোন নম্বরে লগইন (সর্বোচ্চ ৩টি ডিভাইস), প্রোফাইল ও ছবি (লগইন নম্বর বদলানো যায় না), অর্ডার, ই-বুক পড়া।
- **অ্যাডমিন প্যানেল:** রোলভিত্তিক (সুপার অ্যাডমিন, ম্যানেজার, মার্কেটিং, সেলস, কোর্স কোঅর্ডিনেটর, শিক্ষক, ডেভেলপার)। লিড, অ্যাসেসমেন্ট, এনরোলমেন্ট, বইয়ের অর্ডার, পেমেন্ট যাচাই, ক্যাটালগ, কুপন, রিভিউ, বইয়ের ফাইল লাইব্রেরি, মিডিয়া, বাল্ক ইম্পোর্ট, হোমপেজ, ক্যাম্পেইন, সেটিংস (যোগাযোগ, চ্যাট বাটন, অ্যানালিটিক্স ও লিংক-শেয়ার কার্ড, মিডিয়া স্টোরেজ), নিজের প্রোফাইল, ছোট-বড় হওয়া সাইডবার, ক্যাশ রিফ্রেশ বাটন, অ্যাডমিনের ভাষা বাংলা/ইংরেজি।
- **ডেভেলপার টুল:** ডেটাবেস কনসোল, ER ডায়াগ্রাম, এরর লগ, স্টাফ অ্যাক্সেস।
- **ডকুমেন্ট:** ডেভেলপার গাইড `resources/docs/developer-guide.md` (অ্যাডমিন → ডেভেলপার → গাইডেও দেখা যায়), স্টাফ গাইড `resources/docs/guides/*.md` (অ্যাডমিনের "নির্দেশিকা"), স্কিমা `public/assets/requirements/database-schema.md`, পরিবর্তনের তালিকা `CHANGELOG.md`। **নতুন ফিচার, টেবিল বা কলাম যোগ করলে এই ফাইলগুলো একই কমিটে হালনাগাদ করুন।**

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

**GitHub-এর ব্রাঞ্চ (`main` / `chintor-website` / `cse-pathway`), মার্জ, push/pull আর Hostinger-এ লাইভ করার পূর্ণ ধাপ, সাথে প্রতিটি সমস্যার সমাধান:** [resources/docs/git-hostinger-guide.md](resources/docs/git-hostinger-guide.md)। সার্ভারে (Hostinger) চালানো, আপডেট, ব্যাকআপ ও ডিবাগ: নিচের **Hostinger-এ চালানো — ডেভেলপার গাইড**। কোড লেখার নিয়ম ও কারিগরি বিস্তারিত: [resources/docs/developer-guide.md](resources/docs/developer-guide.md)। প্রোডাক্টের সিদ্ধান্ত: [public/assets/requirements/](public/assets/requirements/)।

<!-- hostinger-guide:start -->
## Hostinger-এ চালানো — ডেভেলপার গাইড (সেটআপ থেকে ডিবাগ পর্যন্ত)

এই অংশটি দেখে আপনি নিজে হাতে সাইট সার্ভারে বসাতে, আপডেট দিতে, ব্যাকআপ নিতে এবং সমস্যা ধরে সারাতে পারবেন। প্রতিটি কমান্ডের পাশে লেখা আছে **কী করে**, **কখন চালাবেন**, আর **চালালে কী হয় (ঝুঁকি)**। এখানে কোনো পাসওয়ার্ড, আইপি বা ইউজারনেম লেখা নেই — সেগুলো hPanel-এ আছে। নিচে `<ssh-user>`, `<server-ip>`, `<db-name>` ইত্যাদি লেখা জায়গায় নিজের মান বসান।

### ১. সার্ভারের ছবি (একবার বুঝে নিন)

```text
/home/<ssh-user>/domains/chintor.com/
├── chintor/            ← GitHub থেকে নামানো পুরো প্রজেক্ট (git clone)। সব artisan কমান্ড এখান থেকে চলে
│   ├── .env            ← পাসওয়ার্ড ও কী (গিটে নেই, সার্ভারেই হাতে বানানো)
│   ├── public/         ← ওয়েবসাইটের আসল ডকুমেন্ট রুট
│   │   └── build/      ← CSS/JS (গিটে নেই; নিজের কম্পিউটারে বানিয়ে আপলোড করা)
│   ├── storage/        ← লগ, ক্যাশ, প্রাইভেট ই-বুক ফাইল (গিটে নেই)
│   └── vendor/         ← composer-এর প্যাকেজ (গিটে নেই; composer install বানায়)
└── public_html  ──►  chintor/public   (symlink; ব্রাউজার আসলে public/ ফোল্ডারই দেখে)
```

| বিষয় | মান / নিয়ম |
|---|---|
| হোস্টিং | Hostinger Premium shared hosting, PHP **৮.২+**, MySQL |
| ডকুমেন্ট রুট | `public_html` → `chintor/public`-এর symlink। কখনো `chintor/` ফোল্ডার সরাসরি ওয়েবে খুলবেন না (তাহলে `.env` ফাঁস হতে পারে) |
| নিষিদ্ধ ফাংশন | `proc_open` ও `exec` বন্ধ। ফলে ইন্টারেক্টিভ প্রশ্ন-করা কমান্ড, `php artisan storage:link` ও `composer`-এর post-script কাজ করে না (সমাধান নিচে) |
| Node/npm | নেই। `npm run build` নিজের কম্পিউটারে চালিয়ে `public/build` আপলোড করতে হয় |
| ডেটাবেস | hPanel → Databases → MySQL Databases থেকে বানানো; নাম ও ইউজার দুটোতেই `u…_` প্রিফিক্স থাকে |
| গিটের শাখা | `main` (সার্ভারে এই শাখাই `git pull` হয়)। কাজ হয় `chintor-website` ও `cse-pathway`-এ, লাইভের সময় `main`-এ মার্জ। বিস্তারিত: [git-hostinger-guide.md](resources/docs/git-hostinger-guide.md) |

### ২. সার্ভারে ঢোকা

hPanel → Websites → Manage → **Advanced → SSH Access** থেকে IP, পোর্ট (Hostinger-এ সাধারণত `65002`) ও ইউজারনেম দেখুন। এখানেই SSH পাসওয়ার্ড রিসেট করা যায়।

```bash
ssh -p 65002 <ssh-user>@<server-ip>
cd ~/domains/chintor.com/chintor
```

- **ভুল পাসওয়ার্ড বারবার দিলে** Hostinger আপনার আইপি কিছুক্ষণের জন্য ব্লক করে (ঢুকতে না পারা, "Connection refused/timed out")। তখন ১৫–৩০ মিনিট অপেক্ষা করুন বা hPanel থেকে SSH পাসওয়ার্ড রিসেট করুন। বারবার চেষ্টা করলে ব্লক আরও বাড়ে।
- ফাইল আপলোড/ডাউনলোডের জন্য hPanel **File Manager** (ব্রাউজারে) বা FTP/SFTP ব্যবহার করুন। SSH-এ ফাইল দেখতে `ls -la`, সম্পাদনা করতে `nano ফাইলের-নাম` (সেভ: `Ctrl+O`, `Enter`; বের হওয়া: `Ctrl+X`)।
- টার্মিনালে পেস্ট করতে ডান-ক্লিক বা `Ctrl+Shift+V`। পাসওয়ার্ড টাইপ করলে স্ক্রিনে কিছু দেখায় না — এটাই স্বাভাবিক।

### ৩. প্রথমবার সেটআপ (শুধু একবার)

> আপনার সাইট ইতিমধ্যে চালু। এই ধাপগুলো নতুন সার্ভারে আবার বসাতে বা বিপর্যয়ের পর পুনরুদ্ধারে লাগবে।

**ধাপ ১ — ডেটাবেস বানান।** hPanel → Databases → MySQL Databases: নতুন ডেটাবেস, ইউজার ও পাসওয়ার্ড বানিয়ে ইউজারকে ডেটাবেসে "All privileges" দিন। নাম, ইউজার, পাসওয়ার্ড কোথাও নিরাপদে টুকে রাখুন। *(পাসওয়ার্ড ভুলে চ্যাট/স্ক্রিনশটে দেখালে সাথে সাথে বদলে নিন।)*

**ধাপ ২ — কোড নামান।**

```bash
cd ~/domains/chintor.com
git clone -b main https://github.com/Md-Nur-A-Alam/chintor.git chintor
cd chintor
```

রিপো প্রাইভেট হলে HTTPS ক্লোনে পাসওয়ার্ড নয়, **Personal Access Token** লাগে, অথবা **Deploy Key** ব্যবহার করুন (নিচে §১৩)।

**ধাপ ৩ — প্যাকেজ নামান।**

```bash
composer install --no-dev --optimize-autoloader
```

শেষে `proc_open` সংক্রান্ত post-autoload ত্রুটি আসতে পারে — প্যাকেজ নামা হয়ে গেছে, শুধু শেষ স্ক্রিপ্ট চলেনি। হাতে চালান:

```bash
php artisan package:discover --ansi
```

**ধাপ ৪ — `.env` বানান।**

```bash
cp .env.example .env
nano .env
php artisan key:generate --force
```

`.env`-এর সব ঘরের মানে §৪-এ আছে। নিচের মানগুলো অবশ্যই ঠিক করুন:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://chintor.com
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=<db-name>
DB_USERNAME=<db-user>
DB_PASSWORD=<db-password>
```

**ধাপ ৫ — টেবিল ও শুরুর ডেটা।**

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan chintor:import-olympiad
```

- `migrate` টেবিল বানায়। `db:seed` রোল ও পারমিশন বসায় (বারবার চালানো নিরাপদ)। `chintor:import-olympiad` অলিম্পিয়াডের প্রশ্ন ডেটাবেসে ঢোকায় (বারবার চালানো নিরাপদ)।
- `--force` লাগে কারণ প্রোডাকশনে artisan নিশ্চিতকরণ চায়, আর `proc_open` বন্ধ থাকায় সেই প্রশ্ন দেখানো যায় না।

**ধাপ ৬ — সুপার অ্যাডমিন।** ইন্টারেক্টিভ প্রশ্ন (`Laravel\Prompts\proc_open()` ত্রুটি) কাজ করে না, তাই সব অপশন দিন:

```bash
php artisan chintor:create-super-admin --name="আপনার নাম" --phone=01XXXXXXXXX --password='কমপক্ষে-১০-অক্ষরের-পাসওয়ার্ড'
```

প্রোডাকশনে পাসওয়ার্ড কমপক্ষে ১০ অক্ষর। কমান্ডটি হিস্ট্রিতে পাসওয়ার্ড রেখে যায় — চালানোর পর `history -c` চালান, আর লগইন করে পাসওয়ার্ড বদলে নিন।

**ধাপ ৭ — আপলোড করা ছবির লিংক (`storage:link`-এর বিকল্প)।**

```bash
ln -s ../storage/app/public public/storage
```

(`php artisan storage:link` এখানে `exec` বন্ধ থাকায় ব্যর্থ হয়।) অ্যাডমিন থেকে আপলোড করা ছবি যায় `public/uploads/`-এ, যা গিটে যায় না — সেটি সার্ভারেই থাকে।

**ধাপ ৮ — CSS/JS আপলোড।** নিজের কম্পিউটারে:

```powershell
npm install
npm run build
```

তারপর `public/build/` ফোল্ডারের পুরো ভেতরটা hPanel File Manager/FTP দিয়ে সার্ভারের `chintor/public/build/`-এ আপলোড করুন (আগেরটা মুছে নতুন বসান)। এটা না করলে সাইট দেখতে ভাঙা দেখায় (স্টাইল নেই)।

**ধাপ ৯ — `public_html`-কে `public/`-এ জুড়ুন।** hPanel-এ ডিফল্ট `public_html` থাকে একটি ফোল্ডার। সেটি সরিয়ে symlink বানান:

```bash
cd ~/domains/chintor.com
mv public_html public_html_old
ln -s chintor/public public_html
```

পরীক্ষা করে সব ঠিক থাকলে `public_html_old` মুছে ফেলুন। **ভুল হলে:** `rm public_html` (symlink মোছে, ফাইল নয়) তারপর `mv public_html_old public_html`।

**ধাপ ১০ — ক্যাশ গরম করুন ও পরীক্ষা করুন।**

```bash
cd ~/domains/chintor.com/chintor
php artisan optimize
```

ব্রাউজারে `https://chintor.com` খুলুন, তারপর `https://chintor.com/login`-এ স্টাফ হিসেবে লগইন করলে সরাসরি অ্যাডমিন প্যানেলে যাবেন (আলাদা অ্যাডমিন লগইন পেজ নেই)। সাইট হেলথ-চেক: `https://chintor.com/up` (সবুজ পেজ = অ্যাপ জীবিত)।

**ধাপ ১১ — ওয়েবসাইটের সেটিং (ডেটাবেসে থাকে, গিটে নয়)।** লাইভ ডেটাবেস নতুন, তাই লোকালের সেটিং আসে না। অ্যাডমিনে ঢুকে করুন:

1. **সেটিংস → ওয়েবসাইটের অংশ:** কোর্স / বই বিক্রি / ফ্রি ভিডিও / এক্সাম এরিনা চালু-বন্ধ।
2. **ওয়েবসাইট → হোমপেজ:** হিরোর লেখা, পরিসংখ্যান, সেকশনের ক্রম।
3. **সেটিংস → যোগাযোগ / পেমেন্ট অ্যাকাউন্ট / বিক্রয় সেটিংস / ছবি স্টোরেজ:** হেল্পলাইন, বিকাশ-নগদ নম্বর, ডেলিভারি চার্জ, রিফান্ড নীতি।
4. **বই:** বই ও ই-বুকের ফাইল যোগ (নিচে §৩.১)।
5. **ওয়েবসাইট → পেজ:** গোপনীয়তা নীতি, শর্তাবলি, রিফান্ড নীতি ইত্যাদির পেজ।

#### ৩.১ বই ও ই-বুকের ফাইল তোলা

ই-বুকের HTML/PDF ফাইল গিটে নেই (প্রাইভেট)। নিজের কম্পিউটারের `public/assets/Book/Final books` ফোল্ডারটি সার্ভারের **`chintor/private-upload/Final books`**-এ আপলোড করুন (`public/`-এর বাইরে, ওয়েব থেকে খোলা যায় না)। তারপর:

```bash
php artisan chintor:import-tutul-books "private-upload/Final books"
```

- চারটি খণ্ড ও সেট যোগ হয়, ই-বুকের ফাইল `storage/app/private/ebooks/` এ কপি হয়। **আবার চালালে** আগের মান (দাম, স্টক, লেখা) বদলায় না।
- `--reset` যোগ করলে অ্যাডমিন থেকে দেওয়া দাম/স্টক/লেখা **মুছে ডিফল্টে ফিরে যায়** — শুধু ইচ্ছা করে দিন।
- সফল হলে `private-upload` ফোল্ডারটি মুছে দিন (`rm -r private-upload`), কারণ ফাইল তখন `storage/`-এ আছে।

#### ৩.২ বাল্ক আপলোড (ভিডিও, প্রশ্ন, বই) ও Hostinger-এর সীমা

অ্যাডমিনে **শেখার ভিডিও / প্রশ্ন ব্যাংক / বই** — তিন জায়গাতেই "বাল্ক আপলোড" বাটন আছে। Excel (`.xlsx`), CSV বা JSON ফাইল দিলে যে সারি ঠিক সেটি যোগ হয়; ভুল বা ডুপ্লিকেট সারি বাদ যায় এবং সারি নম্বর ও কারণসহ দেখায়। "শুধু যাচাই করুন" টিক দিলে কিছু সেভ হয় না। বইয়ের কভার, PDF ও HTML ই-বুক আগে **বইয়ের ফাইল** পেজে (একসাথে বা ZIP করে) তুলে রাখতে হয়; পরে Excel-এ ফাইলের হুবহু নাম লিখলে বইয়ের সাথে জুড়ে যায়, না মিললে সতর্কতা দেখায় এবং বইয়ের এডিট পেজের ড্রপডাউন থেকে হাতে জোড়া যায়।

সার্ভারে এর জন্য যা লাগে ও যা ভাঙতে পারে:

| বিষয় | করণীয় / সমস্যা |
|---|---|
| নতুন প্যাকেজ (`openspout/openspout`) | `composer install --no-dev --optimize-autoloader` চালান (আপডেটে `composer.lock` বদলালে §৫-এর সারণি দেখুন) |
| নতুন টেবিল (`book_files`) | `php artisan migrate --force` — আগে ব্যাকআপ (§৯) |
| PHP `zip` এক্সটেনশন | ZIP খোলা ও Excel পড়া দুটোতেই লাগে। hPanel → Advanced → PHP Configuration → Extensions-এ `zip` টিক দিন। না থাকলে লগে `ZipArchive` / `ext-zip` ত্রুটি আসে |
| আপলোড সীমা | বড় PDF/ZIP-এ "ফাইল আপলোড হয়নি" বা ৪১৩/খালি ফল এলে hPanel → PHP Configuration-এ `upload_max_filesize` ও `post_max_size` বাড়ান (PDF-এর জন্য ১২৮M যথেষ্ট), `max_file_uploads` ৫০+ |
| সময়সীমা | একসাথে অনেক বড় ফাইল দিলে `max_execution_time` ছাড়াতে পারে — ছোট ছোট গুচ্ছে দিন |
| সারির সীমা | একবারে সর্বোচ্চ ১০০০ সারি ও ২ MB। বেশি হলে ফাইল ভাগ করুন |
| কভার কোথায় যায় | `public/uploads/book-covers/` (গিটে নেই — ব্যাকআপে রাখুন); PDF/HTML যায় `storage/app/private/book-library/` (প্রাইভেট) |
| ফাইলের নাম | ইংরেজি অক্ষরে, স্পেস ছাড়া; বড়-ছোট হাতের তফাত ধরা হয় না। একই নামে আবার দিলে ফাইল বদলে যায়, বইয়ের সাথে জোড়া ঠিক থাকে |
| বাংলা ভাঙা | Excel-এ সাধারণ `.xlsx` সেভ করুন; CSV খুললে বাংলা ভাঙতে পারে |
| ডুপ্লিকেট কীভাবে ধরে | ভিডিও: YouTube ID; প্রশ্ন: লেখা (স্পেস/চিহ্ন বাদ দিয়ে); বই: slug বা বাংলা নাম — ফাইলের ভেতরে ও ডেটাবেসে দুই জায়গাতেই |

### ৪. `.env` ফাইলের প্রতিটি ঘর

`.env` বদলালে **অবশ্যই** `php artisan optimize` (বা অন্তত `php artisan config:clear` তারপর `php artisan config:cache`) চালান — নইলে পুরনো মান ক্যাশে আটকে থাকে।

| ঘর | লাইভে মান | কী করে / ভুল হলে কী হয় |
|---|---|---|
| `APP_NAME` | `Chintor` | শিরোনামে দেখায় |
| `APP_ENV` | `production` | `local` রাখলে ডিবাগ-মুখী আচরণ ও দুর্বল পাসওয়ার্ড নিয়ম চালু থাকে — লাইভে কখনো নয় |
| `APP_KEY` | `key:generate` বানায় | সেশন ও এনক্রিপশনের চাবি। **বদলে ফেললে** সবার লগইন বাতিল হয় এবং ডেটাবেসে এনক্রিপ্ট করে রাখা মিডিয়া-ক্রেডেনশিয়াল (ImgBB/R2 key) পড়া যায় না — আবার সেটিংস থেকে দিতে হয়। ব্যাকআপ রাখুন |
| `APP_DEBUG` | **`false`** | `true` হলে ত্রুটিতে পুরো কোড-পথ, কোয়েরি, এমনকি `.env`-এর মান ব্রাউজারে দেখে ফেলে — বিপজ্জনক। ডিবাগে অল্প সময়ের জন্য `true` করে কাজ শেষে `false` করুন |
| `APP_URL` | `https://chintor.com` | লিংক ও ছবির URL বানাতে লাগে। ভুল হলে ছবি/লিংক ভাঙে |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | `bn` | ওয়েবসাইটের ডিফল্ট ভাষা |
| `LOG_CHANNEL`, `LOG_LEVEL` | `stack`/`single`, `error` | লগ কোথায়/কত খুঁটিনাটি লিখবে। লাইভে `error` রাখুন, নইলে লগ ফাইল ফুলে ওঠে |
| `DB_CONNECTION` | `mysql` | `sqlite` থাকলে সাইট খালি/ভুল ডেটাবেসে চলে |
| `DB_HOST` | `localhost` (Hostinger-এ সাধারণত এটাই; hPanel-এ হোস্ট আলাদা দেখালে সেটা) | ভুল হলে "Connection refused"/"No such file" |
| `DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` | hPanel-এর মান | ভুল হলে "Access denied for user" |
| `SESSION_DRIVER` | `database` | লগইন-সেশন ডেটাবেসে থাকে। `sessions` টেবিল না থাকলে সাইট ৫০০ দেয় |
| `SESSION_LIFETIME` | `120` | নিষ্ক্রিয় থাকলে কত মিনিট পর লগআউট |
| `CACHE_STORE` | `database` | ক্যাশ ডেটাবেসে (ওয়েবসাইট সেটিং-ও এখানে ক্যাশ হয়) |
| `QUEUE_CONNECTION` | `database` | বর্তমানে কোনো কাজ কিউতে যায় না; ভবিষ্যতের জন্য |
| `MAIL_*` | `log` | মেইল পাঠানো এখনো ব্যবহার হয় না; `log` মানে মেইল শুধু লগে লেখে |
| `CHINTOR_TRADE_LICENSE`, `CHINTOR_TIN` | আসল নম্বর | ওয়েবসাইটের ফুটারে আইনি তথ্য। ফাঁকা থাকলে দেখায় না |
| `CHINTOR_DEV_SQL_WRITES` | **ফাঁকা/অনুপস্থিত** | অ্যাডমিন → ডেভেলপার → ডেটাবেস কনসোলে write কোয়েরি (INSERT/UPDATE/DELETE) চালানোর অনুমতি। প্রোডাকশনে ডিফল্ট বন্ধ। শুধু পরিকল্পিত রক্ষণাবেক্ষণের সময় `true` করে পরে মুছে দিন |

`.env` কখনো গিটে তুলবেন না, ইমেইলে/চ্যাটে পাঠাবেন না। ফাইলের অনুমতি: `chmod 600 .env`।

### ৫. আপডেট দেওয়া (সবচেয়ে বেশি কাজে লাগবে)

নিজের কম্পিউটারে কাজ শেষ → টেস্ট পাস → কাজের ব্রাঞ্চ `main`-এ মার্জ করে `git push` → তারপর সার্ভারে:

```bash
ssh -p 65002 <ssh-user>@<server-ip>
cd ~/domains/chintor.com/chintor
php artisan down --secret="maintenance-key"      # ঐচ্ছিক: বড় আপডেটে মেইনটেন্যান্স পেজ
git pull
composer install --no-dev --optimize-autoloader  # শুধু composer.json / composer.lock বদলালে
php artisan migrate --force                       # শুধু নতুন migration থাকলে
php artisan optimize:clear                        # পুরোনো রাউট/কনফিগ ক্যাশ মোছা (বাদ দিলে নতুন রাউট কাজ করে না)
php artisan optimize
php artisan up
```

**কোন পরিবর্তনে কী চালাবেন (সিদ্ধান্ত-তালিকা):**

| কী বদলেছে | সার্ভারে করণীয় |
|---|---|
| শুধু PHP/Blade/lang | `git pull` → `php artisan optimize` |
| CSS/JS/Tailwind ক্লাস/Blade-এ নতুন স্টাইল | উপরেরটা + কম্পিউটারে `npm run build` → `public/build` আপলোড |
| নতুন migration (`database/migrations`) | `php artisan migrate --force` (আগে ডেটাবেস ব্যাকআপ) |
| `composer.json`/`composer.lock` | `composer install --no-dev --optimize-autoloader` তারপর `php artisan package:discover --ansi` |
| `.env` | `.env` সম্পাদনা → `php artisan optimize` |
| নতুন প্যাকেজ বা বাল্ক আপলোডের মতো ফিচার (নতুন টেবিল + প্যাকেজ) | `composer install --no-dev --optimize-autoloader` → `php artisan migrate --force` → `php artisan optimize` |
| নতুন রোল/পারমিশন (`PermissionSeeder`/`RoleSeeder`) | `php artisan db:seed --force` |
| অলিম্পিয়াড প্রশ্নের JSON | `php artisan chintor:import-olympiad` |
| সমাধানের JSON (`olympiad-solutions`, `olympiad-animations`) | শুধু `git pull` (ফাইল সরাসরি পড়ে; ক্যাশ ফাইলের সময় দেখে নিজেই নতুন হয়)। নতুন অ্যানিমেশন JS বদলালে `public/build` আপলোড |

**অ্যাডমিন প্যানেলের "ক্যাশ রিফ্রেশ" বাটন:** হেডারে আছে। এটা `php artisan optimize:clear` তারপর `php artisan optimize` চালায় (সাথে PHP opcache রিসেট) এবং নতুন মাইগ্রেশন বাকি থাকলে সতর্ক করে। `git pull` **করে না** (সব স্টাফের হাতে কোড বদলানোর ক্ষমতা থাকা ঠিক নয়, আর রিপো প্রাইভেট হলে সার্ভারে প্রমাণ ছাড়া pull চলে না)। তাই নিয়ম: সার্ভারে `git pull` → অ্যাডমিনে "ক্যাশ রিফ্রেশ"। মাইগ্রেশন ও `composer` এখনো টার্মিনালে।

**লোকালে (নিজের পিসিতে) সতর্কতা:** লোকাল অ্যাডমিনে "ক্যাশ রিফ্রেশ" চাপলে বা `php artisan optimize` দিলে `bootstrap/cache/config.php` তৈরি হয়। ওটা থাকলে **টেস্ট চালালে আসল লোকাল ডেটাবেস মুছে যায়** (১০ ডিসেম্বর ২০২৬-এ এভাবেই `chintor_db` খালি হয়েছিল)। টেস্টের আগে সবসময় `php artisan config:clear` চালান। ডেটাবেস খালি হলে ফেরাতে: `php artisan migrate --seed`, `php artisan chintor:create-super-admin`, `php artisan chintor:import-tutul-books`, `php artisan chintor:import-olympiad`, তারপর অ্যাডমিন → বাল্ক ইম্পোর্টে ভিডিও/বইয়ের JSON।

**মেইনটেন্যান্স মোড:** `php artisan down --secret="maintenance-key"` চালালে দর্শক "503" পেজ দেখে। আপনি `https://chintor.com/maintenance-key` খুললে একটি কুকি বসে এবং সাইট স্বাভাবিক দেখতে পান। `php artisan up` দিলে আবার সবার জন্য খোলে। **ভুলে `up` না দিলে সাইট বন্ধই থাকে।**

**`git pull` ব্যর্থ হলে:**

| বার্তা | মানে | সমাধান |
|---|---|---|
| `Your local changes … would be overwritten` | সার্ভারে কেউ ফাইল হাতে বদলেছে | `git status` দিয়ে দেখুন; দরকারি হলে `git stash`, তারপর `git pull`; লাগবে না হলে `git checkout -- <ফাইল>` |
| `Authentication failed` | টোকেন/ডেপ্লয় কী ঠিক নেই | §১৩ |
| `Not possible to fast-forward` | সার্ভারে আলাদা কমিট আছে | `git log --oneline -5` দেখুন; সাধারণত `git pull --rebase` |
| `fatal: not a git repository` | ভুল ফোল্ডারে আছেন | `cd ~/domains/chintor.com/chintor` |

### ৬. কমান্ড তালিকা — কোনটা কী করে, কখন চালাবেন

সব কমান্ড `~/domains/chintor.com/chintor` থেকে চালাবেন।

| কমান্ড | কী করে | কখন | চালালে কী হয় / ঝুঁকি |
|---|---|---|---|
| `php artisan optimize` | config, route, view, event ক্যাশ বানায় | প্রতিটি আপডেট/`.env` বদলের পর | সাইট দ্রুত হয়। ভুল `.env` ক্যাশ হয়ে যেতে পারে — তাই `.env` ঠিক করে চালান |
| `php artisan optimize:clear` | সব ক্যাশ মুছে | অদ্ভুত আচরণে (পুরনো মান দেখাচ্ছে) | সাময়িক ধীর; নিরাপদ |
| `php artisan config:clear` | শুধু config ক্যাশ মুছে | `.env` বদলেও কাজ না করলে | নিরাপদ |
| `php artisan cache:clear` | অ্যাপ ক্যাশ মুছে (ডেটাবেসের `cache` টেবিল) | ডেটাবেসে সরাসরি সেটিং বদলালে, বা "অ্যাডমিনে বদলালাম কিন্তু সাইটে আসে না" | ওয়েবসাইট সেটিংস আবার ডেটাবেস থেকে পড়ে; নিরাপদ |
| `php artisan view:clear` | কম্পাইল করা Blade মুছে | পেজ পুরনো দেখালে | নিরাপদ |
| `php artisan route:clear` | রাউট ক্যাশ মুছে | নতুন রাউট ৪০৪ দিলে | নিরাপদ |
| `php artisan migrate --force` | নতুন টেবিল/কলাম বসায় | নতুন migration এলে | **ডেটাবেস বদলায়।** আগে ব্যাকআপ নিন। ডেটা মোছে এমন migration থাকলে সাবধান |
| `php artisan migrate:status` | কোন migration চলেছে দেখায় | সন্দেহে | শুধু দেখায়; নিরাপদ |
| `php artisan migrate:rollback --force` | শেষ ব্যাচ ফেরায় | নতুন migration ভুল হলে (বিরল) | **ডেটা হারাতে পারে।** ব্যাকআপ ছাড়া নয় |
| `php artisan migrate:fresh` / `db:wipe` | **সব টেবিল মুছে** | লাইভে **কখনো নয়** | সব ডেটা চলে যায় |
| `php artisan db:seed --force` | রোল-পারমিশন বসায় | প্রথমবার ও নতুন পারমিশন এলে | বারবার নিরাপদ (আপডেট করে) |
| `php artisan chintor:create-super-admin --name=… --phone=… --password=…` | সুপার অ্যাডমিন বানায় | প্রথমবার; আর সুপার অ্যাডমিনের পাসওয়ার্ড হারালে জরুরি উদ্ধারে | একই ফোন নম্বরে আবার চালালে ওই অ্যাকাউন্টের নাম ও পাসওয়ার্ড নতুন মানে বদলে যায় এবং অ্যাকাউন্ট সক্রিয় হয় — পুরনো পাসওয়ার্ড আর কাজ করে না |
| `php artisan chintor:import-olympiad` | অলিম্পিয়াড প্রশ্ন ইমপোর্ট | প্রথমবার ও প্রশ্নের JSON বদলালে | বারবার নিরাপদ |
| `php artisan chintor:import-tutul-books "<ফোল্ডার>"` | টুটুল বই যোগ | ই-বুক ফাইল তোলার পর | `--reset` ছাড়া নিরাপদ |
| `php artisan admin:untranslated` | অ্যাডমিনে যে বাংলা লেখার ইংরেজি এখনো নেই তার তালিকা | অ্যাডমিনে নতুন লেখা যোগ করলে | শুধু দেখায় |
| `php artisan down` / `up` | মেইনটেন্যান্স মোড চালু/বন্ধ | বড় আপডেটে | `down` অবস্থায় দর্শক সাইট দেখে না |
| `php artisan route:list --path=admin` | কোন রাউট আছে দেখায় | ৪০৪/রাউট সন্দেহে | শুধু দেখায় |
| `php artisan about` | PHP/Laravel সংস্করণ, ক্যাশের অবস্থা, ড্রাইভার | যেকোনো সমস্যার প্রথম পদক্ষেপ | শুধু দেখায় |
| `php artisan env` | বর্তমান `APP_ENV` | `production` কিনা দেখতে | শুধু দেখায় |
| `php artisan config:show database` | DB কনফিগ দেখায় (ক্যাশ থেকে) | DB সংযোগ ভুল সন্দেহে | **পাসওয়ার্ডও দেখাতে পারে** — স্ক্রিনশট দেবেন না |
| `php artisan tinker --execute='echo App\Models\User::count();'` | এক লাইনের PHP চালায় | দ্রুত ডেটা দেখতে | `proc_open` বন্ধ থাকায় ইন্টারেক্টিভ `tinker` চলে না; `--execute` মাঝে মাঝে চলে। ডেটা বদলাবেন না |
| `php artisan test` | টেস্ট চালায় | **লাইভ সার্ভারে নয়** | লাইভ ডেটাবেস নষ্ট করতে পারে। শুধু নিজের কম্পিউটারে চালান |
| `git status` / `git log --oneline -5` / `git diff` | সার্ভারের কোড কোন অবস্থায় | `pull`-এর আগে-পরে | শুধু দেখায় |
| `tail -n 100 storage/logs/laravel.log` | শেষ ১০০ লাইন লগ | যেকোনো ত্রুটিতে | শুধু দেখায় |
| `du -sh storage/logs public/uploads storage/app` | ফোল্ডারের আকার | ডিস্ক ভরে যাচ্ছে সন্দেহে | শুধু দেখায় |

### ৭. কাজ করে এমন সময়সূচি (কখন কী)

| সময় | কাজ |
|---|---|
| প্রতিটি আপডেটে | `git pull` → (দরকারমতো `composer`/`migrate`) → `php artisan optimize` → সাইট খুলে দেখা |
| প্রতি সপ্তাহে | ডেটাবেস ব্যাকআপ (§৯); অ্যাডমিনে এরর লগ দেখা |
| প্রতি মাসে | `public/uploads` ও `storage/app/private` ব্যাকআপ; লগ ফাইলের আকার দেখা (বড় হলে খালি করা) |
| বড় বদলের আগে | ডেটাবেস ব্যাকআপ → `down` → কাজ → `up` |
| ক্রন/কিউ | **এখন লাগে না** — কোনো নির্ধারিত কাজ বা কিউ-জব নেই। ভবিষ্যতে লাগলে hPanel → Advanced → Cron Jobs-এ প্রতি মিনিটে: `cd ~/domains/chintor.com/chintor && php artisan schedule:run >> /dev/null 2>&1` |

### ৮. সেটিং ডেটাবেসে থাকে — কেন লোকাল ও লাইভ আলাদা দেখায়

ওয়েবসাইটের **ফিচার সুইচ** (কোর্স/বই/ভিডিও/এরিনা), **হোমপেজ** (হিরো, সেকশনের ক্রম), যোগাযোগ, পেমেন্ট নম্বর, বই, শিক্ষক, পেজ — সবই ডেটাবেসে (`settings` ও অন্য টেবিল)। কোডের সাথে গিটে যায় না। তাই:

- লাইভ ডেটাবেস নতুন হলে সবকিছু ডিফল্টে থাকে (যেমন কোর্স-চালু); লোকালে কোর্স বন্ধ থাকলে সেখানে বইয়ের দোকানের চেহারা দেখায়। **লাইভকে লোকালের মতো করতে অ্যাডমিন থেকে সেই সেটিং দিন** (§৩ ধাপ ১১)।
- ওয়েবসাইটের অংশ বদলালে সাথে সাথে কার্যকর হয়। না হলে `php artisan cache:clear`।
- লোকাল ডেটাবেস লাইভে কপি করা **যাবে না** (লোকালের টেস্ট অর্ডার/গ্রাহক চলে আসবে)।

### ৯. ব্যাকআপ ও পুনরুদ্ধার

**কী কী ব্যাকআপ রাখতে হবে (তিনটিই):**

| জিনিস | কোথায় | কেন |
|---|---|---|
| ডেটাবেস | MySQL | অর্ডার, গ্রাহক, সেটিং, বই, সবকিছু |
| `public/uploads/` | সার্ভারে | অ্যাডমিন থেকে আপলোড করা ছবি (গিটে নেই) |
| `storage/app/private/` | সার্ভারে | কেনা ই-বুকের ফাইল (গিটে নেই) |
| `.env` | সার্ভারে | `APP_KEY` হারালে এনক্রিপ্ট করা ডেটা পড়া যায় না |

**ডেটাবেস ব্যাকআপ:**

```bash
mkdir -p ~/backups
mysqldump -u <db-user> -p <db-name> > ~/backups/chintor-$(date +%F).sql
ls -lh ~/backups
```

(`-p` দিলে পাসওয়ার্ড জিজ্ঞেস করবে।) hPanel → Databases → phpMyAdmin → Export থেকেও নেওয়া যায়। ফাইলটি নিজের কম্পিউটারে/ক্লাউডে নামিয়ে রাখুন — সার্ভারে একা রাখলে সার্ভার গেলে ব্যাকআপও যায়।

**ফাইল ব্যাকআপ:**

```bash
tar -czf ~/backups/files-$(date +%F).tar.gz public/uploads storage/app/private .env
```

**ডেটাবেস পুনরুদ্ধার (বিপজ্জনক — বর্তমান ডেটা মুছে পুরনোটা বসায়):**

```bash
mysql -u <db-user> -p <db-name> < ~/backups/chintor-2026-12-10.sql
php artisan optimize:clear
```

**ফাইল পুনরুদ্ধার:** `tar -xzf ~/backups/files-তারিখ.tar.gz` (প্রজেক্ট ফোল্ডারের ভেতরে থেকে)।

### ১০. রোলব্যাক (আপডেটে সাইট ভেঙে গেলে)

```bash
php artisan down
git log --oneline -5                    # ভালো কমিটটির আইডি দেখুন
git checkout <ভালো-কমিট-আইডি>          # সাময়িক পুরনো কোডে ফেরা (detached HEAD)
composer install --no-dev --optimize-autoloader
php artisan optimize:clear && php artisan optimize
php artisan up
```

- আপডেটে **migration** চলে থাকলে কোড ফেরালেই ডেটাবেস ফেরে না — ব্যাকআপ থেকে ফেরাতে হতে পারে (§৯)। তাই migration-সহ আপডেটের আগে ব্যাকআপ জরুরি।
- ঠিক হলে আবার সর্বশেষে ফিরতে: `git switch main && git pull`।

### ১১. সমস্যা কীভাবে খুঁজে বের করবেন (ডিবাগ করার ধাপ)

**সব সমস্যায় এই ক্রমে যান:**

1. **ব্রাউজারে কী দেখাচ্ছে?** (৫০০ / ৪০৪ / ৪১৯ / ৫০৩ / সাদা পেজ / স্টাইল ছাড়া / অন্য কিছু) — স্ক্রিনশট রাখুন।
2. **লগ দেখুন** — প্রায় সব ত্রুটির কারণ এখানে লেখা থাকে:

   ```bash
   tail -n 80 storage/logs/laravel.log
   ```

   অথবা অ্যাডমিন → **ডেভেলপার → এরর লগ**। শেষ ঘটনা সবচেয়ে নিচে। প্রতিটি এন্ট্রির প্রথম লাইনে ত্রুটির ধরন ও ফাইল-লাইন লেখা (যেমন `SQLSTATE[HY000] [1045] Access denied` = ডেটাবেসের পাসওয়ার্ড ভুল)। লগ খালি হলে অ্যাপ নয়, ওয়েবসার্ভার/PHP-র সমস্যা — hPanel → Websites → Manage-এর **Logs / Error log** দেখুন।
3. **অ্যাপের স্বাস্থ্য:** `php artisan about`, `https://chintor.com/up`।
4. **ক্যাশ সন্দেহ হলে:** `php artisan optimize:clear` তারপর `php artisan optimize`।
5. **আরও বিস্তারিত দরকার হলে** — `.env`-এ **অল্প সময়ের জন্য** `APP_DEBUG=true` দিয়ে `php artisan config:clear` করে পেজ রিলোড করুন; ত্রুটির পুরো বিবরণ ব্রাউজারে আসবে। **কাজ শেষে সাথে সাথে** `APP_DEBUG=false` ও `php artisan optimize` — নইলে গোপন তথ্য ফাঁস হয়।
6. **ডেটাবেস নিয়ে সন্দেহ:** অ্যাডমিন → ডেভেলপার → **ডেটাবেস কনসোল** (শুধু `SELECT`) দিয়ে ডেটা দেখুন; **স্কিমা/ডায়াগ্রাম** দিয়ে টেবিলের গড়ন।
7. **স্টাফের সমস্যা:** ডেভেলপার → **স্টাফ অ্যাক্সেস** থেকে তাঁর প্রোফাইলে ঢুকে একই জিনিস দেখুন।

**লক্ষণ → কারণ → সমাধান:**

| লক্ষণ | সম্ভাব্য কারণ | সমাধান |
|---|---|---|
| পুরো সাইটে **৫০০** | লগে দেখুন: প্রায়ই `.env` ভুল, `APP_KEY` নেই, বা `storage/` লেখা যাচ্ছে না | লগ পড়ুন; `php artisan config:clear`; নিচের অনুমতি-সারণি |
| `No application encryption key has been specified` | `APP_KEY` ফাঁকা | `php artisan key:generate --force` → `php artisan optimize` |
| `SQLSTATE[HY000] [1045] Access denied` | DB ইউজার/পাসওয়ার্ড ভুল | `.env` ঠিক করুন → `php artisan config:clear` |
| `SQLSTATE[HY000] [2002]` Connection refused | `DB_HOST` ভুল | hPanel-এ হোস্ট দেখুন; সাধারণত `localhost` |
| `SQLSTATE[42S02] Base table or view not found` | `migrate` চালানো হয়নি | `php artisan migrate --force` |
| `SQLSTATE[42S22] Unknown column` | নতুন কোডের migration বাকি | `php artisan migrate --force` |
| `Class "…" not found` / `Target class … does not exist` | `composer install` হয়নি বা ক্যাশ পুরনো | `composer install --no-dev --optimize-autoloader`, `php artisan package:discover --ansi`, `php artisan optimize:clear` |
| `Unable to locate file in Vite manifest` / সাইটে **স্টাইল নেই** | `public/build` আপলোড হয়নি বা পুরনো | নিজের কম্পিউটারে `npm run build` → পুরো `public/build` আপলোড; `php artisan view:clear` |
| **৪১৯ Page Expired** (ফর্ম জমা দিলে) | সেশন/কুকি সমস্যা: `APP_URL` ভুল, ডোমেইন বদলেছে, `sessions` টেবিল নেই, পেজ অনেকক্ষণ খোলা ছিল | `APP_URL=https://chintor.com` ঠিক করুন; `php artisan config:clear`; ব্রাউজার কুকি মুছে আবার |
| শুধু হোমপেজ খোলে, বাকি সব **৪০৪** | `.htaccess` নেই / mod_rewrite সমস্যা, বা `public_html` ভুল জায়গায় | `public/.htaccess` আছে কিনা দেখুন; `ls -la ~/domains/chintor.com/public_html` |
| সব URL-এ `/public/` লাগছে | `public_html` symlink হয়নি | §৩ ধাপ ৯ |
| আপলোড করা **ছবি দেখা যায় না** | `public/uploads` লেখা যায় না, `APP_URL` ভুল, বা ক্লাউড স্টোরেজে সমস্যা | অনুমতি দেখুন; অ্যাডমিন → সেটিংস → ছবি স্টোরেজ → সংযোগ পরীক্ষা |
| **ই-বুক খুলছে না** | ফাইল `storage/app/private/ebooks/<বই-আইডি>/`-এ নেই, বা অর্ডারের পেমেন্ট যাচাই হয়নি | `ls storage/app/private/ebooks`; `chintor:import-tutul-books` আবার; অর্ডার যাচাই হয়েছে কিনা |
| `The stream or file "…/laravel.log" could not be opened` | `storage/` লেখার অনুমতি নেই | `chmod -R 775 storage bootstrap/cache` |
| অ্যাডমিনে বদলালাম, সাইটে আসছে না | ক্যাশ | `php artisan cache:clear` |
| বদলানো `.env`-এর মান কাজ করছে না | config ক্যাশ পুরনো | `php artisan config:clear && php artisan config:cache` |
| লগইন করা যাচ্ছে না (স্টাফ) | ভুল পাসওয়ার্ড / অ্যাকাউন্ট নিষ্ক্রিয় / বারবার ভুলে লক | অন্য অ্যাডমিন/ডেভেলপার দিয়ে পাসওয়ার্ড রিসেট বা সক্রিয় করুন |
| গ্রাহক লগইন করতে পারছে না ("অনেকবার ভুল চেষ্টা") | রেট-লিমিট বা ৩-ডিভাইস লক | কিছুক্ষণ পর; অথবা অ্যাডমিন → গ্রাহক থেকে আনলক |
| `Allowed memory size exhausted` | PHP মেমরি কম | hPanel → Advanced → PHP Configuration-এ `memory_limit` বাড়ান |
| `Maximum execution time exceeded` / ৫০৪ | ভারী ইমপোর্ট | কমান্ড SSH-এ চালান, ব্রাউজারে নয় |
| `Call to undefined function … proc_open/exec` | হোস্টিং বন্ধ রেখেছে | ইন্টারেক্টিভ কমান্ডে সব অপশন দিন; `ln -s` হাতে করুন |
| সাইট **৫০৩** | `down` অবস্থায় আছে, বা হোস্টিংয়ের সীমা | `php artisan up`; hPanel-এ রিসোর্স ব্যবহার দেখুন |
| `composer: command not found` | কম্পোজার নেই | `php ~/composer.phar …` বা Hostinger-এ `composer2` চেষ্টা করুন |
| PHP সংস্করণ ভুল (`php -v` ৮.১ বা নিচে) | হোস্টিংয়ে পুরনো PHP | hPanel → Advanced → PHP Configuration → PHP **৮.২+** বাছুন; SSH-এও একই হয়েছে কিনা `php -v` দেখুন |

**ফোল্ডার অনুমতি:** `storage/` ও `bootstrap/cache/` ওয়েব-ইউজারের লেখার যোগ্য হতে হবে।

```bash
chmod -R 775 storage bootstrap/cache
mkdir -p public/uploads && chmod -R 775 public/uploads
chmod 600 .env
```

**লগ ফাইল ফুলে গেলে:** `du -sh storage/logs`। বড় হলে অ্যাডমিন → এরর লগ → **লগ খালি করুন** (পুরনো লগ চিরতরে যায়, তাই আগে ডাউনলোড করে রাখুন), বা `: > storage/logs/laravel.log`।

### ১২. নিরাপত্তা তালিকা (লাইভে যাওয়ার আগে ও পরে)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `.env`-এর অনুমতি `600`; গিটে নেই
- [ ] `CHINTOR_DEV_SQL_WRITES` ফাঁকা
- [ ] অ্যাডমিন পাসওয়ার্ড শক্ত ও ডেমো/টেস্ট স্টাফ অ্যাকাউন্ট মোছা
- [ ] SSH/ডেটাবেসের পাসওয়ার্ড কখনো চ্যাট/স্ক্রিনশটে যায়নি (গেলে বদলে ফেলা)
- [ ] SSL চালু (hPanel → Security → SSL; "Force HTTPS" চালু)
- [ ] ব্যাকআপ নেওয়া আছে ও নিজের কম্পিউটারে কপি আছে
- [ ] `public/` ফোল্ডারে কোনো প্রাইভেট ফাইল (SQL ডাম্প, e-book সোর্স, requirements) নেই
- [ ] GitHub রিপো প্রাইভেট (§১৩) এবং সার্ভার তবুও `git pull` করতে পারছে

### ১৩. গিটহাব রিপো প্রাইভেট করা (সার্ভার যাতে তবুও `pull` করতে পারে)

রিপো প্রাইভেট করলে সার্ভারের `git pull` প্রমাণ ছাড়া ব্যর্থ হবে। তাই **আগে** ডেপ্লয় কী বসান, **তারপর** রিপো প্রাইভেট করুন।

1. সার্ভারে কী বানান:

   ```bash
   ssh-keygen -t ed25519 -C "chintor-server-deploy" -f ~/.ssh/chintor_deploy -N ""
   cat ~/.ssh/chintor_deploy.pub
   ```

2. GitHub → রিপো → **Settings → Deploy keys → Add deploy key**: এই পাবলিক কী পেস্ট করুন (**"Allow write access" টিক দেবেন না** — শুধু পড়ার অনুমতি যথেষ্ট ও নিরাপদ)।
3. সার্ভারে SSH কনফিগ:

   ```bash
   printf 'Host github.com\n  IdentityFile ~/.ssh/chintor_deploy\n  IdentitiesOnly yes\n' >> ~/.ssh/config
   chmod 600 ~/.ssh/config
   ssh -T git@github.com
   ```

   ("successfully authenticated" দেখাবে।)
4. রিমোট বদলান ও পরীক্ষা করুন:

   ```bash
   git remote set-url origin git@github.com:Md-Nur-A-Alam/chintor.git
   git pull
   ```

5. এরপর GitHub → Settings → General → **Danger Zone → Change visibility → Private**।

**পরিণাম:** রিপো প্রাইভেট হলে কোড আর সবাই দেখতে পাবে না; ডেপ্লয় কী ছাড়া কেউ ক্লোন করতে পারবে না। কী হারালে/ফাঁস হলে GitHub-এ ওই কী মুছে নতুন বানান।

### ১৪. প্রতিদিনের ছোট চিট-শিট

```bash
# ঢোকা
ssh -p 65002 <ssh-user>@<server-ip>
cd ~/domains/chintor.com/chintor

# আপডেট (সবচেয়ে সাধারণ)
git pull && php artisan optimize

# নতুন migration থাকলে
php artisan migrate --force && php artisan optimize

# কিছু ভাঙলে আগে এটা
tail -n 80 storage/logs/laravel.log
php artisan optimize:clear && php artisan optimize

# ব্যাকআপ
mysqldump -u <db-user> -p <db-name> > ~/backups/chintor-$(date +%F).sql
```

**সোনালি নিয়ম:** (১) লাইভে সরাসরি ফাইল সম্পাদনা নয় — নিজের কম্পিউটারে বদলে গিট দিয়ে পাঠান। (২) `migrate` ও ডেটাবেস বদলের আগে ব্যাকআপ। (৩) `.env` বদলালে `optimize`। (৪) `APP_DEBUG=true` কখনো রেখে যাবেন না। (৫) সমস্যায় আগে **লগ** পড়ুন, অনুমান নয়।
<!-- hostinger-guide:end -->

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
| `app/Support` | `Localization` (ভাষা ও বাংলা অঙ্ক), `Money`, `PhoneNumber`, `Districts`/`Upazilas`, `AdminNavigation` (অ্যাডমিন মেনু), `OlympiadConcepts` (৬৫টি টপিক), `OlympiadGuide`, `OlympiadQuestionSearch`, `OlympiadSolutions`, `OlympiadAnimations` (অ্যানিমেটেড সমাধান), `OlympiadAnalysis`। |
| `app/Console/Commands` | `chintor:import-olympiad`, `chintor:import-tutul-books`, `chintor:create-super-admin`। |
| `app/Services/Media/MediaUsage.php` | মিডিয়া থেকে ছবি মুছলে ওই ছবির ঠিকানা যেসব টেবিলে (QR, কভার, প্রোফাইল ছবি…) বসানো আছে সেখান থেকেও সরায়। |
| `app/Services/BulkImport` | ভিডিও, প্রশ্ন ও বইয়ের JSON/Excel ইম্পোর্ট (`BulkImportRunner` + প্রতিটির `*Importer`)। |
| `app/Services/BookFileLibrary.php`, `CouponChecker.php` | বইয়ের ফাইল লাইব্রেরি; কুপন যাচাই ও ছাড় হিসাব। |
| `app/Http/Controllers/Admin/ProfileController.php` | স্টাফের নিজের প্রোফাইল (আগে শুধু-দেখা কার্ড, "এডিট" চাপলে ছবি, নাম, ইমেইল, পাসওয়ার্ড; লগইন নম্বর লক)। গ্রাহকেরটা `Site/Account/ProfileController`। |
| `app/Http/Controllers/Site/Account/PasswordResetRequestController.php` | "পাসওয়ার্ড ভুলে গেছেন?" অনুরোধ (স্টাফ ও গ্রাহক): সুপার অ্যাডমিন/ডেভেলপার বা অর্ডার-স্টাফকে নোটিফিকেশন; রিসেট করেন তাঁরাই। |
| `resources/views/components/site/auth-slider.blade.php` | লগইন ও সাইন আপ এক কার্ডে — স্টাফ ও গ্রাহক দুজনেরই একমাত্র লগইন পেজ (ল্যাপটপে স্লাইডিং প্যানেল, মোবাইলে ট্যাব)। অ্যাডমিনে আলাদা লগইন নেই; `/admin/login` শুধু এখানে পাঠায়। |
| `app/Http/Controllers/Admin/CacheController.php` | হেডারের "ক্যাশ রিফ্রেশ" বাটন (`optimize:clear` + `optimize`)। `git pull` করে না। |
| `app/Http/Controllers/Admin/MediaController.php` | মিডিয়া পেজ: ছবি + প্রোফাইল ছবি + বইয়ের ফাইল এক তালিকায়, ধরন অনুযায়ী গোনা ও ফিল্টার (ছবি, PDF, HTML)। |
| `resources/views/components/layouts/admin.blade.php` | অ্যাডমিন লেআউট: ছোট-বড় হওয়া সাইডবার (প্রস্থ ১৬rem / ৪.৫rem রেল, পছন্দ `localStorage`-এ), হেডার, প্রোফাইল বক্স। |
| `resources/views/components/avatar.blade.php` | প্রোফাইল ছবি, না থাকলে নামের প্রথম অক্ষর ব্র্যান্ড রঙে। স্টাফ ও গ্রাহক দুই জায়গায় একই। |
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
| `olympiad-animations/{কোড}.json` | একটি প্রশ্নের অ্যানিমেটেড সমাধান: উত্তর, ইঙ্গিত, মূল ভাবনা, চিত্রের দৃশ্য (`scene`: আকৃতি ও ধাপ)। পোস্টার: `public/images/olympiad/posters/{কোড}.png`। | `App\Support\OlympiadAnimations` → `/math-olympiad/solutions/{কোড}` (`resources/js/olympiad-scene.js`)। |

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
