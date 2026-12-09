<?php

namespace App\Services\BulkImport;

use App\Models\Question;

/**
 * Bulk "Question bank". A question is a duplicate when its text (ignoring
 * case, spacing and punctuation) matches one already stored or earlier in
 * the file.
 */
class QuestionImporter extends BulkImporter
{
    /**
     * @var array<string, true>
     */
    private array $knownBodies = [];

    public function key(): string
    {
        return 'questions';
    }

    public function label(): string
    {
        return 'প্রশ্ন ব্যাংক';
    }

    public function permission(): string
    {
        return 'learning.manage';
    }

    public function columns(): array
    {
        return [
            'subject' => 'বিষয় — “বিষয় ও টপিক” পেজের নাম বা slug',
            'topic' => '(ঐচ্ছিক) টপিক',
            'class_level' => '(ঐচ্ছিক) শ্রেণি, ১–১২',
            'question' => 'প্রশ্নের লেখা (সর্বোচ্চ ৩০০০ অক্ষর)',
            'option_1' => 'বিকল্প ১',
            'option_2' => 'বিকল্প ২',
            'option_3' => '(ঐচ্ছিক) বিকল্প ৩',
            'option_4' => '(ঐচ্ছিক) বিকল্প ৪',
            'option_5' => '(ঐচ্ছিক) বিকল্প ৫',
            'correct' => 'সঠিক উত্তর — বিকল্পের নম্বর (১–৫) বা A–E',
            'explanation' => '(ঐচ্ছিক) ব্যাখ্যা',
            'explanation_pdf_url' => '(ঐচ্ছিক) Google Drive/Docs লিংক',
            'image_url' => '(ঐচ্ছিক) প্রশ্নের ছবির https লিংক',
            'is_active' => '(ঐচ্ছিক) হ্যাঁ/না — ফাঁকা থাকলে হ্যাঁ',
        ];
    }

    public function sampleRows(): array
    {
        return [[
            'subject' => 'গণিত',
            'topic' => 'জ্যামিতি',
            'class_level' => '6',
            'question' => 'একটি ত্রিভুজের দুই কোণ ৪০° ও ৬০° হলে তৃতীয় কোণ কত?',
            'option_1' => '৬০°',
            'option_2' => '৭০°',
            'option_3' => '৮০°',
            'option_4' => '১০০°',
            'option_5' => '',
            'correct' => '3',
            'explanation' => '১৮০° − (৪০° + ৬০°) = ৮০°',
            'explanation_pdf_url' => '',
            'image_url' => '',
            'is_active' => 'হ্যাঁ',
        ]];
    }

    public function prepare(): void
    {
        $this->knownBodies = Question::query()->pluck('body')
            ->mapWithKeys(fn (string $body): array => [self::fingerprint($body) => true])
            ->all();
    }

    public function handle(array $row, bool $dryRun): void
    {
        $body = $row['question'] ?? '';

        if ($body === '' || mb_strlen($body) > 3000) {
            throw new RowRejected('question: প্রশ্ন লিখুন (সর্বোচ্চ ৩০০০ অক্ষর)।');
        }

        $options = [];
        $filledSlots = [];

        for ($slot = 1; $slot <= Question::MAX_OPTIONS; $slot++) {
            $text = $row["option_{$slot}"] ?? '';

            if ($text === '') {
                continue;
            }

            if (mb_strlen($text) > 500) {
                throw new RowRejected("option_{$slot}: সর্বোচ্চ ৫০০ অক্ষর।");
            }

            $filledSlots[$slot] = count($options);
            $options[] = $text;
        }

        if (count($options) < Question::MIN_OPTIONS) {
            throw new RowRejected('অন্তত '.Question::MIN_OPTIONS.'টি বিকল্প লিখুন।');
        }

        if (count(array_unique(array_map('mb_strtolower', $options))) !== count($options)) {
            throw new RowRejected('দুটি বিকল্প একই লেখা।');
        }

        $correctSlot = $this->correctSlot($row['correct'] ?? '');

        if ($correctSlot === null || ! isset($filledSlots[$correctSlot])) {
            throw new RowRejected('correct: সঠিক উত্তর হিসেবে লেখা-থাকা একটি বিকল্পের নম্বর (১–৫) বা A–E দিন।');
        }

        $classLevel = $row['class_level'] ?? '';

        if ($classLevel !== '' && (! ctype_digit($classLevel) || (int) $classLevel < 1 || (int) $classLevel > 12)) {
            throw new RowRejected('class_level: ১ থেকে ১২-এর মধ্যে সংখ্যা দিন।');
        }

        $pdf = $row['explanation_pdf_url'] ?? '';

        if ($pdf !== '' && preg_match('#^https://(drive|docs)\.google\.com/#i', $pdf) !== 1) {
            throw new RowRejected('explanation_pdf_url: Google Drive/Docs-এর https লিংক দিন।');
        }

        $image = $row['image_url'] ?? '';

        if ($image !== '' && (! str_starts_with($image, 'https://') || filter_var($image, FILTER_VALIDATE_URL) === false)) {
            throw new RowRejected('image_url: সঠিক https লিংক দিন।');
        }

        if (mb_strlen($row['explanation'] ?? '') > 5000) {
            throw new RowRejected('explanation: সর্বোচ্চ ৫০০০ অক্ষর।');
        }

        [$subject, $topic] = $this->resolveSubjectAndTopic($row['subject'] ?? '', $row['topic'] ?? '');

        $fingerprint = self::fingerprint($body);

        if (isset($this->knownBodies[$fingerprint])) {
            throw RowRejected::duplicate('এই প্রশ্ন আগেই আছে।');
        }

        $this->knownBodies[$fingerprint] = true;

        if ($dryRun) {
            return;
        }

        Question::create([
            'subject_id' => $subject,
            'topic_id' => $topic,
            'class_level' => $classLevel === '' ? null : (int) $classLevel,
            'body' => $body,
            'image_url' => $image === '' ? null : $image,
            'options' => $options,
            'correct_option' => $filledSlots[$correctSlot],
            'explanation' => ($row['explanation'] ?? '') === '' ? null : $row['explanation'],
            'explanation_pdf_url' => $pdf === '' ? null : $pdf,
            'is_active' => $this->truthy($row['is_active'] ?? '', true),
        ]);
    }

    private function correctSlot(string $value): ?int
    {
        $value = strtoupper(trim(strtr($value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5'])));

        if (preg_match('/^[1-5]$/', $value) === 1) {
            return (int) $value;
        }

        $letters = ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5];

        return $letters[$value] ?? null;
    }

    private static function fingerprint(string $body): string
    {
        return md5(preg_replace('/[\s\p{P}\p{S}]+/u', '', mb_strtolower($body)) ?? '');
    }
}
