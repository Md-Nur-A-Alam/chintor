<?php

namespace App\Support;

/**
 * The 65 question-analysis concepts of the BdMO question database, grouped
 * into six areas (generated from bdmo-db/tools/concepts.py).
 *
 * Each area points to the volume of "তুতুলের অঙ্ক খাতা" that teaches it, so
 * every topic page can recommend the right book.
 */
class OlympiadConcepts
{
    /**
     * @var array<string, array{bn: string, en: string}>
     */
    public const AREAS = [
        'ar' => ['bn' => 'পাটিগণিত', 'en' => 'Arithmetic'],
        'nt' => ['bn' => 'সংখ্যাতত্ত্ব', 'en' => 'Number Theory'],
        'alg' => ['bn' => 'বীজগণিত', 'en' => 'Algebra'],
        'geo' => ['bn' => 'জ্যামিতি', 'en' => 'Geometry'],
        'comb' => ['bn' => 'গণনা ও সম্ভাবনা', 'en' => 'Combinatorics'],
        'logic' => ['bn' => 'যুক্তি ও ধাঁধা', 'en' => 'Logic & Puzzles'],
    ];

    /**
     * @var array<string, array{area: string, bn: string, en: string}>
     */
    public const CONCEPTS = [
        'ops' => ['area' => 'ar', 'bn' => 'চার প্রক্রিয়া ও হিসাব', 'en' => 'Operations & Calculation'],
        'frac' => ['area' => 'ar', 'bn' => 'ভগ্নাংশ ও দশমিক', 'en' => 'Fractions & Decimals'],
        'pct' => ['area' => 'ar', 'bn' => 'শতকরা ও লাভ-ক্ষতি', 'en' => 'Percentage & Profit'],
        'ratio' => ['area' => 'ar', 'bn' => 'অনুপাত ও ঐকিক নিয়ম', 'en' => 'Ratio & Unitary Method'],
        'avg' => ['area' => 'ar', 'bn' => 'গড়', 'en' => 'Average'],
        'age' => ['area' => 'ar', 'bn' => 'বয়সের অঙ্ক', 'en' => 'Age Problems'],
        'money' => ['area' => 'ar', 'bn' => 'টাকা-পয়সা ও কেনাকাটা', 'en' => 'Money & Shopping'],
        'work' => ['area' => 'ar', 'bn' => 'কাজ ও হার', 'en' => 'Work & Rate'],
        'speed' => ['area' => 'ar', 'bn' => 'গতি, সময় ও দূরত্ব', 'en' => 'Speed, Time & Distance'],
        'clock' => ['area' => 'ar', 'bn' => 'ঘড়ি, সময় ও ক্যালেন্ডার', 'en' => 'Clock, Time & Calendar'],
        'digits' => ['area' => 'nt', 'bn' => 'অঙ্ক ও স্থানীয় মান', 'en' => 'Digits & Place Value'],
        'palin' => ['area' => 'nt', 'bn' => 'প্যালিনড্রোম', 'en' => 'Palindromes'],
        'parity' => ['area' => 'nt', 'bn' => 'জোড় ও বিজোড়', 'en' => 'Parity (Odd & Even)'],
        'divis' => ['area' => 'nt', 'bn' => 'বিভাজ্যতা ও গুণিতক', 'en' => 'Divisibility & Multiples'],
        'factors' => ['area' => 'nt', 'bn' => 'গুণনীয়ক ও উৎপাদক', 'en' => 'Factors & Divisors'],
        'prime' => ['area' => 'nt', 'bn' => 'মৌলিক সংখ্যা', 'en' => 'Prime Numbers'],
        'gcdlcm' => ['area' => 'nt', 'bn' => 'গসাগু ও লসাগু', 'en' => 'GCD & LCM'],
        'remainder' => ['area' => 'nt', 'bn' => 'ভাগশেষ ও চক্র', 'en' => 'Remainders & Cycles'],
        'lastdigit' => ['area' => 'nt', 'bn' => 'শেষ অঙ্ক ও n-তম অঙ্ক', 'en' => 'Last Digit & n-th Digit'],
        'square' => ['area' => 'nt', 'bn' => 'পূর্ণবর্গ ও ঘন', 'en' => 'Squares & Cubes'],
        'factorial' => ['area' => 'nt', 'bn' => 'ফ্যাক্টোরিয়াল', 'en' => 'Factorials'],
        'consec' => ['area' => 'nt', 'bn' => 'ক্রমিক সংখ্যা', 'en' => 'Consecutive Numbers'],
        'dioph' => ['area' => 'nt', 'bn' => 'পূর্ণসাংখ্যিক সমীকরণ', 'en' => 'Integer Equations'],
        'base' => ['area' => 'nt', 'bn' => 'সংখ্যা পদ্ধতি', 'en' => 'Number Bases'],
        'seq' => ['area' => 'alg', 'bn' => 'ধারা, ক্রম ও প্যাটার্ন', 'en' => 'Sequences & Patterns'],
        'eq' => ['area' => 'alg', 'bn' => 'সমীকরণ গঠন ও সমাধান', 'en' => 'Equations'],
        'poly' => ['area' => 'alg', 'bn' => 'দ্বিঘাত ও বহুপদী', 'en' => 'Quadratics & Polynomials'],
        'ident' => ['area' => 'alg', 'bn' => 'বীজগাণিতিক সূত্র ও সরলীকরণ', 'en' => 'Identities & Simplification'],
        'expo' => ['area' => 'alg', 'bn' => 'সূচক ও করণী', 'en' => 'Exponents & Surds'],
        'func' => ['area' => 'alg', 'bn' => 'ফাংশন ও নতুন অপারেটর', 'en' => 'Functions & New Operations'],
        'ineq' => ['area' => 'alg', 'bn' => 'অসমতা ও সীমা', 'en' => 'Inequalities & Bounds'],
        'maxmin' => ['area' => 'alg', 'bn' => 'সর্বোচ্চ ও সর্বনিম্ন', 'en' => 'Maximum & Minimum'],
        'floor' => ['area' => 'alg', 'bn' => 'পূর্ণাংশ (ফ্লোর) ফাংশন', 'en' => 'Floor Function'],
        'angle' => ['area' => 'geo', 'bn' => 'কোণ ও সমান্তরাল রেখা', 'en' => 'Angles & Parallel Lines'],
        'triangle' => ['area' => 'geo', 'bn' => 'ত্রিভুজ', 'en' => 'Triangles'],
        'quad' => ['area' => 'geo', 'bn' => 'চতুর্ভুজ, বর্গ ও আয়ত', 'en' => 'Quadrilaterals'],
        'polygon' => ['area' => 'geo', 'bn' => 'বহুভুজ', 'en' => 'Polygons'],
        'perim' => ['area' => 'geo', 'bn' => 'পরিসীমা ও দৈর্ঘ্য', 'en' => 'Perimeter & Length'],
        'area' => ['area' => 'geo', 'bn' => 'ক্ষেত্রফল', 'en' => 'Area'],
        'circle' => ['area' => 'geo', 'bn' => 'বৃত্ত', 'en' => 'Circles'],
        'cthm' => ['area' => 'geo', 'bn' => 'বৃত্তের উপপাদ্য', 'en' => 'Circle Theorems'],
        'pyth' => ['area' => 'geo', 'bn' => 'পিথাগোরাস', 'en' => 'Pythagoras'],
        'similar' => ['area' => 'geo', 'bn' => 'সদৃশতা ও অনুপাত', 'en' => 'Similarity'],
        'centers' => ['area' => 'geo', 'bn' => 'ত্রিভুজের কেন্দ্র, মধ্যমা ও সমদ্বিখণ্ডক', 'en' => 'Triangle Centres & Special Lines'],
        'coord' => ['area' => 'geo', 'bn' => 'স্থানাঙ্ক, দিক ও গ্রিড-বিন্দু', 'en' => 'Coordinates & Lattice Points'],
        'solid' => ['area' => 'geo', 'bn' => 'ঘনবস্তু (ত্রিমাত্রিক)', 'en' => '3D Solids'],
        'figcount' => ['area' => 'geo', 'bn' => 'চিত্রে আকৃতি গণনা', 'en' => 'Counting Figures'],
        'fold' => ['area' => 'geo', 'bn' => 'ভাঁজ, কাটা ও ঘূর্ণন', 'en' => 'Folding, Cutting & Rolling'],
        'count' => ['area' => 'comb', 'bn' => 'গণনার মূলনীতি ও কেস', 'en' => 'Counting & Casework'],
        'perm' => ['area' => 'comb', 'bn' => 'বিন্যাস (সাজানো)', 'en' => 'Permutations'],
        'choose' => ['area' => 'comb', 'bn' => 'সমাবেশ (বাছাই)', 'en' => 'Combinations'],
        'distrib' => ['area' => 'comb', 'bn' => 'বণ্টন ও ভাগ করে দেওয়া', 'en' => 'Distributions'],
        'path' => ['area' => 'comb', 'bn' => 'পথ, সিঁড়ি ও রিকার্শন', 'en' => 'Paths, Stairs & Recursion'],
        'prob' => ['area' => 'comb', 'bn' => 'সম্ভাবনা', 'en' => 'Probability'],
        'pigeon' => ['area' => 'comb', 'bn' => 'কবুতরের খোপ নীতি', 'en' => 'Pigeonhole Principle'],
        'incl' => ['area' => 'comb', 'bn' => 'অন্তর্ভুক্তি-বর্জন (সেট)', 'en' => 'Inclusion–Exclusion'],
        'game' => ['area' => 'comb', 'bn' => 'খেলা ও জেতার কৌশল', 'en' => 'Games & Strategy'],
        'graph' => ['area' => 'comb', 'bn' => 'সংযোগ: হ্যান্ডশেক, রাস্তা, টুর্নামেন্ট', 'en' => 'Graphs: Handshakes, Roads, Matches'],
        'invar' => ['area' => 'comb', 'bn' => 'ইনভ্যারিয়েন্ট', 'en' => 'Invariants'],
        'grid' => ['area' => 'comb', 'bn' => 'গ্রিড, বোর্ড ও রং করা', 'en' => 'Grids, Boards & Colouring'],
        'logic' => ['area' => 'logic', 'bn' => 'যুক্তি ও অনুমান', 'en' => 'Logical Reasoning'],
        'liar' => ['area' => 'logic', 'bn' => 'সত্যবাদী ও মিথ্যাবাদী', 'en' => 'Truth-tellers & Liars'],
        'crypt' => ['area' => 'logic', 'bn' => 'অঙ্ক-ধাঁধা ও ম্যাজিক স্কয়ার', 'en' => 'Cryptarithms & Magic Squares'],
        'optim' => ['area' => 'logic', 'bn' => 'কৌশল ও অপ্টিমাইজেশন ধাঁধা', 'en' => 'Optimisation Puzzles'],
        'proof' => ['area' => 'logic', 'bn' => 'প্রমাণ করো', 'en' => 'Proof Problems'],
    ];

    /**
     * Area => slug of the book volume that teaches it.
     *
     * @var array<string, string>
     */
    public const BOOK_FOR_AREA = [
        'ar' => 'tutuler-onko-khata-1',
        'nt' => 'tutuler-onko-khata-2',
        'alg' => 'tutuler-onko-khata-2',
        'geo' => 'tutuler-onko-khata-3',
        'comb' => 'tutuler-onko-khata-4',
        'logic' => 'tutuler-onko-khata-4',
    ];

    public static function exists(string $concept): bool
    {
        return array_key_exists($concept, self::CONCEPTS);
    }

    public static function name(string $concept, ?string $locale = null): string
    {
        $locale = ($locale ?? app()->getLocale()) === 'en' ? 'en' : 'bn';

        return self::CONCEPTS[$concept][$locale] ?? $concept;
    }

    public static function areaOf(string $concept): ?string
    {
        return self::CONCEPTS[$concept]['area'] ?? null;
    }

    public static function areaName(string $area, ?string $locale = null): string
    {
        $locale = ($locale ?? app()->getLocale()) === 'en' ? 'en' : 'bn';

        return self::AREAS[$area][$locale] ?? $area;
    }

    /**
     * Concepts of one area, key => name in the current language.
     *
     * @return array<string, string>
     */
    public static function inArea(string $area): array
    {
        $concepts = [];

        foreach (self::CONCEPTS as $key => $concept) {
            if ($concept['area'] === $area) {
                $concepts[$key] = self::name($key);
            }
        }

        return $concepts;
    }
}
