<?php

use App\Http\Controllers\Admin\AnalyticsSettingsController;
use App\Http\Controllers\Admin\AssessmentController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\Admin\BookFileController;
use App\Http\Controllers\Admin\BookReviewController as AdminBookReviewController;
use App\Http\Controllers\Admin\BulkImportController;
use App\Http\Controllers\Admin\CacheController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\ChatButtonSettingsController;
use App\Http\Controllers\Admin\ContactSettingsController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CourseBatchController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\CourseVariationController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryZoneController;
use App\Http\Controllers\Admin\Developer\DatabaseConsoleController;
use App\Http\Controllers\Admin\Developer\DeveloperController;
use App\Http\Controllers\Admin\Developer\ErrorLogController;
use App\Http\Controllers\Admin\Developer\SchemaController;
use App\Http\Controllers\Admin\Developer\StaffAccessController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\ExamAttemptController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\GuideController;
use App\Http\Controllers\Admin\HomePageController;
use App\Http\Controllers\Admin\LanguageController as AdminLanguageController;
use App\Http\Controllers\Admin\LeadController as AdminLeadController;
use App\Http\Controllers\Admin\LearningTopicController;
use App\Http\Controllers\Admin\LearningVideoController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MediaSettingsController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PaymentAccountController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ProgramController as AdminProgramController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\SalesSettingsController;
use App\Http\Controllers\Admin\TeacherController as AdminTeacherController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WebsiteSectionsController;
use App\Http\Controllers\Site\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Site\Account\ExamController as AccountExamController;
use App\Http\Controllers\Site\Account\LibraryController;
use App\Http\Controllers\Site\Account\LoginController as CustomerLoginController;
use App\Http\Controllers\Site\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Site\Account\PasswordResetRequestController;
use App\Http\Controllers\Site\Account\ProfileController;
use App\Http\Controllers\Site\Account\RegisterController;
use App\Http\Controllers\Site\ArenaController;
use App\Http\Controllers\Site\BookController;
use App\Http\Controllers\Site\BookReviewController;
use App\Http\Controllers\Site\CourseController;
use App\Http\Controllers\Site\EbookController;
use App\Http\Controllers\Site\EnrollmentController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\LeadController;
use App\Http\Controllers\Site\LearnController;
use App\Http\Controllers\Site\OlympiadController;
use App\Http\Controllers\Site\OrderController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ProgramController;
use App\Http\Controllers\Site\SitemapController;
use App\Http\Controllers\Site\TeacherController;
use App\Http\Middleware\AdminLanguage;
use App\Http\Middleware\CaptureMarketingAttribution;
use App\Support\Localization;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public, localized routes
|--------------------------------------------------------------------------
|
| Every public page is registered once per locale. Bangla (default) lives
| at the root ("/courses"), other locales under a prefix ("/en/courses")
| with a "{locale}." route-name prefix ("en.courses.index").
|
*/

$publicRoutes = function (): void {
    Route::get('/', HomeController::class)->name('home');

    // Course selling (switchable in admin → Settings → Website sections)
    Route::middleware('feature:courses')->group(function (): void {
        Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
        Route::get('/programs/{program}', [ProgramController::class, 'show'])->name('programs.show');

        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
        Route::get('/courses/{course}/enroll', [EnrollmentController::class, 'create'])->name('enrollments.create');
        Route::post('/courses/{course}/enroll', [EnrollmentController::class, 'store'])
            ->middleware('throttle:public-forms')
            ->name('enrollments.store');
        Route::get('/enrollments/{enrollment:ulid}', [EnrollmentController::class, 'success'])->name('enrollments.success');

        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show');

        Route::get('/start', [LeadController::class, 'create'])->name('start');
    });

    // Book shop (switchable in admin → Settings → Website sections)
    Route::middleware('feature:books')->group(function (): void {
        Route::get('/books', [BookController::class, 'index'])->name('books.index');
        Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
        Route::get('/books/{book}/order', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/books/{book}/coupon', [OrderController::class, 'checkCoupon'])->middleware('throttle:30,1')->name('orders.coupon');
        Route::post('/books/{book}/order', [OrderController::class, 'store'])
            ->middleware('throttle:public-forms')
            ->name('orders.store');
        Route::middleware(['auth:customer', 'customer'])->group(function (): void {
            Route::post('/books/{book}/reviews', [BookReviewController::class, 'store'])->middleware('throttle:public-forms')->name('books.reviews.store');
            Route::delete('/books/{book}/reviews', [BookReviewController::class, 'destroy'])->name('books.reviews.destroy');
        });
        Route::get('/orders/{order:ulid}', [OrderController::class, 'success'])->name('orders.success');
        Route::middleware(['auth:customer', 'customer'])->group(function (): void {
            Route::get('/orders/{order:ulid}/ebooks/{book}', [EbookController::class, 'read'])->name('ebooks.read');
            Route::get('/orders/{order:ulid}/ebooks/{book}/pdf', [EbookController::class, 'download'])->name('ebooks.download');
        });
        Route::get('/track-order', [OrderController::class, 'track'])
            ->middleware('throttle:public-forms')
            ->name('orders.track');
    });

    // Customer accounts: phone number + password only (email is just a
    // profile detail). Forgotten passwords are reset by staff on a call.
    Route::middleware('guest:customer')->group(function (): void {
        Route::get('/login', [CustomerLoginController::class, 'create'])->name('account.login');
        Route::post('/login', [CustomerLoginController::class, 'store'])->middleware('throttle:public-forms')->name('account.login.store');
        Route::get('/register', [RegisterController::class, 'create'])->name('account.register');
        Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:public-forms')->name('account.register.store');
        Route::get('/forgot-password', [CustomerLoginController::class, 'forgotPassword'])->name('account.password.request');
        Route::post('/forgot-password', [PasswordResetRequestController::class, 'store'])->middleware('throttle:public-forms')->name('account.password.email');
    });

    Route::middleware(['auth:customer', 'customer'])->prefix('account')->name('account.')->group(function (): void {
        Route::get('/', AccountDashboardController::class)->name('dashboard');
        Route::middleware('feature:books')->group(function (): void {
            Route::get('/orders', [AccountOrderController::class, 'index'])->name('orders.index');
            Route::post('/orders/claim', [AccountOrderController::class, 'claim'])->middleware('throttle:public-forms')->name('orders.claim');
            Route::get('/orders/{order:reference}', [AccountOrderController::class, 'show'])->name('orders.show');
            Route::get('/library', LibraryController::class)->name('library');
        });
        Route::get('/exams', AccountExamController::class)->middleware('feature:arena')->name('exams');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('security.update');
        Route::post('/logout', [CustomerLoginController::class, 'destroy'])->name('logout');
    });

    Route::post('/leads', [LeadController::class, 'store'])
        ->middleware('throttle:public-forms')
        ->name('leads.store');
    Route::get('/thank-you', [LeadController::class, 'thanks'])->name('leads.thanks');

    Route::get('/info/{page}', [PageController::class, 'show'])->name('pages.show');

    // Math Olympiad guide (past BdMO papers, analysis, topics)
    Route::get('/math-olympiad', [OlympiadController::class, 'index'])->name('olympiad.index');
    Route::get('/math-olympiad/analysis', [OlympiadController::class, 'analysis'])->name('olympiad.analysis');
    Route::get('/math-olympiad/questions', [OlympiadController::class, 'questions'])->name('olympiad.questions');
    Route::get('/math-olympiad/topic-map', [OlympiadController::class, 'topicMap'])->name('olympiad.topic-map');
    Route::get('/math-olympiad/learning-path', [OlympiadController::class, 'learningPath'])->name('olympiad.path');
    Route::get('/math-olympiad/report', [OlympiadController::class, 'report'])->name('olympiad.report');
    Route::get('/math-olympiad/roadmap', [OlympiadController::class, 'roadmap'])->name('olympiad.roadmap');
    Route::get('/math-olympiad/topics/{concept}', [OlympiadController::class, 'topic'])->name('olympiad.topics.show');
    Route::get('/math-olympiad/solutions/{code}', [OlympiadController::class, 'solution'])->name('olympiad.solutions.show');

    // Free learning: video library and Exam Arena (MCQ practice, no login)
    Route::get('/learn', [LearnController::class, 'index'])->middleware('feature:videos')->name('learn.index');

    Route::middleware('feature:arena')->group(function (): void {
        Route::get('/arena', [ArenaController::class, 'index'])->name('arena.index');
        Route::post('/arena/practice', [ArenaController::class, 'startPractice'])
            ->middleware('throttle:public-forms')
            ->name('arena.practice');
        Route::get('/arena/exams/{exam}', [ArenaController::class, 'showExam'])->name('arena.exams.show');
        Route::post('/arena/exams/{exam}/start', [ArenaController::class, 'startExam'])
            ->middleware('throttle:public-forms')
            ->name('arena.exams.start');
        Route::get('/arena/attempts/{attempt}', [ArenaController::class, 'show'])->name('arena.attempts.show');
        Route::post('/arena/attempts/{attempt}', [ArenaController::class, 'submit'])
            ->middleware('throttle:public-forms')
            ->name('arena.attempts.submit');
        Route::get('/arena/attempts/{attempt}/result', [ArenaController::class, 'result'])->name('arena.attempts.result');
    });

    if (! app()->isProduction()) {
        Route::view('/design-system', 'pages.design-system')->name('design-system');
    }
};

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

foreach (array_keys(Localization::supportedLocales()) as $locale) {
    $group = Route::middleware(["locale:{$locale}", CaptureMarketingAttribution::class]);

    if ($locale !== Localization::defaultLocale()) {
        $group->prefix($locale)->name("{$locale}.");
    }

    $group->group($publicRoutes);
}

/*
|--------------------------------------------------------------------------
| Admin panel (Bangla, with an English switch; staff sign in with phone + password)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(['locale:bn', AdminLanguage::class])->group(function (): void {
    Route::post('/language', AdminLanguageController::class)->name('language');

    Route::middleware('guest')->group(function (): void {
        // Staff sign in on the website's own login page; this address only forwards old bookmarks there.
        Route::get('/login', fn () => redirect()->route('account.login'))->name('login');
    });

    Route::middleware(['auth', 'staff'])->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/guide', GuideController::class)->name('guide');

        Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/summary', [NotificationController::class, 'summary'])->name('notifications.summary');
        Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

        // Reachable while viewing the panel as another staff member.
        Route::post('/impersonation/stop', [StaffAccessController::class, 'stopImpersonating'])->name('impersonation.stop');

        // Developer tools
        Route::middleware('can:developer.tools')->prefix('developer')->name('developer.')->group(function (): void {
            Route::get('/', [DeveloperController::class, 'index'])->name('index');
            Route::get('/guide', [DeveloperController::class, 'guide'])->name('guide');
            Route::get('/guide/git-hostinger', [DeveloperController::class, 'gitGuide'])->name('git-guide');
            Route::get('/database', [DatabaseConsoleController::class, 'show'])->name('database');
            Route::post('/database', [DatabaseConsoleController::class, 'run'])->name('database.run');
            Route::get('/schema', [SchemaController::class, 'show'])->name('schema');
            Route::get('/errors', [ErrorLogController::class, 'index'])->name('errors');
            Route::post('/errors/clear', [ErrorLogController::class, 'clear'])->name('errors.clear');
            Route::get('/staff', [StaffAccessController::class, 'index'])->name('staff');
            Route::post('/staff/{user}/impersonate', [StaffAccessController::class, 'impersonate'])->name('staff.impersonate');
            Route::post('/staff/{user}/reset-password', [StaffAccessController::class, 'resetPassword'])->name('staff.reset-password');
        });

        Route::resource('users', UserController::class)
            ->except('show')
            ->middleware('can:users.manage');

        Route::middleware('can:settings.manage')->prefix('settings')->name('settings.')->group(function (): void {
            Route::get('/contact', [ContactSettingsController::class, 'edit'])->name('contact.edit');
            Route::put('/contact', [ContactSettingsController::class, 'update'])->name('contact.update');
            Route::get('/media', [MediaSettingsController::class, 'edit'])->name('media.edit');
            Route::put('/media', [MediaSettingsController::class, 'update'])->name('media.update');
            Route::post('/media/test', [MediaSettingsController::class, 'test'])->name('media.test');
            Route::get('/sales', [SalesSettingsController::class, 'edit'])->name('sales.edit');
            Route::put('/sales', [SalesSettingsController::class, 'update'])->name('sales.update');
            Route::get('/website-sections', [WebsiteSectionsController::class, 'edit'])->name('website-sections.edit');
            Route::put('/website-sections', [WebsiteSectionsController::class, 'update'])->name('website-sections.update');
        });

        Route::middleware('can:marketing.settings')->prefix('settings')->name('settings.')->group(function (): void {
            Route::get('/analytics', [AnalyticsSettingsController::class, 'edit'])->name('analytics.edit');
            Route::put('/analytics', [AnalyticsSettingsController::class, 'update'])->name('analytics.update');
            Route::get('/chat-button', [ChatButtonSettingsController::class, 'edit'])->name('chat-button.edit');
            Route::put('/chat-button', [ChatButtonSettingsController::class, 'update'])->name('chat-button.update');
        });

        Route::resource('coupons', CouponController::class)->except('show')->middleware('can:coupons.manage');

        Route::post('cache/refresh', CacheController::class)->middleware('can:settings.manage')->name('cache.refresh');

        Route::middleware('can:settings.manage')->group(function (): void {
            Route::resource('payment-accounts', PaymentAccountController::class)->except('show');
            Route::resource('delivery-zones', DeliveryZoneController::class)->only(['store', 'update', 'destroy']);
        });

        Route::middleware('can:media.manage')->group(function (): void {
            Route::get('/media', [MediaController::class, 'index'])->name('media.index');
            Route::post('/media', [MediaController::class, 'store'])->name('media.store');
            Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
        });

        // Catalog
        Route::middleware('can:catalog.manage')->group(function (): void {
            Route::resource('programs', AdminProgramController::class)->except('show');
            Route::resource('courses', AdminCourseController::class)->except('show');
            Route::resource('courses.variations', CourseVariationController::class)->only(['store', 'update', 'destroy'])->scoped();
            Route::resource('courses.batches', CourseBatchController::class)->only(['store', 'update', 'destroy'])->scoped();
            Route::resource('teachers', AdminTeacherController::class)->except('show');
        });

        Route::patch('books/{book}/formats', [AdminBookController::class, 'updateFormats'])->middleware('can:books.manage')->name('books.formats');
        Route::resource('books', AdminBookController::class)->except('show')->middleware('can:books.manage');
        Route::get('book-reviews', [AdminBookReviewController::class, 'index'])->name('book-reviews.index')->middleware('can:books.manage');
        Route::put('book-reviews/{bookReview}', [AdminBookReviewController::class, 'update'])->name('book-reviews.update')->middleware('can:books.manage');
        Route::put('book-reviews/{bookReview}/reply', [AdminBookReviewController::class, 'reply'])->name('book-reviews.reply')->middleware('can:books.manage');
        Route::delete('book-reviews/{bookReview}', [AdminBookReviewController::class, 'destroy'])->name('book-reviews.destroy')->middleware('can:books.manage');
        Route::get('book-files', [BookFileController::class, 'index'])->name('book-files.index')->middleware('can:books.manage');
        Route::post('book-files', [BookFileController::class, 'store'])->name('book-files.store')->middleware('can:books.manage');
        Route::delete('book-files', [BookFileController::class, 'destroyAll'])->name('book-files.destroy-all')->middleware('can:books.manage');
        Route::delete('book-files/{bookFile}', [BookFileController::class, 'destroy'])->name('book-files.destroy')->middleware('can:books.manage');
        Route::get('bulk-import/{type}', [BulkImportController::class, 'show'])->name('bulk-import.show');
        Route::post('bulk-import/{type}', [BulkImportController::class, 'import'])->name('bulk-import.import');
        Route::get('bulk-import/{type}/sample.{format}', [BulkImportController::class, 'sample'])->name('bulk-import.sample');

        // Website: homepage builder and campaigns
        Route::middleware('can:homepage.manage')->group(function (): void {
            Route::get('/homepage', [HomePageController::class, 'edit'])->name('homepage.edit');
            Route::put('/homepage', [HomePageController::class, 'update'])->name('homepage.update');
            Route::resource('campaigns', CampaignController::class)->except('show');
        });

        // Learning: video library, question bank and Exam Arena
        Route::middleware('can:learning.manage')->group(function (): void {
            Route::resource('learning-topics', LearningTopicController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('learning-videos', LearningVideoController::class)->except('show');
            Route::resource('questions', QuestionController::class)->except('show');
            Route::resource('exams', ExamController::class)->except('show');
            Route::get('/exam-attempts', [ExamAttemptController::class, 'index'])->name('exam-attempts.index');
        });

        // Content
        Route::middleware('can:content.manage')->group(function (): void {
            Route::resource('pages', AdminPageController::class)->except('show');
            Route::resource('faqs', FaqController::class)->except('show');
            Route::resource('testimonials', TestimonialController::class)->except('show');
        });

        // Sales
        Route::middleware('can:leads.work')->group(function (): void {
            Route::get('/leads', [AdminLeadController::class, 'index'])->name('leads.index');
            Route::post('/leads/assign', [AdminLeadController::class, 'assign'])->name('leads.assign');
            Route::get('/leads/{lead}', [AdminLeadController::class, 'show'])->name('leads.show');
            Route::put('/leads/{lead}', [AdminLeadController::class, 'update'])->name('leads.update');
            Route::post('/leads/{lead}/activities', [AdminLeadController::class, 'storeActivity'])->name('leads.activities.store');
        });

        Route::middleware('can:assessments.manage')->group(function (): void {
            Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
            Route::get('/assessments/{assessment}/edit', [AssessmentController::class, 'edit'])->name('assessments.edit');
            Route::put('/assessments/{assessment}', [AssessmentController::class, 'update'])->name('assessments.update');
        });

        Route::middleware('can:enrollments.manage')->group(function (): void {
            Route::get('/enrollments', [AdminEnrollmentController::class, 'index'])->name('enrollments.index');
            Route::get('/enrollments/create', [AdminEnrollmentController::class, 'create'])->name('enrollments.create');
            Route::post('/enrollments', [AdminEnrollmentController::class, 'store'])->name('enrollments.store');
            Route::get('/enrollments/{enrollment}', [AdminEnrollmentController::class, 'show'])->name('enrollments.show');
            Route::put('/enrollments/{enrollment}', [AdminEnrollmentController::class, 'update'])->name('enrollments.update');
            Route::post('/enrollments/{enrollment}/payments', [AdminEnrollmentController::class, 'storePayment'])->name('enrollments.payments.store');
        });

        Route::middleware('can:orders.manage')->group(function (): void {
            Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
            Route::put('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::delete('/customers/{customer}/devices', [CustomerController::class, 'unlockDevices'])->name('customers.devices.destroy');
            Route::post('/customers/{customer}/password', [CustomerController::class, 'resetPassword'])->name('customers.password.reset');
        });

        Route::middleware('can:payments.verify')->group(function (): void {
            Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
            Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
        });
    });
});
