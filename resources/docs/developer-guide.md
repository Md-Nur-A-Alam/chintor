# Chintor — Developer Guide

Read this before changing code. Product decisions live in `public/assets/requirements/chintor-website-requirements.md` (the SRS); this guide covers *how* the code is organised.

## 1. Stack

| Layer | Choice |
|---|---|
| Backend | Laravel 12, PHP 8.2 |
| Frontend | Blade + Tailwind CSS 4 + Alpine.js 3 (no SPA) |
| Database | MySQL/MariaDB in production, SQLite in tests |
| Tests | Pest 3 (`php artisan test --compact`) |
| Formatting | Laravel Pint (`vendor/bin/pint --dirty`) |
| Hosting | Hostinger shared hosting + Cloudflare |

## 2. Folder map

The complete map — every folder, the JSON data files, images, fonts, HTML research files and private storage — is in **প্রজেক্ট কাঠামো** at the end of this guide (`resources/docs/project-structure.md`, also copied into `README.md`). The short version:

| Path | What lives there |
|---|---|
| `app/Http/Controllers/Site` | Public website (thin controllers) |
| `app/Http/Controllers/Admin` | Admin, manager and sales panels |
| `app/Http/Controllers/Admin/Developer` | Developer tools |
| `app/Http/Requests/Admin/Save*Request.php` | Validation **and** `attributesForModel()` mapping |
| `app/Services` | Business rules: `LeadCapture`, `EnrollmentRequests`, `OrderPlacement`, `PaymentVerification`, `StaffNotifier`, `SiteSettings`, `Media/*` |
| `app/Support` | Small helpers: `Localization`, `Money`, `PhoneNumber`, `YouTube`, `TranslatableInput`, `AdminNavigation`, `DatabaseSchema`, `LogReader`, `SqlStatements` |
| `app/Enums` | Statuses with `label()` (Bangla) and `tone()` (badge colour) |
| `app/Models/Concerns` | `HasTranslations`, `HasReference`, `Publishable` |
| `resources/views/site` | Public pages; components in `components/site` |
| `resources/views/admin` | Admin pages; components in `components/admin` |
| `resources/views/components/form` | Form inputs shared by admin and public forms |
| `resources/docs` | This guide and the role guides shown in the admin panel |
| `lang/bn`, `lang/en` | Website text (`site.php`) and validation messages |

## 3. Conventions

- **No hard-coded catalog text.** Programs, courses, prices, pages and contact details come from the database.
- **Translatable columns** are JSON `{"bn": "…", "en": "…"}`. Read them with `$model->translate('title')`; write them with `TranslatableInput::text()` / `::lines()`.
- **Money** is whole taka (`int`). Display it with `Money::taka($amount)`.
- **Phones** are stored in E.164 (`+8801…`). Normalise them with `PhoneNumber::normalize()`.
- **Statuses** are enums; never compare raw strings in views.
- **Public URLs:** Bangla has no prefix and English uses `/en`. Always build links with `Localization::route('name', [...])`.
- **Business logic lives in services**, not controllers or views. Controllers validate, call a service, then redirect.
- Every page must work in **light and dark** themes. Use semantic colour tokens (`bg-surface`, `text-ink`, `text-accent-ink`…), never raw hex.

## 4. Adding an admin CRUD module (template)

1. Migration + model (with `casts()`, `$fillable`, relations) + factory.
2. `app/Http/Requests/Admin/SaveThingRequest.php`: `authorize()` checks a permission, `rules()`, and `attributesForModel()`.
3. Controller with `index`, `create`, `store`, `edit`, `update`, `destroy`. Look at `PageController` for the shortest example.
4. Views `admin/things/index.blade.php` (uses `x-admin.table`) and `form.blade.php` (uses `x-card` + `x-form.*`).
5. Add routes inside the right `can:` group in `routes/web.php`.
6. Add a menu entry in `App\Support\AdminNavigation::SECTIONS`.
7. Add the permission to `PermissionSeeder` if it is new, then run `php artisan db:seed --class=PermissionSeeder`.
8. Add the page to `tests/Feature/PagesRenderTest.php` and write flow tests.

## 5. Roles and permissions

- Roles are seeded by `RoleSeeder`, and permissions (with the roles that hold them) by `PermissionSeeder`.
- `super_admin` and `developer` pass every check (`Gate::before` in `AppServiceProvider`).
- Check permissions with `$user->can('leads.assign')`, `@can`, or the route middleware `can:…`.
- Leads: `Lead::visibleTo($user)` returns all leads for `leads.view_all` holders, otherwise only the user's own.

## 6. Notifications

- All in-app alerts are `App\Notifications\StaffAlert` (database channel).
- Send them through `StaffNotifier` (for example `newLead()`, `paymentSubmitted()`). Recipients are chosen by permission, so new roles receive the right alerts automatically.
- To add an event, add a method to `StaffNotifier` and call it from the service where the event happens.
- The header bell polls `admin.notifications.summary` every 60 seconds.

## 7. Payments (semi-automated)

1. A customer or staff member records a `Payment` (`pending`) with its method and TrxID.
2. `PaymentVerification::verify()` marks it `verified`. Orders are confirmed and their stock reduced; enrollments are activated, a seat is taken, and the lead is marked enrolled.
3. Online gateways come later: add a provider and set `provider`/`gateway_payload` on `payments`.

## 8. Media storage

- `MediaStorage` picks the provider (driver `auto` tries R2, then ImgBB, then local `public/uploads`).
- Credentials are stored encrypted in `settings.secrets` and are never cached.
- In `auto` mode a failed cloud upload falls back to local storage, and the reason is shown to staff.
- ImgBB: `"You have been forbidden to use this website"` (HTTP 403) means ImgBB blocked the network or IP. It is not caused by the key. Try another connection or the live server.

## 9. Developer tools (`/admin/developer`)

| Tool | Notes |
|---|---|
| Database console | Statements are split on `;`. Writes need write mode, your password, and `CHINTOR_DEV_SQL_WRITES=true` (off by default in production). Every statement is logged in `developer_query_logs`. |
| ER diagram | Built live from the schema (`DatabaseSchema::mermaid()`) and rendered with Mermaid 11.4.1 from jsDelivr, on that page only. |
| Error log | Tail of `storage/logs/*.log`, parsed by `LogReader`. |
| Staff access | Profile switch is limited to the `developer` role (checked with `isDeveloper()`, so super admins cannot switch even though `Gate::before` lets them through elsewhere). It stores your id in the session (`impersonator_id`). Password reset generates a one-time password and notifies the user. |

## 9a. Homepage builder and campaigns

- `App\Services\HomePageContent` stores the hero, stats and section list as JSON in `settings` (key `homepage`) and caches it. Empty texts fall back to `lang/{locale}/site.php` (`site.home.*`).
- `site/home.blade.php` renders the hero, then `@include("site.home.{key}")` for each visible section in order. To add a section: add its key to `HomePageContent::SECTIONS`, add `site.home.sections.{key}.title` translations, create `resources/views/site/home/{key}.blade.php` (render nothing when there is no content), and load its data in `HomeController` only when the section is visible.
- `Campaign::running()` = active and inside `starts_at`/`ends_at`. The hero uses running campaigns with `show_in_hero` and an image; the announcement bar uses the first one with `show_in_bar` (view composer in `AppServiceProvider`, cached for 5 minutes, cleared on save).
- Admin-entered links go through `Localization::path()`, which adds the locale prefix to on-site paths.
- The app timezone is `Asia/Dhaka`.
- `homepage.manage` is held by Marketing (plus admins and developers).

### Motion

- Opening animation: `.animate-rise` / `.animate-pop` with `style="--delay: N"` (100 ms steps), `.animate-float`, `.animate-aurora` (CSS in `resources/css/app.css`).
- Scroll reveal: add `data-reveal` (or wrap in `<x-reveal :index="$loop->index">`). Content is hidden only after `resources/js/motion.js` adds `html.motion`, and items already on screen are shown at once. Do not put `data-reveal` on an element that has its own `transition` utility (utilities override the reveal transition); wrap it instead.
- Count-up: `data-count-to`, `data-count-decimals`, `data-count-grouping`, `data-count-bangla` (see `site/home/stats.blade.php`).
- Lanes: `<x-marquee :reverse="true" :duration="60">`. Content must be wider than the screen to loop without a gap, so repeat short lists (repeats get `aria-hidden` and `tabindex="-1"`).
- Everything respects `prefers-reduced-motion`.

## 9b. Hero banner, learning videos and Exam Arena

- Hero: `HomeController::heroBanner()` picks a running campaign with `banner_url` first, then the homepage `hero.layout = banner`; otherwise the split hero (`site/home/hero.blade.php`). Overlay CSS comes from `App\Support\HeroBanner` (sizes and alignments are constants there).
- `learning_topics` is a two-level tree (subject → topic) shared by `learning_videos` and `questions`. Public filters use slugs.
- `App\Services\ExamArena` starts sittings (`startExam`, `startPractice`) and grades them (`submit`). Limits live in `config('chintor.arena')`. Attempts are addressed by ULID; answers are `{question_id: option_index}`.
- An attempt with a phone creates a lead through `LeadCapture` (`LeadType::ExamArena`).
- Permission: `learning.manage`.

## 9c. Book shop mode, e-books and the Math Olympiad guide

- `App\Services\SiteFeatures` stores on/off switches (`courses`, `books`, `videos`, `arena`) in `settings`; a missing key counts as on. Routes use the `feature:<name>` middleware (404 when off); views get `$siteFeatures`; `HomePageContent` hides sections and drops hero buttons into switched-off paths, and with courses off (books on) uses the `site.home.book_shop.*` wording and puts books and the olympiad guide first; with courses and books both off it is a guide-only site (`site.home.guide.*` wording, olympiad first, selling-only sections hidden).
- Books: `BookFormat` (print / ebook) per order line (`order_items.format`). `Book::availableFormats()`, `priceFor()`, `availableStock()` (a bundle's stock is its scarcest volume) and `ebookVolumes()`. Bundles use `book_bundle_items`. E-book files live on the `local` disk (`storage/app/private/ebooks/<id>/`) and are served by `EbookController` only for verified orders that bought them, with `private, no-store`.
- `php artisan chintor:import-tutul-books "<Final books folder>"` adds the four volumes and the set (idempotent; `--reset` rewrites prices and texts).
- Olympiad animated solutions: one JSON per question in `database/data/olympiad-animations/{code}.json` (answer number, answer text, hint, key idea, trick, check, topic/tier labels, poster frames, and a `scene` = views of SVG shapes + cumulative steps). `App\Support\OlympiadAnimations` reads them (also through twins); route `olympiad.solutions.show` (`/math-olympiad/solutions/{code}`, 404 without a file) renders `site/olympiad/solution.blade.php`; the Vite entry `resources/js/olympiad-scene.js` (+ `resources/css/olympiad-scene.css`) draws and animates the scene (points that move are tweened, class switches half-way, views cross-fade), runs the answer check and reads steps aloud with the browser's Bangla voice (hidden when the device has none; `#anyvoice` in the URL allows any voice for testing). The poster `public/images/olympiad/posters/{code}.png` is the og:image. A test checks every file's answer against the written solution. The poster/post tooling (poster template, PNG export, Facebook posts sheet, safe-question selection) lives outside the repo; its brief is in `storage/app/olympiad-pilot/README.md` on the owner's PC.
- Olympiad: `olympiad_questions` + `olympiad_question_concepts`, imported by `php artisan chintor:import-olympiad` from `database/data/bdmo-questions.json`. `App\Support\OlympiadConcepts` (65 concepts, 6 areas, area → book volume) is generated from `bdmo-db/tools/concepts.py`. `App\Support\OlympiadAnalysis` renders `resources/docs/olympiad/bdmo-analysis.md`.

## 9d. Customers, profiles, media and settings added in December 2026

- **Profiles.** Staff edit their own profile at `/admin/profile` (`Admin\ProfileController`), customers at the account page (`Site\Account\ProfileController`). The **sign-in phone is never editable** by the user: the request classes do not accept `phone`, and the staff-only fields (role, designation, office ID, joined date) are shown read-only. `users.avatar_url` holds the picture (uploaded through `MediaStorage` with collection `avatars`); `<x-avatar>` draws the picture or, without one, the first letter of the name on a solid brand circle. The staff profile box sits at the bottom of the sidebar, and the header shows the same avatar.
- **Admin sidebar.** In `components/layouts/admin.blade.php`. Open width is `16rem`, the icon rail is `4.5rem`; the grid column is set with an inline `gridTemplateColumns` bound by Alpine (Tailwind arbitrary `lg:grid-cols-[...]` classes were not used for the toggle because two competing classes made the rail keep the wide column). A round arrow on the sidebar edge toggles it; the choice is kept in `localStorage` (`adminSidebarCollapsed`). On phones the sidebar is a drawer.
- **Media page** (`/admin/media`). One list of everything uploaded: `media` rows (images, collection `avatars` for profile pictures) plus `book_files`. The top row has the upload card and clickable stat squares (all, images with WebP/JPG/PNG/GIF split, PDF, HTML e-book, YouTube links in use); the filter tabs are all / images / profile pictures / PDF / HTML / book files. To add a type (for example question files): add a case to `MediaController::entries()` and a tab. Deleting an image calls `MediaUsage::clear()`, which sets every `*_url` column equal to that URL to `null` (and removes it from `books.sample_pages`). ImgBB cannot delete remotely; the success message shows the stored `delete_url` so staff can remove it by hand.
- **Cache button.** `Admin\CacheController` runs `optimize:clear`, `optimize` and `opcache_reset()`, then reports pending migrations (it never migrates). It deliberately does **not** run `git pull`: not every staff member should be able to change code on the server, and a private repository needs credentials on the server anyway.
- **Share card (link preview).** Settings → Analytics & SEO stores `share_description_bn/en` and `share_image_url` inside the `analytics` setting. `components/layouts/app.blade.php` uses them for pages that do not pass their own description or image; empty values fall back to `site.meta_description` and the logo. Books, courses and pages keep their own descriptions. WhatsApp and Facebook cache cards, so a changed card may take time to show (add `?v=2` to the link to force a fresh one).
- **Book files, reviews, coupons.** `book_files` is the library behind book covers, PDFs, HTML readers, sample pages and the preview PDF (`BookFileLibrary`, `BookFileController`). `book_reviews` holds customer reviews with a staff reply; a customer can review a book once. `coupons` / `coupon_redemptions` are checked by `CouponChecker` at checkout (percent or fixed, caps, date window, per-phone limit, selected books, "not with sale price").
- **Bulk import.** `/admin/bulk-import/{videos|questions|books}` accepts `.xlsx`, `.csv` or `.json` (max 2 MB). A video row names its subject and topic exactly as on the "বিষয় ও টপিক" page, so create those first. A book whose slug already exists is skipped as a duplicate. Sample files can be downloaded from the same page.

- **Profile page (read first, edit on demand).** `admin/profile/edit.blade.php` is one Alpine component: an identity card (details on the left, portrait on the right) and, behind the "Edit profile" button (`editing`), the name/email/birth-date form and the password card. The portrait menu (preview / upload / remove) only changes local state (`photo`, `removeFlag`, `changed`) and shows a Save / Cancel strip; saving submits the same form to `admin.profile.update`. It opens in edit mode when validation fails. The file input is hidden (`sr-only`), the menu opens it with `$refs.file.click()`.
- **One sign-in page for everyone.** Staff and customers both sign in at `/login` (`Site\Account\LoginController`: staff credentials open `/admin`, customer credentials open the account). There is **no admin login page**: `GET /admin/login` (route `admin.login`) only redirects to `/login` so old bookmarks work, and `bootstrap/app.php` sends signed-out visitors of `/admin/*` to `/login` too. Signing out of the panel (`Admin\Auth\LoginController::destroy`) goes to the homepage. Deactivated staff are signed out by `EnsureActiveStaff` and sent to `/login`.
- **Password reset request.** `Site\Account\PasswordResetRequestController` (POST `/forgot-password`, route `account.password.email`, throttled by `public-forms`, form on the forgot-password page). The answer never reveals whether the phone has an account. For a staff phone `StaffNotifier::passwordResetRequested()` notifies every super admin and developer (they reset from Developer → Staff access); for a customer phone it notifies the staff who can `orders.manage` (they reset from the customer's page). At most one notification per account per 10 minutes (`Cache::add`). There is no email or SMS reset on purpose; SMS OTP is planned.
- **Sign-in screen.** `components/site/auth-slider.blade.php` renders both the log-in and the sign-up form; `site/account/auth/login.blade.php` and `register.blade.php` only pass `mode`. On `md` and up a gradient panel slides over the unused form (`transform` only, off under reduced motion); below `md` it is two tabs. Errors and old input are shown only on the form that was submitted (`x-form.password` takes an `id` and an `errorBag`; the idle form uses the empty bag `none`). Alpine updates the URL with `history.replaceState`.
- **Book preview videos.** `books.preview_videos` holds the YouTube links as typed (one per line in the admin form, validated with `App\Support\YouTube::isValid`, max 5). `Book::previewVideoIds()` returns the IDs. In `site/books/show.blade.php` the gallery slides are arrays (`type` image or video); videos come after the cover, show the YouTube thumbnail with a play icon and load the `youtube-nocookie` iframe only after a click. Only the link format is checked, not whether the video still exists.

## 9e. Local development pitfalls

- **Never run the tests while a config cache exists.** `php artisan optimize` (also the admin "ক্যাশ রিফ্রেশ" button on a local site) writes `bootstrap/cache/config.php`. With it present, the test run ignores `phpunit.xml` and uses the real `.env` database, and `RefreshDatabase` then wipes it (this happened on 10 Dec 2026). Run `php artisan config:clear` first, or `php artisan optimize:clear`. Check with `ls bootstrap/cache` (only `packages.php` and `services.php` should be there).
- After a wipe, rebuild locally with `php artisan migrate --seed`, `php artisan chintor:create-super-admin`, `php artisan chintor:import-tutul-books`, `php artisan chintor:import-olympiad`, then the JSON imports. Keep an export of the live database as a backup.
- Tailwind classes that are new to a page need `npm run build`; `public/build` is not in git, so upload it to the server after changing CSS or classes.

## 10. Useful commands

```bash
php artisan migrate                      # apply migrations
php artisan db:seed                      # roles + permissions
php artisan chintor:create-super-admin   # first admin (prompts for details)
php artisan test --compact               # all tests
vendor/bin/pint --dirty                  # format changed PHP files
npm run build                            # production assets
```

## 11. Deployment (Hostinger)

The full step-by-step guide — first-time setup, every `.env` key, the update routine, command reference with consequences, backups, rollback, troubleshooting and a debugging flow — is the **"Hostinger-এ চালানো — ডেভেলপার গাইড"** section of the repository `README.md` (in Bangla). Keep that section as the single source of truth; do not copy it here.

Short version of an update: `git pull` → (`composer install --no-dev --optimize-autoloader` if composer files changed) → (`php artisan migrate --force` if there are new migrations) → press **ক্যাশ রিফ্রেশ** in the admin header (or run `php artisan optimize:clear && php artisan optimize`). Upload a fresh `public/build` whenever CSS/JS or Tailwind classes changed. Keep `APP_DEBUG=false` and `CHINTOR_DEV_SQL_WRITES` unset in production.
