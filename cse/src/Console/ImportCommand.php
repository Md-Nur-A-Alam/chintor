<?php

namespace Cse\Console;

use Cse\Models\Aggregator;
use Cse\Models\Document;
use Cse\Models\Job;
use Cse\Models\JobHistory;
use Cse\Models\MastersProgram;
use Cse\Models\University;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * One-time move of CSE Pathway (chintor.com/cse) into its MySQL database
 * from the original app's JSON files: universities, jobs, past posts, job
 * sites, masters programmes, the structured guides (prep maps, topic list,
 * planner, notes, materials) and profile.json if the folder has one.
 *
 * MySQL is the only store: no JSON file is kept in this repository. Point
 * the command at the old app's data folder, for example
 * "CSE- Recruitment/career-hub/src/data" (kept out of git).
 *
 * Once the site has been edited in the admin panel, importing again would
 * overwrite those edits, so the command refuses unless --force is given.
 */
class ImportCommand extends Command
{
    protected $signature = 'cse:import
        {source : Folder with the original JSON files, e.g. "CSE- Recruitment/career-hub/src/data"}
        {--force : Replace data that is already in the database}';

    protected $description = 'Move CSE Pathway (chintor.com/cse) data from the original JSON files into its MySQL database';

    /**
     * JSON files kept whole as documents, by document key.
     */
    private const DOCUMENTS = [
        'prep-lecturer' => 'prep-lecturer.json',
        'prep-masters' => 'prep-masters.json',
        'topic-list' => 'topic-list.json',
        'planner' => 'planner.json',
        'notes' => 'notes.json',
        'materials' => 'materials.json',
    ];

    public function handle(): int
    {
        $source = rtrim((string) $this->argument('source'), '/\\');

        if (! $this->option('force') && University::query()->exists()) {
            $this->components->error('CSE Pathway already has data. Run with --force to replace it (edits made in the admin panel are lost).');

            return self::FAILURE;
        }

        try {
            $universities = $this->read("{$source}/universities.json");
            $jobs = $this->read("{$source}/jobs.json");
            $masters = $this->read("{$source}/masters.json");
            $documents = array_map(fn (string $file): array => $this->read("{$source}/{$file}"), self::DOCUMENTS);
            $profile = is_file("{$source}/profile.json") ? $this->read("{$source}/profile.json") : null;
        } catch (JsonException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        DB::connection('cse')->transaction(function () use ($universities, $jobs, $masters, $documents, $profile): void {
            foreach ([University::class, Job::class, JobHistory::class, Aggregator::class, MastersProgram::class] as $model) {
                $model::query()->delete();
            }

            foreach ($universities as $university) {
                University::create($this->university($university));
            }

            foreach ($jobs['jobs'] ?? [] as $job) {
                Job::create($this->job($job));
            }

            foreach ($jobs['recentHistory'] ?? [] as $past) {
                JobHistory::create([
                    'university' => $past['university'],
                    'title' => $past['title'],
                    'posted' => $past['posted'] ?? null,
                    'deadline' => $past['deadline'] ?? null,
                    'url' => $past['url'] ?? null,
                ]);
            }

            foreach (array_values($jobs['aggregators'] ?? []) as $position => $site) {
                Aggregator::create(['name' => $site['name'], 'url' => $site['url'], 'tip' => $site['tip'] ?? null, 'position' => $position]);
            }

            foreach (array_values($masters['universities'] ?? []) as $position => $programme) {
                MastersProgram::create($this->masters($programme, $position));
            }

            $documents['masters-documents'] = ['items' => $masters['commonDocuments'] ?? []];
            $documents['jobs-meta'] = ['verifiedOn' => $jobs['verifiedOn'] ?? null, 'note' => $jobs['note'] ?? null, 'mastersVerifiedOn' => $masters['verifiedOn'] ?? null];

            if ($profile !== null) {
                $documents['profile'] = $profile;
            }

            foreach ($documents as $key => $data) {
                Document::updateOrCreate(['key' => $key], ['data' => $data]);
            }
        });

        $this->components->info(sprintf(
            'CSE Pathway: %d universities, %d open posts, %d past posts, %d masters programmes, %d guides%s.',
            count($universities),
            count($jobs['jobs'] ?? []),
            count($jobs['recentHistory'] ?? []),
            count($masters['universities'] ?? []),
            count($documents) + 2,
            $profile !== null ? ' and the profile' : '',
        ));

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws JsonException
     */
    private function read(string $path): array
    {
        if (! is_file($path)) {
            throw new JsonException("File not found: {$path}");
        }

        return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $university
     * @return array<string, mixed>
     */
    private function university(array $university): array
    {
        $salary = $university['salary'] ?? [];
        $range = $salary['estimatedRange'] ?? [null, null];

        return [
            'slug' => $university['id'],
            'name' => $university['name'],
            'acronym' => $university['acronym'] ?? $university['name'],
            'established' => $this->clean($university['established'] ?? null),
            'city' => $university['city'] ?? null,
            'division' => $university['division'] ?? null,
            'type' => $this->clean($university['type'] ?? null),
            'website' => $university['website'] ?? null,
            'lat' => $university['lat'] ?? null,
            'lng' => $university['lng'] ?? null,
            'location_approx' => (bool) ($university['locationApprox'] ?? false),
            'has_cse' => (bool) ($university['hasCSE'] ?? false),
            'tier' => (int) ($university['tier'] ?? 3),
            'career_portal' => $university['careerPortal'] ?: null,
            'website_reachable' => (bool) ($university['websiteReachable'] ?? true),
            'circular_channels' => $university['circularChannels'] ?? [],
            'likely_windows' => $university['likelyWindows'] ?? [],
            'salary_reported' => $salary['reported'] ?? null,
            'salary_reported_updated' => $salary['reportedUpdated'] ?? null,
            'salary_min' => $range[0] ?? null,
            'salary_max' => $range[1] ?? null,
            'salary_note' => $salary['note'] ?? null,
            'salary_source' => $salary['source'] ?? null,
            'lecturer_mentions' => $university['lecturerMentionsOnPortal'] ?? null,
            'notes' => $university['notes'] ?? null,
        ];
    }

    /**
     * Some values were copied from Wikipedia tables with their cell markup
     * ('style="text-align:center;"|1978'): keep only the value.
     */
    private function clean(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = trim((string) $value);

        return str_contains($value, '|') ? trim((string) strrchr($value, '|'), '| ') : $value;
    }

    /**
     * @param  array<string, mixed>  $job
     * @return array<string, mixed>
     */
    private function job(array $job): array
    {
        return [
            'slug' => $job['id'],
            'university_slug' => $job['universityId'] ?? null,
            'university' => $job['university'],
            'title' => $job['title'],
            'department' => $job['department'] ?? null,
            'relevance' => $job['relevance'] ?? 'cse',
            'employment' => $job['employment'] ?? null,
            'posted_on' => $job['posted'] ?? null,
            'deadline' => $job['deadline'] ?? null,
            'deadline_note' => $job['deadlineNote'] ?? null,
            'requirements' => $job['requirements'] ?? [],
            'salary' => $job['salary'] ?? null,
            'url' => $job['url'] ?? null,
            'source' => $job['source'] ?? null,
            'application_status' => $job['applicationStatus'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $programme
     * @return array<string, mixed>
     */
    private function masters(array $programme, int $position): array
    {
        $columns = ['id', 'name', 'acronym', 'city', 'lat', 'lng', 'portal', 'deptPage', 'program', 'difficulty', 'applicationFee'];

        return [
            'slug' => $programme['id'],
            'name' => $programme['name'],
            'acronym' => $programme['acronym'],
            'city' => $programme['city'] ?? null,
            'lat' => $programme['lat'] ?? null,
            'lng' => $programme['lng'] ?? null,
            'portal' => $programme['portal'] ?? null,
            'dept_page' => $programme['deptPage'] ?? null,
            'program' => $programme['program'] ?? null,
            'difficulty' => (int) ($programme['difficulty'] ?? 3),
            'application_fee' => $programme['applicationFee'] ?? null,
            'details' => array_diff_key($programme, array_flip($columns)),
            'position' => $position,
        ];
    }
}
