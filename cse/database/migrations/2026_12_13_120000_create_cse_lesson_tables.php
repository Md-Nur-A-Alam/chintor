<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CSE Pathway lessons, in the "cse" database.
 *
 * cse_lessons           a lesson on a subject (today: Operating System):
 *                       lecture and teaching slides in Markdown.
 * cse_lesson_questions  its practice questions of eight kinds (mcq,
 *                       truefalse, short, written, numerical, output, viva,
 *                       demo). `answer` holds an option index, a boolean or
 *                       the model answer text, as JSON.
 */
return new class extends Migration
{
    protected $connection = 'cse';

    public function up(): void
    {
        Schema::connection('cse')->create('cse_lessons', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 30);
            $table->string('slug', 80);
            $table->string('title');
            $table->longText('lecture')->nullable();
            $table->longText('slides')->nullable();
            $table->unsignedSmallInteger('position')->default(0);

            $table->unique(['subject', 'slug']);
        });

        Schema::connection('cse')->create('cse_lesson_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lesson_id')->index();
            $table->string('ref', 40)->nullable();
            $table->string('type', 12);
            $table->unsignedTinyInteger('level')->default(1);
            $table->unsignedTinyInteger('marks')->nullable();
            $table->text('question');
            $table->json('options')->nullable();
            $table->json('answer')->nullable();
            $table->text('explanation')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
        });
    }

    public function down(): void
    {
        Schema::connection('cse')->dropIfExists('cse_lesson_questions');
        Schema::connection('cse')->dropIfExists('cse_lessons');
    }
};
