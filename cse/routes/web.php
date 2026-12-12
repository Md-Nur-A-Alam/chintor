<?php

use Cse\CseServiceProvider;
use Cse\Http\Controllers\AuthController;
use Cse\Http\Controllers\BankController;
use Cse\Http\Controllers\GuideController;
use Cse\Http\Controllers\LearnController;
use Cse\Http\Controllers\ProgressController;
use Cse\Http\Controllers\SiteController;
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
            Route::get('/archive', [BankController::class, 'archive'])->name('archive');

            Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
            Route::put('/progress/{key}', [ProgressController::class, 'update'])->name('progress');
        });

        Route::get('/language/{locale}', [SiteController::class, 'language'])
            ->whereIn('locale', SetLocale::LOCALES)
            ->name('language');
    });
