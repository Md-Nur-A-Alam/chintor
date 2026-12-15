<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lecturer circulars found on 13 Dec 2026, each with its source and the
 * dates as printed there. Both had closed by then; they are kept so the
 * hiring calendar (which months universities advertise) stays complete.
 * Rows are added only when their slug is not there yet, so a post the owner
 * already added or edited in the panel is left alone.
 */
return new class extends Migration
{
    protected $connection = 'cse';

    /**
     * @var list<array<string, mixed>>
     */
    private array $jobs = [
        [
            'slug' => 'pstu-lecturer-csit-2026-12-10',
            'university' => 'Patuakhali Science and Technology University (PSTU)',
            'title' => 'Lecturer, Computer Science and Information Technology (3 posts)',
            'department' => 'Computer Science and Information Technology',
            'relevance' => 'cse',
            'employment' => 'Permanent (18 lecturer posts in 13 departments)',
            'posted_on' => '2026-12-05',
            'deadline' => '2026-12-10',
            'deadline_note' => 'Paper application: 10 copies per post on the university form, by hand or post to the Registrar, PSTU, Dumki, Patuakhali-8660. Fee Tk 900. Maximum age 32.',
            'requirements' => ['Maximum age 32 years', 'Application form from pstu.ac.bd/pstu-forms', 'Qualifications: see the official circular (not given in the news report)'],
            'salary' => 'Grade 9: Tk 44,000–1,05,900',
            'url' => 'https://www.prothomalo.com/chakri/employment/2nd4da8icq',
            'source' => 'Prothom Alo, 5 Dec 2026 (checked 13 Dec 2026)',
        ],
        [
            'slug' => 'kuet-lecturer-cse-2026-11-29',
            'university' => 'Khulna University of Engineering & Technology (KUET)',
            'title' => 'Lecturer, Computer Science and Engineering (3 posts)',
            'department' => 'Computer Science and Engineering',
            'relevance' => 'cse',
            'employment' => '2 posts against Associate Professor posts, 1 leave vacancy',
            'posted_on' => '2026-10-18',
            'deadline' => '2026-11-29',
            'deadline_note' => 'Online on careers.kuet.ac.bd from 30 Oct 2026 to 29 Nov 2026, 11:59 PM (fee by the same time). Age counted on 18 Oct 2026. Circular no. 1496/100, 62 posts in all.',
            'requirements' => ['Qualifications and pay: see the official circular PDF on the KUET career portal'],
            'salary' => null,
            'url' => 'https://careers.kuet.ac.bd/circulars/cmvnl0t0q00341dqqxo56andw',
            'source' => 'KUET career portal (checked 13 Dec 2026)',
        ],
    ];

    public function up(): void
    {
        $now = now();

        foreach ($this->jobs as $job) {
            if (DB::connection('cse')->table('cse_jobs')->where('slug', $job['slug'])->exists()) {
                continue;
            }

            DB::connection('cse')->table('cse_jobs')->insert([
                ...$job,
                'requirements' => json_encode($job['requirements'], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::connection('cse')->table('cse_jobs')->whereIn('slug', array_column($this->jobs, 'slug'))->delete();
    }
};
