<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CSE Pathway question bank, in the "cse" database.
 *
 * cse_topics     the 19 subjects (bank IT, ICT, maths, English, GK ...),
 *                each with its lecture in Markdown.
 * cse_questions  every MCQ, one row each: topic, kind (curated, generated
 *                drill or real past question), level 1-3, question,
 *                options (JSON list), answer (index), explanation, and for a past
 *                question its source (name and link).
 */
return new class extends Migration
{
    protected $connection = 'cse';

    public function up(): void
    {
        Schema::connection('cse')->create('cse_topics', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->unsignedTinyInteger('weight')->default(2);
            $table->text('summary')->nullable();
            $table->longText('lecture')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::connection('cse')->create('cse_questions', function (Blueprint $table) {
            $table->id();
            $table->string('topic_slug', 60);
            $table->string('kind', 12)->default('curated');
            $table->unsignedTinyInteger('level')->default(1);
            $table->text('question');
            $table->json('options');
            $table->unsignedTinyInteger('answer');
            $table->text('explanation')->nullable();
            $table->string('exam')->nullable();
            $table->string('year', 12)->nullable();
            $table->string('source')->nullable();
            $table->text('source_url')->nullable();

            $table->index(['topic_slug', 'kind', 'level']);
            $table->index(['kind', 'year']);
        });
    }

    public function down(): void
    {
        Schema::connection('cse')->dropIfExists('cse_questions');
        Schema::connection('cse')->dropIfExists('cse_topics');
    }
};
