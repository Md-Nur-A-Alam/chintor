<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Parts of the public website that can be switched off in admin →
 * Settings → Website sections, without deleting anything.
 *
 *   courses  programs, courses, enrolment, teachers and the "let's learn"
 *            lead wizard / free assessment. Off = the site presents itself
 *            as a book shop (when books are on).
 *   books    the book shop: books, orders, order tracking, e-book library
 *            and the customer order pages. Off (with courses on) = a
 *            course site; off with courses also off = a Math Olympiad
 *            guide site.
 *   videos   the free video library (/learn).
 *   arena    the Exam Arena (/arena).
 *
 * A switched-off part answers 404, and every menu, footer and homepage
 * link to it disappears. Admin screens stay available so staff can keep
 * preparing content.
 */
class SiteFeatures
{
    public const SettingKey = 'features';

    /**
     * Feature => [label, what it covers], shown on the settings page.
     *
     * @var array<string, array{label: string, help: string}>
     */
    public const FEATURES = [
        'courses' => [
            'label' => 'কোর্স বিক্রি',
            'help' => 'প্রোগ্রাম, কোর্স, ভর্তি, শিক্ষক, “চলো একসাথে শিখি” ফর্ম ও ফ্রি অ্যাসেসমেন্ট। বন্ধ থাকলে ওয়েবসাইট বই বিক্রির সাইট হিসেবে দেখাবে।',
        ],
        'books' => [
            'label' => 'বই বিক্রি',
            'help' => 'বইয়ের দোকান, অর্ডার, অর্ডার ট্র্যাকিং, ই-বুক লাইব্রেরি ও হোমপেজের বই সেকশন। কোর্সও বন্ধ থাকলে ওয়েবসাইট শুধু ম্যাথ অলিম্পিয়াড গাইড হিসেবে দেখাবে।',
        ],
        'videos' => [
            'label' => 'ফ্রি শেখার ভিডিও',
            'help' => '/learn পেজ ও হোমপেজের ভিডিও সেকশন।',
        ],
        'arena' => [
            'label' => 'এক্সাম এরিনা',
            'help' => '/arena পেজ ও হোমপেজের এরিনা সেকশন।',
        ],
    ];

    /**
     * On-site paths that belong to each feature, for hiding admin-entered links.
     *
     * @var array<string, list<string>>
     */
    private const PATHS = [
        'courses' => ['/courses', '/programs', '/teachers', '/start', '/enrollments'],
        'books' => ['/books', '/orders', '/track-order'],
        'videos' => ['/learn'],
        'arena' => ['/arena'],
    ];

    private const CACHE_KEY = 'settings.features';

    public function enabled(string $feature): bool
    {
        return $this->all()[$feature] ?? true;
    }

    /**
     * @return array<string, bool>
     */
    public function all(): array
    {
        $stored = Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => Setting::firstWhere('key', self::SettingKey)?->value ?? [],
        );

        $features = [];

        foreach (array_keys(self::FEATURES) as $feature) {
            $features[$feature] = (bool) ($stored[$feature] ?? true);
        }

        return $features;
    }

    /**
     * @param  array<string, bool>  $features
     */
    public function update(array $features, ?int $updatedBy = null): void
    {
        Setting::updateOrCreate(
            ['key' => self::SettingKey],
            ['value' => array_intersect_key($features, self::FEATURES), 'updated_by' => $updatedBy],
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Whether an admin-entered link points into a switched-off part
     * ("/courses/x", "/en/start?assessment=1", or the full URL of one).
     */
    public function linkIsAvailable(string $link): bool
    {
        $path = parse_url($link, PHP_URL_PATH);

        if (! is_string($path)) {
            return true;
        }

        $path = '/'.ltrim((string) preg_replace('#^/(en)(?=/|$)#', '', $path), '/');

        foreach (self::PATHS as $feature => $prefixes) {
            if ($this->enabled($feature)) {
                continue;
            }

            foreach ($prefixes as $prefix) {
                if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                    return false;
                }
            }
        }

        return true;
    }
}
