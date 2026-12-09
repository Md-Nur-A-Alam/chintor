<?php

namespace App\Support;

/**
 * Translates the admin panel's Bangla interface text into English.
 *
 * The panel's views are written in Bangla; rather than wrapping every
 * string, the rendered HTML is passed through a dictionary
 * (lang/en/admin-ui.php, Bangla phrase => English phrase). Only visible
 * text and a few text-bearing attributes are touched — never form values,
 * links, scripts or textareas — so saved data is never altered. Phrases
 * missing from the dictionary simply stay in Bangla.
 */
class AdminTranslator
{
    /**
     * Bengali letters and signs, without the Bengali digits.
     */
    private const LETTERS = '\x{0980}-\x{09E5}\x{09F0}-\x{09FF}';

    /**
     * Phrases that begin mid-word (suffixes joined to a name or number),
     * so they must not be required to start at a word boundary.
     */
    private const SUFFIX_STARTS = ['এর ', 'টি', 'তে ', 'থেকে', 'এ ', 'সহ ', 'জায়গায়', 'তাঁকে', 'তিনি', 'তার ', 'দিয়ে ', 'সেকেন্ড'];

    private const ATTRIBUTES = 'placeholder|title|aria-label|alt|label|onsubmit|onclick|data-confirm|x-[\w:.\-]+|@[\w:.\-]+|:[\w\-]+';

    private const PATTERN_SIZE = 100;

    /**
     * Largest share of the original Bangla letters that may remain.
     */
    private const LEFTOVER_LIMIT = 0.35;

    /**
     * @var list<string>|null
     */
    private static ?array $patterns = null;

    /**
     * @var array<string, string>|null
     */
    private static ?array $dictionary = null;

    public static function translate(string $html): string
    {
        // Parts wrapped in <!--no-translate--> ... <!--/no-translate--> stay as written.
        $parts = preg_split('/(<!--no-translate-->.*?<!--\/no-translate-->)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts !== false && count($parts) > 1) {
            return implode('', array_map(
                fn (string $part): string => str_starts_with($part, '<!--no-translate-->') ? $part : self::translate($part),
                $parts,
            ));
        }

        $pieces = preg_split(
            '/(<script\b.*?<\/script>|<style\b.*?<\/style>|<textarea\b.*?<\/textarea>|<!--.*?-->|<(?:[^>"\']|"[^"]*"|\'[^\']*\')*>)/is',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE,
        );

        if ($pieces === false) {
            return $html;
        }

        foreach ($pieces as $index => $piece) {
            if ($piece === '') {
                continue;
            }

            if ($piece[0] === '<') {
                $pieces[$index] = self::translateTag($piece);

                continue;
            }

            $pieces[$index] = self::digitsToLatin(self::replace($piece));
        }

        return implode('', $pieces);
    }

    /**
     * Translate one piece of text (a text node or an attribute value).
     * Longer phrases are applied first. A result that is still mostly
     * Bangla is discarded, so a line is never left half in each language.
     */
    public static function replace(string $text): string
    {
        $original = self::letterCount($text);

        if ($original === 0) {
            return $text;
        }

        $dictionary = self::dictionary();
        $translated = $text;

        foreach (self::patterns() as $pattern) {
            $translated = preg_replace_callback(
                $pattern,
                fn (array $match): string => $dictionary[$match[0]] ?? $match[0],
                $translated,
            ) ?? $translated;
        }

        return self::letterCount($translated) / $original <= self::LEFTOVER_LIMIT ? $translated : $text;
    }

    private static function letterCount(string $text): int
    {
        return (int) preg_match_all('/['.self::LETTERS.']/u', $text);
    }

    private static function translateTag(string $tag): string
    {
        if (str_starts_with($tag, '<!--') || str_starts_with($tag, '<script') || str_starts_with($tag, '<style') || str_starts_with($tag, '<textarea')) {
            return $tag;
        }

        if (! preg_match('/[\x{0980}-\x{09FF}]/u', $tag)) {
            return $tag;
        }

        return preg_replace_callback(
            '/(\s(?:'.self::ATTRIBUTES.')=)("([^"]*)"|\'([^\']*)\')/u',
            function (array $match): string {
                $quote = $match[2][0];
                $value = $quote === '"' ? $match[3] : $match[4];

                return $match[1].$quote.self::replace($value).$quote;
            },
            $tag,
        ) ?? $tag;
    }

    private static function digitsToLatin(string $text): string
    {
        return strtr($text, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    }

    /**
     * @return array<string, string>
     */
    private static function dictionary(): array
    {
        return self::$dictionary ??= require lang_path('en/admin-ui.php');
    }

    /**
     * One pattern holding every phrase would be too large for PCRE, so the
     * phrases (longest first) are split over several patterns that are
     * applied one after another.
     *
     * @return list<string>
     */
    private static function patterns(): array
    {
        if (self::$patterns !== null) {
            return self::$patterns;
        }

        $keys = array_keys(self::dictionary());
        usort($keys, fn (string $first, string $second): int => mb_strlen($second) <=> mb_strlen($first));

        $letters = self::LETTERS;

        return self::$patterns = array_map(function (array $chunk) use ($letters): string {
            $alternatives = array_map(function (string $key) use ($letters): string {
                $startsMidWord = collect(self::SUFFIX_STARTS)->contains(fn (string $prefix): bool => str_starts_with($key, $prefix));

                return ($startsMidWord ? '' : "(?<![{$letters}])").preg_quote($key, '/');
            }, $chunk);

            return '/(?:'.implode('|', $alternatives).")(?![{$letters}])/u";
        }, array_chunk($keys, self::PATTERN_SIZE));
    }
}
