<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CSE Pathway study record, in the "cse" database.
 *
 * cse_attempts  every answer the owner gives (bank or lesson question):
 *               right or wrong, when, and in which mode. Feeds the
 *               dashboard (streak, accuracy, heatmap, weak topics).
 * cse_reviews   the spaced-repetition queue: a wrongly answered question
 *               comes back after 1, 3, 7 and 21 days until it is right
 *               four times in a row.
 * cse_exams     mock exams: the settings, the questions drawn, the answers
 *               given and the score.
 * cse_admins    gains the daily question goal and the last page studied.
 */
return new class extends Migration
{
    protected $connection = 'cse';

    public function up(): void
    {
        Schema::connection('cse')->create('cse_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->string('question_type', 10);
            $table->unsignedBigInteger('question_id');
            $table->string('topic_slug', 60)->nullable();
            $table->boolean('correct');
            $table->string('mode', 12)->default('practice');
            $table->dateTime('answered_at');

            $table->index(['admin_id', 'answered_at']);
            $table->index(['admin_id', 'topic_slug']);
            $table->index(['admin_id', 'question_type', 'question_id']);
        });

        Schema::connection('cse')->create('cse_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->string('question_type', 10);
            $table->unsignedBigInteger('question_id');
            $table->string('topic_slug', 60)->nullable();
            $table->unsignedTinyInteger('box')->default(1);
            $table->date('due_on');
            $table->timestamps();

            $table->unique(['admin_id', 'question_type', 'question_id']);
            $table->index(['admin_id', 'due_on']);
        });

        Schema::connection('cse')->create('cse_exams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->index();
            $table->json('settings');
            $table->json('questions');
            $table->json('answers')->nullable();
            $table->unsignedSmallInteger('correct')->nullable();
            $table->unsignedSmallInteger('wrong')->nullable();
            $table->decimal('score', 7, 2)->nullable();
            $table->dateTime('started_at');
            $table->dateTime('ends_at');
            $table->dateTime('finished_at')->nullable();
        });

        Schema::connection('cse')->table('cse_admins', function (Blueprint $table) {
            $table->unsignedSmallInteger('daily_goal')->default(40);
            $table->json('last_study')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('cse')->table('cse_admins', function (Blueprint $table) {
            $table->dropColumn(['daily_goal', 'last_study']);
        });
        Schema::connection('cse')->dropIfExists('cse_exams');
        Schema::connection('cse')->dropIfExists('cse_reviews');
        Schema::connection('cse')->dropIfExists('cse_attempts');
    }
};
