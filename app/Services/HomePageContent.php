<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\HeroBanner;
use App\Support\Localization;
use Illuminate\Support\Facades\Cache;

/**
 * The editable homepage (admin → Website → Homepage), stored as one JSON
 * row in `settings` under the "homepage" key.
 *
 *   hero      eyebrow/title/subtitle ({bn, en}), optional rotating words
 *             under the title, up to 3 buttons, an optional explainer video,
 *             the policy trust chips, and the layout: "split" (text beside
 *             a visual) or "banner" (text over a full-width background
 *             image, see App\Support\HeroBanner).
 *   stats     up to 4 impact numbers ("1200+" / "students taught"). Empty
 *             until staff enter real figures, so nothing is ever invented.
 *   sections  every homepage section in display order, each with a visible
 *             flag and optional title/subtitle overrides.
 *
 * Empty texts fall back to the built-in wording in lang/{locale}/site.php,
 * so a fresh install shows a complete homepage.
 *
 * Switched-off website parts (App\Services\SiteFeatures) hide their
 * sections and hero buttons. With course selling off the page becomes a
 * book shop: book-shop hero wording, and the books and Math Olympiad
 * guide sections move to the top. With books off as well it becomes a
 * Math Olympiad guide site (see isGuideOnly()).
 */
class HomePageContent
{
    public const SettingKey = 'homepage';

    public const MAX_BUTTONS = 3;

    public const MAX_STATS = 4;

    /**
     * <x-button> variants offered for hero buttons.
     */
    public const ButtonStyles = ['primary' => 'মূল (কোরাল)', 'brand' => 'ব্র্যান্ড (টিল)', 'secondary' => 'সাধারণ (সাদা)'];

    /**
     * Section key => admin label, in the default display order.
     *
     * @var array<string, string>
     */
    public const SECTIONS = [
        'highlights' => 'চলমান হাইলাইট স্ট্রিপ (দুই লেনে চলমান)',
        'stats' => 'পরিসংখ্যান (কতজনকে সেবা দিয়েছি)',
        'campaigns' => 'চলমান ক্যাম্পেইন ও ইভেন্ট',
        'programs' => 'প্রোগ্রাম',
        'courses' => 'জনপ্রিয় কোর্স',
        'olympiad' => 'ম্যাথ অলিম্পিয়াড গাইড',
        'videos' => 'ফ্রি শেখার ভিডিও (ফিচার্ড)',
        'steps' => 'কীভাবে শুরু করবেন',
        'why' => 'কেন চিন্তর (রিফান্ড গ্যারান্টিসহ)',
        'arena' => 'এক্সাম এরিনা',
        'teachers' => 'শিক্ষক',
        'parent_reviews' => 'অভিভাবকদের রিভিউ',
        'student_reviews' => 'শিক্ষার্থীদের রিভিউ',
        'books' => 'বই',
        'track_order' => 'অর্ডার ট্র্যাকিং (অর্ডার নম্বর দিয়ে)',
        'community' => 'সোশ্যাল মিডিয়া কমিউনিটি',
        'faq' => 'সাধারণ জিজ্ঞাসা',
        'cta' => 'কল ব্যাক ফর্ম',
    ];

    /**
     * Sections that only make sense while courses are sold, and the
     * features other sections depend on.
     *
     * @var array<string, string>
     */
    private const SECTION_FEATURES = [
        'programs' => 'courses',
        'courses' => 'courses',
        'steps' => 'courses',
        'why' => 'courses',
        'teachers' => 'courses',
        'books' => 'books',
        'track_order' => 'books',
        'videos' => 'videos',
        'arena' => 'arena',
    ];

    /**
     * Shown first, in this order, when the site is a book shop.
     */
    private const BOOK_SHOP_LEAD_SECTIONS = ['books', 'olympiad'];

    /**
     * Shown first when neither courses nor books are sold.
     */
    private const GUIDE_LEAD_SECTIONS = ['olympiad'];

    /**
     * Sections whose wording or content only fits a site that sells courses or books.
     */
    private const SELLING_ONLY_SECTIONS = ['highlights', 'cta'];

    private const CACHE_KEY = 'settings.homepage';

    public function __construct(private readonly SiteFeatures $features) {}

    /**
     * Course selling is off: the site presents itself as a book shop.
     */
    public function isBookShop(): bool
    {
        return ! $this->features->enabled('courses') && $this->features->enabled('books');
    }

    /**
     * Neither courses nor books are sold: the site is the Math Olympiad guide.
     */
    public function isGuideOnly(): bool
    {
        return ! $this->features->enabled('courses') && ! $this->features->enabled('books');
    }

    /**
     * Stored content merged over the defaults.
     *
     * @return array{hero: array<string, mixed>, stats: list<array{value: string, label: array<string, ?string>}>, sections: list<array{key: string, visible: bool, title: ?array<string, ?string>, subtitle: ?array<string, ?string>}>}
     */
    public function all(): array
    {
        $stored = Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => Setting::firstWhere('key', self::SettingKey)?->value ?? [],
        );

        $defaults = $this->defaults();

        return [
            'hero' => [...$defaults['hero'], ...array_intersect_key($stored['hero'] ?? [], $defaults['hero'])],
            'stats' => $stored['stats'] ?? $defaults['stats'],
            'sections' => $this->mergeSections($stored['sections'] ?? []),
        ];
    }

    /**
     * @param  array{hero: array<string, mixed>, stats: list<array<string, mixed>>, sections: list<array<string, mixed>>}  $content
     */
    public function update(array $content, ?int $updatedBy = null): void
    {
        Setting::updateOrCreate(
            ['key' => self::SettingKey],
            ['value' => $content, 'updated_by' => $updatedBy],
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The hero, ready for the current locale.
     *
     * "banner" is set when the hero uses a full-width background banner.
     *
     * @return array{eyebrow: string, title: string, rotating_words: list<string>, subtitle: string, buttons: list<array{label: string, url: string, style: string}>, video_url: ?string, show_trust_chips: bool, banner: ?array{desktop: ?string, mobile: ?string, align: string, overlay: int}}
     */
    public function hero(): array
    {
        $hero = $this->all()['hero'];
        $words = $hero['rotating_words'] ?? [];
        $wording = match (true) {
            $this->isBookShop() => 'site.home.book_shop',
            $this->isGuideOnly() => 'site.home.guide',
            default => 'site.home',
        };

        // Buttons into switched-off parts are dropped; with none left, the mode's defaults show.
        $buttons = array_values(array_filter(
            $hero['buttons'],
            fn (array $button): bool => $this->features->linkIsAvailable($button['url'] ?? ''),
        ));

        if ($buttons === []) {
            $buttons = $this->defaultButtons();
        }

        return [
            'eyebrow' => $this->text($hero['eyebrow'], "{$wording}.eyebrow"),
            'title' => $this->text($hero['title'], "{$wording}.headline"),
            'rotating_words' => array_values(($words[app()->getLocale()] ?? []) ?: ($words[Localization::defaultLocale()] ?? [])),
            'subtitle' => $this->text($hero['subtitle'], "{$wording}.subheadline"),
            'buttons' => array_map(fn (array $button): array => [
                'label' => $this->text($button['label'] ?? null, ''),
                'url' => Localization::path($button['url']),
                'style' => $button['style'] ?? 'primary',
            ], $buttons),
            'video_url' => $hero['video_url'],
            'show_trust_chips' => (bool) $hero['show_trust_chips'],
            'banner' => $hero['layout'] === 'banner' && $hero['banner_url']
                ? HeroBanner::settings($hero['banner_url'], $hero['banner_mobile_url'], $hero['banner_align'], (int) $hero['banner_overlay'])
                : null,
        ];
    }

    /**
     * Impact numbers that have both a value and a label. "count" splits a
     * value such as "1,200+" into prefix / number / suffix so the website
     * can count the number up; it is null for values with no number.
     *
     * @return list<array{value: string, label: string, count: ?array{prefix: string, number: float, display: string, decimals: int, grouping: bool, suffix: string}}>
     */
    public function stats(): array
    {
        $stats = [];

        foreach ($this->all()['stats'] as $stat) {
            $label = $this->text($stat['label'] ?? null, '');
            $value = trim((string) ($stat['value'] ?? ''));

            if ($value !== '' && $label !== '') {
                $stats[] = ['value' => Localization::digits($value), 'label' => $label, 'count' => $this->countParts($value)];
            }
        }

        return $stats;
    }

    /**
     * @return array{prefix: string, number: float, display: string, decimals: int, grouping: bool, suffix: string}|null
     */
    private function countParts(string $value): ?array
    {
        if (! preg_match('/^(\D*?)(\d[\d,]*(?:\.\d+)?)(.*)$/u', $value, $matches)) {
            return null;
        }

        $number = $matches[2];
        $fraction = strrchr($number, '.');

        return [
            'prefix' => Localization::digits($matches[1]),
            'number' => (float) str_replace(',', '', $number),
            'display' => Localization::digits($number),
            'decimals' => $fraction === false ? 0 : strlen($fraction) - 1,
            'grouping' => str_contains($number, ','),
            'suffix' => Localization::digits($matches[3]),
        ];
    }

    /**
     * Visible sections in display order with their headings resolved.
     *
     * @return list<array{key: string, eyebrow: string, title: string, subtitle: ?string}>
     */
    public function visibleSections(): array
    {
        $sections = [];

        foreach ($this->all()['sections'] as $section) {
            $feature = self::SECTION_FEATURES[$section['key']] ?? null;

            if (! $section['visible'] || ($feature !== null && ! $this->features->enabled($feature))) {
                continue;
            }

            if ($this->isGuideOnly() && in_array($section['key'], self::SELLING_ONLY_SECTIONS, true)) {
                continue;
            }

            // The call-back band speaks about courses or books depending on the mode.
            $wordingKey = $section['key'] === 'cta' && $this->isBookShop() ? 'cta_books' : $section['key'];
            $subtitle = $this->text($section['subtitle'], "site.home.sections.{$wordingKey}.subtitle");

            $sections[] = [
                'key' => $section['key'],
                'eyebrow' => $this->text(null, "site.home.sections.{$wordingKey}.eyebrow"),
                'title' => $this->text($section['title'], "site.home.sections.{$wordingKey}.title"),
                'subtitle' => $subtitle === '' ? null : $subtitle,
            ];
        }

        if ($this->isBookShop() || $this->isGuideOnly()) {
            usort($sections, fn (array $first, array $second): int => $this->leadRank($first['key']) <=> $this->leadRank($second['key']));
        }

        return $sections;
    }

    /**
     * Book-shop and guide-only order: the lead sections first, the rest as
     * saved (usort is stable, so equal ranks keep their saved order).
     */
    private function leadRank(string $key): int
    {
        $lead = $this->isBookShop() ? self::BOOK_SHOP_LEAD_SECTIONS : self::GUIDE_LEAD_SECTIONS;
        $position = array_search($key, $lead, true);

        return $position === false ? count($lead) : $position;
    }

    /**
     * Hero buttons when none are saved (or all point into switched-off parts).
     *
     * @return list<array{label: array<string, string>, url: string, style: string}>
     */
    private function defaultButtons(): array
    {
        if ($this->isBookShop()) {
            return [
                ['label' => $this->bothLocales('site.cta.buy_books'), 'url' => '/books', 'style' => 'primary'],
                ['label' => $this->bothLocales('site.nav.olympiad'), 'url' => '/math-olympiad', 'style' => 'secondary'],
            ];
        }

        if ($this->isGuideOnly()) {
            return [
                ['label' => $this->bothLocales('site.nav.olympiad'), 'url' => '/math-olympiad', 'style' => 'primary'],
                ['label' => $this->bothLocales('site.nav.olympiad_questions'), 'url' => '/math-olympiad/questions', 'style' => 'secondary'],
            ];
        }

        return [
            ['label' => $this->bothLocales('site.cta.start_learning'), 'url' => '/start', 'style' => 'primary'],
            ['label' => $this->bothLocales('site.cta.free_assessment'), 'url' => '/start?assessment=1', 'style' => 'secondary'],
        ];
    }

    /**
     * @return array{hero: array{eyebrow: null, title: null, subtitle: null, rotating_words: null, layout: string, banner_url: null, banner_mobile_url: null, banner_align: string, banner_overlay: int, buttons: list<array{label: array<string, string>, url: string, style: string}>, video_url: null, show_trust_chips: bool}, stats: list<never>}
     */
    public function defaults(): array
    {
        return [
            'hero' => [
                'eyebrow' => null,
                'title' => null,
                'subtitle' => null,
                'buttons' => [
                    ['label' => $this->bothLocales('site.cta.start_learning'), 'url' => '/start', 'style' => 'primary'],
                    ['label' => $this->bothLocales('site.cta.free_assessment'), 'url' => '/start?assessment=1', 'style' => 'secondary'],
                ],
                'rotating_words' => null,
                'layout' => 'split',
                'banner_url' => null,
                'banner_mobile_url' => null,
                'banner_align' => 'left',
                'banner_overlay' => HeroBanner::DEFAULT_OVERLAY,
                'video_url' => null,
                'show_trust_chips' => true,
            ],
            'stats' => [],
        ];
    }

    /**
     * Saved section settings in their saved order. A section added in a later
     * release (not in the saved list yet) is inserted, visible, right after
     * the section that precedes it in the default order.
     *
     * @param  list<array<string, mixed>>  $stored
     * @return list<array{key: string, visible: bool, title: ?array<string, ?string>, subtitle: ?array<string, ?string>}>
     */
    private function mergeSections(array $stored): array
    {
        $sections = [];

        foreach ($stored as $section) {
            $key = $section['key'] ?? null;

            if (is_string($key) && array_key_exists($key, self::SECTIONS) && ! isset($sections[$key])) {
                $sections[$key] = [
                    'key' => $key,
                    'visible' => (bool) ($section['visible'] ?? true),
                    'title' => $section['title'] ?? null,
                    'subtitle' => $section['subtitle'] ?? null,
                ];
            }
        }

        $ordered = array_values($sections);
        $previousKey = null;

        foreach (array_keys(self::SECTIONS) as $key) {
            if (! isset($sections[$key])) {
                $position = $previousKey === null ? 0 : array_search($previousKey, array_column($ordered, 'key'), true) + 1;
                array_splice($ordered, $position, 0, [['key' => $key, 'visible' => true, 'title' => null, 'subtitle' => null]]);
            }

            $previousKey = $key;
        }

        return $ordered;
    }

    /**
     * A stored {bn, en} text in the current locale, else Bangla, else the translation default.
     *
     * @param  array<string, ?string>|null  $value
     */
    private function text(?array $value, string $fallbackKey): string
    {
        $locale = app()->getLocale();
        $text = $value[$locale] ?? $value[Localization::defaultLocale()] ?? null;

        if (filled($text)) {
            return $text;
        }

        $translated = $fallbackKey === '' ? null : __($fallbackKey);

        return is_string($translated) && $translated !== $fallbackKey ? $translated : '';
    }

    /**
     * @return array<string, string>
     */
    private function bothLocales(string $key): array
    {
        $texts = [];

        foreach (array_keys(Localization::supportedLocales()) as $locale) {
            $texts[$locale] = __($key, [], $locale);
        }

        return $texts;
    }
}
