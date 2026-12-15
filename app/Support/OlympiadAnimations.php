<?php

namespace App\Support;

use App\Models\OlympiadQuestion;
use Illuminate\Support\Facades\Cache;

/**
 * Animated, step-by-step solutions for chosen BdMO questions (the "প্রতিদিনের
 * অঙ্ক" Facebook series links to them). One JSON file per question in
 * database/data/olympiad-animations, named by question code.
 *
 * Each file: answer (number to check against), answer_text, hint, key_idea,
 * trick, check, topic and tier labels, poster frames, and the figure scene
 * (views of shapes plus steps) that resources/js/olympiad-scene.js plays.
 * The poster image, if made, is public/images/olympiad/posters/<code>.png.
 */
class OlympiadAnimations
{
    public static function directory(): string
    {
        return database_path('data/olympiad-animations');
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $code): ?array
    {
        if (! preg_match('/^[a-z0-9-]+$/', $code)) {
            return null;
        }

        $path = self::directory()."/{$code}.json";
        if (! is_file($path)) {
            return null;
        }

        return Cache::rememberForever("olympiad.animation.{$code}.".filemtime($path), function () use ($path): ?array {
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) && isset($decoded['scene']['steps']) ? $decoded : null;
        });
    }

    /**
     * The animation written for this question or for one of its twins.
     *
     * @return array<string, mixed>|null
     */
    public static function for(OlympiadQuestion $question): ?array
    {
        foreach (array_merge([$question->code], $question->same_as ?? []) as $code) {
            if ($animation = self::find((string) $code)) {
                return $animation;
            }
        }

        return null;
    }

    /**
     * Public URL of the poster image, when one was made.
     */
    public static function posterUrl(string $code): ?string
    {
        return is_file(public_path("images/olympiad/posters/{$code}.png")) ? asset("images/olympiad/posters/{$code}.png") : null;
    }
}
