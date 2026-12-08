<?php

namespace App\Http\Controllers\Site\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Exam Arena sittings taken while signed in, newest first.
 */
class ExamController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('site.account.exams', [
            'attempts' => $request->user('customer')->examAttempts()->with('exam')->latest()->paginate(15),
        ]);
    }
}
