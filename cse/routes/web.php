<?php

use Cse\CseServiceProvider;
use Cse\Http\Controllers\BankController;
use Cse\Http\Controllers\LearnController;
use Cse\Http\Controllers\SiteController;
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
        Route::get('/', [SiteController::class, 'dashboard'])->name('dashboard');
        Route::get('/universities', [SiteController::class, 'universities'])->name('universities');
        Route::get('/jobs', [SiteController::class, 'jobs'])->name('jobs');
        Route::get('/masters', [SiteController::class, 'masters'])->name('masters');

        Route::get('/bank', [BankController::class, 'index'])->name('bank');
        Route::get('/bank/{topic:slug}', [BankController::class, 'topic'])->name('bank.topic');
        Route::get('/bank/{topic:slug}/practice', [BankController::class, 'practice'])->name('bank.practice');
        Route::get('/learn', [LearnController::class, 'index'])->name('learn');
        Route::get('/learn/{subject}/{lesson}', [LearnController::class, 'show'])->name('learn.show');
        Route::get('/archive', [BankController::class, 'archive'])->name('archive');

        Route::get('/language/{locale}', [SiteController::class, 'language'])
            ->whereIn('locale', SetLocale::LOCALES)
            ->name('language');
    });
