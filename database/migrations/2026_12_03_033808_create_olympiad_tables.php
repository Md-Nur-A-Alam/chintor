<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Past Bangladesh Mathematical Olympiad (BdMO) questions for the Math
 * Olympiad guide, imported from database/data/bdmo-questions.json by
 * `php artisan chintor:import-olympiad`.
 *
 * olympiad_questions          one printed question (Bangla + English text,
 *                             figures, paper details).
 * olympiad_question_concepts  its analysis concepts (App\Support\OlympiadConcepts),
 *                             the main idea flagged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('olympiad_questions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->unsignedSmallInteger('year')->index();
            $table->string('category', 20)->index();
            $table->string('round', 20)->index();
            $table->string('set_key', 60)->nullable();
            $table->json('set_name')->nullable();
            $table->date('paper_date')->nullable();
            $table->unsignedSmallInteger('number');
            $table->unsignedSmallInteger('marks')->nullable();
            $table->text('text_bn')->nullable();
            $table->text('text_en')->nullable();
            $table->json('figures')->nullable();
            $table->string('main_concept', 20)->nullable()->index();
            $table->string('area', 10)->nullable()->index();
            $table->json('same_as')->nullable();
            $table->text('note')->nullable();
            $table->string('review', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('olympiad_question_concepts', function (Blueprint $table) {
            $table->foreignId('olympiad_question_id')->constrained()->cascadeOnDelete();
            $table->string('concept', 20)->index();
            $table->boolean('is_main')->default(false);
            $table->primary(['olympiad_question_id', 'concept']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('olympiad_question_concepts');
        Schema::dropIfExists('olympiad_questions');
    }
};
