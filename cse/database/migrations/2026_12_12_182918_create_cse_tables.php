<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CSE Pathway (chintor.com/cse): a separate site for CSE lecturer jobs and
 * masters admission, in its own database (the "cse" connection). Nothing
 * here refers to Chintor's tables. Filled by `php artisan cse:import`.
 *
 * cse_universities  private universities: CSE department, careers page,
 *                   hiring windows, lecturer salary, location.
 * cse_jobs          open lecturer posts.
 * cse_job_history   past posts (which universities hire, and when).
 * cse_aggregators   job sites worth checking.
 * cse_masters       M.Sc. programmes at BUET, KUET, CUET and RUET.
 * cse_documents     the structured guides kept whole (prep maps, topic
 *                   list, planner, notes, profile, ...), one row per key.
 */
return new class extends Migration
{
    protected $connection = 'cse';

    public function up(): void
    {
        Schema::connection('cse')->create('cse_universities', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name');
            $table->string('acronym', 40);
            $table->string('established', 10)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('division', 40)->nullable()->index();
            $table->string('type', 40)->nullable();
            $table->string('website')->nullable();
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->boolean('location_approx')->default(false);
            $table->boolean('has_cse')->default(true)->index();
            $table->unsignedTinyInteger('tier')->default(3)->index();
            $table->string('career_portal')->nullable();
            $table->boolean('website_reachable')->default(true);
            $table->json('circular_channels')->nullable();
            $table->json('likely_windows')->nullable();
            $table->unsignedInteger('salary_reported')->nullable();
            $table->string('salary_reported_updated', 60)->nullable();
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->text('salary_note')->nullable();
            $table->text('salary_source')->nullable();
            $table->unsignedSmallInteger('lecturer_mentions')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::connection('cse')->create('cse_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('university_slug', 80)->nullable()->index();
            $table->string('university');
            $table->string('title');
            $table->string('department')->nullable();
            $table->string('relevance', 20)->default('cse');
            $table->string('employment')->nullable();
            $table->date('posted_on')->nullable();
            $table->date('deadline')->nullable()->index();
            $table->text('deadline_note')->nullable();
            $table->json('requirements')->nullable();
            $table->text('salary')->nullable();
            $table->string('url', 500)->nullable();
            $table->string('source')->nullable();
            $table->text('application_status')->nullable();
            $table->timestamps();
        });

        Schema::connection('cse')->create('cse_job_history', function (Blueprint $table) {
            $table->id();
            $table->string('university');
            $table->string('title');
            $table->string('posted', 40)->nullable();
            $table->string('deadline', 40)->nullable();
            $table->string('url', 500)->nullable();
            $table->timestamps();
        });

        Schema::connection('cse')->create('cse_aggregators', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url', 500);
            $table->text('tip')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::connection('cse')->create('cse_masters', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name');
            $table->string('acronym', 20);
            $table->string('city', 80)->nullable();
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->string('portal')->nullable();
            $table->string('dept_page')->nullable();
            $table->string('program')->nullable();
            $table->unsignedTinyInteger('difficulty')->default(3);
            $table->unsignedInteger('application_fee')->nullable();
            $table->json('details');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::connection('cse')->create('cse_documents', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->json('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['cse_documents', 'cse_masters', 'cse_aggregators', 'cse_job_history', 'cse_jobs', 'cse_universities'] as $table) {
            Schema::connection('cse')->dropIfExists($table);
        }
    }
};
