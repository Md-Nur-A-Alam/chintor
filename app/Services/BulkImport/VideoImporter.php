<?php

namespace App\Services\BulkImport;

use App\Models\LearningVideo;
use App\Support\TranslatableInput;
use App\Support\YouTube;

/**
 * Bulk "Learning → Videos". A video counts as a duplicate when its YouTube
 * ID is already in the library or earlier in the same file, however the
 * link is written.
 */
class VideoImporter extends BulkImporter
{
    /**
     * @var array<string, true>
     */
    private array $knownIds = [];

    public function key(): string
    {
        return 'videos';
    }

    public function label(): string
    {
        return 'শেখার ভিডিও';
    }

    public function permission(): string
    {
        return 'learning.manage';
    }

    public function columns(): array
    {
        return [
            'title_bn' => 'ভিডিওর বাংলা নাম (সর্বোচ্চ ১৫০ অক্ষর)',
            'title_en' => '(ঐচ্ছিক) ইংরেজি নাম',
            'description_bn' => '(ঐচ্ছিক) বাংলা বিবরণ',
            'description_en' => '(ঐচ্ছিক) ইংরেজি বিবরণ',
            'youtube_url' => 'YouTube লিংক (watch, youtu.be বা shorts)',
            'subject' => 'বিষয় — “বিষয় ও টপিক” পেজের নাম বা slug',
            'topic' => '(ঐচ্ছিক) টপিক — ওই বিষয়ের ভেতরের নাম বা slug',
            'thumbnail_url' => '(ঐচ্ছিক) নিজের থাম্বনেইলের https লিংক — না দিলে YouTube-এরটা',
            'is_published' => '(ঐচ্ছিক) হ্যাঁ/না — ফাঁকা থাকলে হ্যাঁ',
            'sort_order' => '(ঐচ্ছিক) ক্রম, ০–৯৯৯৯',
        ];
    }

    public function sampleRows(): array
    {
        return [[
            'title_bn' => 'ত্রিভুজের তিন কোণের যোগফল কেন ১৮০°?',
            'title_en' => 'Why do a triangle’s angles add up to 180°?',
            'description_bn' => 'কাগজ ছিঁড়ে নিজে করে দেখো।',
            'description_en' => '',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'subject' => 'গণিত',
            'topic' => 'জ্যামিতি',
            'thumbnail_url' => '',
            'is_published' => 'হ্যাঁ',
            'sort_order' => '0',
        ]];
    }

    public function prepare(): void
    {
        $this->knownIds = LearningVideo::query()->pluck('youtube_url')
            ->map(fn (string $url): ?string => YouTube::videoId($url))
            ->filter()
            ->mapWithKeys(fn (string $id): array => [$id => true])
            ->all();
    }

    public function handle(array $row, bool $dryRun): void
    {
        $title = $row['title_bn'] ?? '';

        if ($title === '' || mb_strlen($title) > 150) {
            throw new RowRejected('title_bn: বাংলা নাম দিন (সর্বোচ্চ ১৫০ অক্ষর)।');
        }

        $url = $row['youtube_url'] ?? '';
        $videoId = YouTube::videoId($url);

        if ($videoId === null) {
            throw new RowRejected('youtube_url: সঠিক YouTube লিংক নয়।');
        }

        if (isset($this->knownIds[$videoId])) {
            throw RowRejected::duplicate("এই ভিডিও আগেই আছে (YouTube ID: {$videoId})।");
        }

        $sortOrder = $row['sort_order'] ?? '';

        if ($sortOrder !== '' && (! ctype_digit($sortOrder) || (int) $sortOrder > 9999)) {
            throw new RowRejected('sort_order: ০ থেকে ৯৯৯৯-এর মধ্যে সংখ্যা দিন।');
        }

        foreach (['title_en' => 150, 'description_bn' => 1000, 'description_en' => 1000] as $column => $limit) {
            if (mb_strlen($row[$column] ?? '') > $limit) {
                throw new RowRejected("{$column}: সর্বোচ্চ {$limit} অক্ষর।");
            }
        }

        $thumbnail = $row['thumbnail_url'] ?? '';

        if ($thumbnail !== '' && (! str_starts_with($thumbnail, 'https://') || filter_var($thumbnail, FILTER_VALIDATE_URL) === false)) {
            throw new RowRejected('thumbnail_url: সঠিক https লিংক দিন।');
        }

        [$subject, $topic] = $this->resolveSubjectAndTopic($row['subject'] ?? '', $row['topic'] ?? '');

        $this->knownIds[$videoId] = true;

        if ($dryRun) {
            return;
        }

        LearningVideo::create([
            'title' => TranslatableInput::text(['bn' => $title, 'en' => $row['title_en'] ?? '']),
            'description' => TranslatableInput::text(['bn' => $row['description_bn'] ?? '', 'en' => $row['description_en'] ?? '']),
            'youtube_url' => $url,
            'thumbnail_url' => $thumbnail === '' ? null : $thumbnail,
            'orientation' => LearningVideo::orientationFor($url),
            'subject_id' => $subject,
            'topic_id' => $topic,
            'is_featured' => false,
            'is_published' => $this->truthy($row['is_published'] ?? '', true),
            'sort_order' => (int) $sortOrder,
        ]);
    }
}
