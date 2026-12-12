<?php

use Cse\CseServiceProvider;
use Cse\Http\Controllers\AuthController;
use Cse\Http\Controllers\BankController;
use Cse\Http\Controllers\ExamController;
use Cse\Http\Controllers\GuideController;
use Cse\Http\Controllers\LearnController;
use Cse\Http\Controllers\Panel\ApplicationController;
use Cse\Http\Controllers\Panel\EventController;
use Cse\Http\Controllers\Panel\JobController;
use Cse\Http\Controllers\Panel\MaterialController;
use Cse\Http\Controllers\Panel\QuestionController;
use Cse\Http\Controllers\PracticeController;
use Cse\Http\Controllers\ProgressController;
use Cse\Http\Controllers\SearchController;
use Cse\Http\Controllers\SiteController;
use Cse\Http\Controllers\StudyController;
use Cse\Http\Middleware\Authenticate;
use Cse\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CSE Pathway routes (chintor.com/cse)
|--------------------------------------------------------------------------
|
| A separate site: every route sits under /cse and is named "cse.*".
| Nothing in Chintor links here; the address is typed by hand.
|
*/

Route::middleware(['web', SetLocale::class])
    ->prefix(CseServiceProvider::PREFIX)
    ->name('cse.')
    ->group(function (): void {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');

        Route::middleware(Authenticate::class)->group(function (): void {
            Route::get('/', [SiteController::class, 'dashboard'])->name('dashboard');
            Route::get('/universities', [SiteController::class, 'universities'])->name('universities');
            Route::get('/jobs', [SiteController::class, 'jobs'])->name('jobs');
            Route::get('/masters', [SiteController::class, 'masters'])->name('masters');

            Route::get('/bank', [BankController::class, 'index'])->name('bank');
            Route::get('/bank/{topic:slug}', [BankController::class, 'topic'])->name('bank.topic');
            Route::get('/bank/{topic:slug}/practice', [BankController::class, 'practice'])->name('bank.practice');
            Route::get('/learn', [LearnController::class, 'index'])->name('learn');
            Route::get('/learn/{subject}/{lesson}', [LearnController::class, 'show'])->name('learn.show');
            Route::get('/planner', [GuideController::class, 'planner'])->name('planner');
            Route::get('/planner/{subject}', [GuideController::class, 'plannerSubject'])->name('planner.show');
            Route::get('/topics', [GuideController::class, 'topics'])->name('topics');
            Route::get('/topics/{subject}', [GuideController::class, 'topicSubject'])->name('topics.show');
            Route::get('/prep/{track}', [GuideController::class, 'prep'])->whereIn('track', ['lecturer', 'masters'])->name('prep');
            Route::get('/notes/{note?}', [GuideController::class, 'notes'])->name('notes');
            Route::get('/materials', [GuideController::class, 'materials'])->name('materials');
            Route::get('/materials/{folder}/{file}', [GuideController::class, 'material'])->where(['folder' => '[a-z0-9-]+', 'file' => '[A-Za-z0-9._-]+\.pdf'])->name('materials.file');
            Route::get('/materials/{folder}/{file}/view', [GuideController::class, 'materialView'])->where(['folder' => '[a-z0-9-]+', 'file' => '[A-Za-z0-9._-]+\.pdf'])->name('materials.view');
            Route::get('/search', SearchController::class)->middleware('throttle:120,1')->name('search');
            Route::get('/archive', [BankController::class, 'archive'])->name('archive');
            Route::get('/review', [PracticeController::class, 'review'])->name('review');
            Route::get('/flashcards', [PracticeController::class, 'flashcards'])->name('flashcards');
            Route::get('/exam', [ExamController::class, 'index'])->name('exam');
            Route::post('/exam', [ExamController::class, 'store'])->name('exam.store');
            Route::get('/exam/{exam}', [ExamController::class, 'show'])->whereNumber('exam')->name('exam.show');
            Route::post('/exam/{exam}', [ExamController::class, 'submit'])->whereNumber('exam')->name('exam.submit');
            Route::get('/exam/{exam}/result', [ExamController::class, 'result'])->whereNumber('exam')->name('exam.result');

            Route::get('/applications', [ApplicationController::class, 'index'])->name('applications');
            Route::post('/applications', [ApplicationController::class, 'store'])->name('applications.store');
            Route::put('/applications/{application}', [ApplicationController::class, 'update'])->name('applications.update');
            Route::delete('/applications/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy');

            // Owner panel: uploads and edits.
            Route::prefix('panel')->name('panel.')->group(function (): void {
                Route::redirect('/', '/cse/panel/questions')->name('index');

                Route::get('/materials', [MaterialController::class, 'index'])->name('materials');
                Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
                Route::put('/materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
                Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');

                Route::get('/questions', [QuestionController::class, 'create'])->name('questions');
                Route::get('/questions/sample', [QuestionController::class, 'sample'])->name('questions.sample');
                Route::post('/questions/preview', [QuestionController::class, 'preview'])->name('questions.preview');
                Route::post('/questions/import', [QuestionController::class, 'import'])->name('questions.import');
                Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])->whereNumber('question')->name('questions.edit');
                Route::put('/questions/{question}', [QuestionController::class, 'update'])->whereNumber('question')->name('questions.update');
                Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->whereNumber('question')->name('questions.destroy');

                Route::get('/events', [EventController::class, 'index'])->name('events');
                Route::post('/events', [EventController::class, 'store'])->name('events.store');
                Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
                Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
                Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

                Route::get('/jobs', [JobController::class, 'index'])->name('jobs');
                Route::post('/jobs', [JobController::class, 'store'])->name('jobs.store');
                Route::get('/jobs/{job}/edit', [JobController::class, 'edit'])->name('jobs.edit');
                Route::put('/jobs/{job}', [JobController::class, 'update'])->name('jobs.update');
                Route::delete('/jobs/{job}', [JobController::class, 'destroy'])->name('jobs.destroy');
            });

            Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
            Route::put('/progress/{key}', [ProgressController::class, 'update'])->name('progress');
            Route::post('/attempts', [StudyController::class, 'attempt'])->middleware('throttle:120,1')->name('attempts');
            Route::put('/settings/goal', [StudyController::class, 'goal'])->name('settings.goal');
        });

        Route::get('/language/{locale}', [SiteController::class, 'language'])
            ->whereIn('locale', SetLocale::LOCALES)
            ->name('language');
    });
