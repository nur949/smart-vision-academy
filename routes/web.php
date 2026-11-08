<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Site;
use App\Http\Controllers\Student;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix(config('app.admin_path'))->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');

    Route::middleware('auth')->group(function () {
        Route::get('two-factor', [Admin\AuthController::class, 'challenge'])->name('2fa.challenge');
        Route::post('two-factor', [Admin\AuthController::class, 'verifyChallenge'])->name('2fa.verify')->middleware('throttle:10,1');
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
    });

    // Return from "sign in as": the session belongs to the other account here, so only auth applies.
    Route::post('impersonate/stop', [Admin\ImpersonationController::class, 'stop'])->name('impersonate.stop')->middleware('auth');

    Route::middleware(['auth', 'staff'])->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::post('impersonate/{user}', [Admin\ImpersonationController::class, 'start'])->name('impersonate')->middleware('throttle:20,1');
        Route::get('search', [Admin\SystemController::class, 'search'])->name('search');
        Route::get('file', [Admin\PaymentController::class, 'file'])->name('file');

        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::post('profile/two-factor', [Admin\ProfileController::class, 'enableTwoFactor'])->name('2fa.enable');
        Route::delete('profile/two-factor', [Admin\ProfileController::class, 'disableTwoFactor'])->name('2fa.disable');

        Route::middleware('perm:payments')->group(function () {
            Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments');
            Route::post('payments/order/{order}', [Admin\PaymentController::class, 'verifyOrder'])->name('payments.order');
            Route::post('payments/training/{registration}', [Admin\PaymentController::class, 'verifyTraining'])->name('payments.training');
        });

        Route::middleware('perm:students')->group(function () {
            Route::get('broadcast', [Admin\BroadcastController::class, 'form'])->name('broadcast');
            Route::post('broadcast', [Admin\BroadcastController::class, 'send'])->name('broadcast.send')->middleware('throttle:6,1');
            Route::resource('students', Admin\StudentController::class)->except('destroy')->parameters(['students' => 'student']);
        });

        Route::middleware('perm:enrollments')->group(function () {
            Route::get('enrollments', [Admin\EnrollmentController::class, 'index'])->name('enrollments.index');
            Route::get('enrollments/create', [Admin\EnrollmentController::class, 'create'])->name('enrollments.create');
            Route::post('enrollments', [Admin\EnrollmentController::class, 'store'])->name('enrollments.store');
            Route::get('enrollments/{enrollment}', [Admin\EnrollmentController::class, 'show'])->name('enrollments.show');
            Route::post('enrollments/{enrollment}/action', [Admin\EnrollmentController::class, 'action'])->name('enrollments.action');
        });

        Route::middleware('perm:questions')->group(function () {
            Route::get('questions/import', [Admin\QuestionImportController::class, 'form'])->name('questions.import');
            Route::post('questions/import', [Admin\QuestionImportController::class, 'import'])->name('questions.import.store');
            Route::get('questions/template', [Admin\QuestionImportController::class, 'template'])->name('questions.template');
            Route::get('questions/import/{token}', [Admin\QuestionImportController::class, 'preview'])->name('questions.import.preview')->where('token', '[A-Za-z0-9]{32}');
            Route::post('questions/import/{token}/confirm', [Admin\QuestionImportController::class, 'confirm'])->name('questions.import.confirm')->where('token', '[A-Za-z0-9]{32}');
            Route::post('questions/import/{token}/discard', [Admin\QuestionImportController::class, 'discard'])->name('questions.import.discard')->where('token', '[A-Za-z0-9]{32}');
            Route::post('questions/{question}/reviewed', [Admin\QuestionReviewController::class, 'markReviewed'])->name('questions.reviewed');
            Route::get('papers/{paper}/questions', [Admin\PaperQuestionController::class, 'index'])->name('papers.questions');
            Route::post('papers/{paper}/questions', [Admin\PaperQuestionController::class, 'attach'])->name('papers.questions.attach');
            Route::post('papers/{paper}/questions/update', [Admin\PaperQuestionController::class, 'update'])->name('papers.questions.update');
        });

        Route::middleware('perm:exams')->group(function () {
            Route::resource('exams', Admin\ExamController::class)->except('show');
            Route::get('exams/{exam}/questions', [Admin\ExamController::class, 'questions'])->name('exams.questions');
            Route::post('exams/{exam}/questions', [Admin\ExamController::class, 'attach'])->name('exams.attach');
            Route::post('exams/{exam}/questions/update', [Admin\ExamController::class, 'updateQuestions'])->name('exams.questions.update');
            Route::get('exams/{exam}/results', [Admin\ExamController::class, 'results'])->name('exams.results');
            Route::post('exams/{exam}/paper-import', [Admin\ExamController::class, 'paperImport'])->name('exams.paper');
            Route::post('exams/{exam}/publish', [Admin\ExamController::class, 'publish'])->name('exams.publish');
            Route::post('exams/{exam}/merit', [Admin\ExamController::class, 'merit'])->name('exams.merit');
            Route::get('attempts', [Admin\AttemptController::class, 'index'])->name('attempts.index');
            Route::get('attempts/{attempt}', [Admin\AttemptController::class, 'show'])->name('attempts.show');
            Route::post('attempts/{attempt}/mark', [Admin\AttemptController::class, 'mark'])->name('attempts.mark');
        });

        Route::middleware('perm:orders')->group(function () {
            Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
            Route::put('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
            Route::get('orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        });

        Route::middleware('perm:books')->group(function () {
            Route::get('stock', [Admin\StockController::class, 'index'])->name('stock.index');
            Route::post('stock', [Admin\StockController::class, 'adjust'])->name('stock.adjust');
        });

        Route::middleware('perm:resources')->group(function () {
            Route::resource('qr', Admin\QrController::class)->except('show')->parameters(['qr' => 'qr']);
            Route::get('qr/{qr}/download/{format}', [Admin\QrController::class, 'download'])->name('qr.download')->whereIn('format', ['png', 'svg']);
            Route::get('qr/{qr}/preview', [Admin\QrController::class, 'preview'])->name('qr.preview');
        });

        Route::get('import/{type}', [Admin\BulkImportController::class, 'form'])->name('import');
        Route::post('import/{type}', [Admin\BulkImportController::class, 'import'])->name('import.store');
        Route::get('import/{type}/template', [Admin\BulkImportController::class, 'template'])->name('import.template');

        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports')->middleware('perm:reports');

        Route::middleware('perm:settings')->group(function () {
            Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->name('settings');
            Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::post('settings-mail-test', [Admin\SettingController::class, 'testMail'])->name('settings.mail-test')->middleware('throttle:5,1');
        });

        Route::middleware('perm:users')->group(function () {
            Route::resource('users', Admin\UserController::class)->except('show');
            Route::post('users-matrix', [Admin\UserController::class, 'saveMatrix'])->name('users.matrix');
        });

        Route::get('activity', [Admin\SystemController::class, 'activity'])->name('activity')->middleware('perm:activity');

        Route::middleware('perm:backups')->group(function () {
            Route::get('backups', [Admin\SystemController::class, 'backups'])->name('backups.index');
            Route::post('backups', [Admin\SystemController::class, 'createBackup'])->name('backups.store')->middleware('throttle:6,1');
            Route::get('backups/{backup}/download', [Admin\SystemController::class, 'downloadBackup'])->name('backups.download');
            Route::post('backups/{backup}/restore', [Admin\SystemController::class, 'restoreBackup'])->name('backups.restore');
            Route::delete('backups/{backup}', [Admin\SystemController::class, 'deleteBackup'])->name('backups.destroy');
        });

        // Generic content resources (permission checked per resource).
        Route::get('r/{resource}', [Admin\ResourceController::class, 'index'])->name('resource.index');
        Route::get('r/{resource}/create', [Admin\ResourceController::class, 'create'])->name('resource.create');
        Route::post('r/{resource}', [Admin\ResourceController::class, 'store'])->name('resource.store');
        Route::get('r/{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->name('resource.edit');
        Route::put('r/{resource}/{id}', [Admin\ResourceController::class, 'update'])->name('resource.update');
        Route::delete('r/{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->name('resource.destroy');
        Route::post('r/{resource}/{id}/toggle', [Admin\ResourceController::class, 'toggle'])->name('resource.toggle');
    });
});

/*
|--------------------------------------------------------------------------
| Student and customer accounts
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [Site\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Site\AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');
    Route::post('auth/identify', [Site\AuthController::class, 'identify'])->name('auth.identify')->middleware('throttle:15,1');
    Route::post('auth/otp', [Site\AuthController::class, 'verifyOtp'])->name('auth.otp')->middleware('throttle:10,1');
    Route::post('auth/otp/resend', [Site\AuthController::class, 'resendOtp'])->name('auth.otp.resend')->middleware('throttle:5,1');
    Route::post('auth/password', [Site\AuthController::class, 'password'])->name('auth.password')->middleware('throttle:10,1');
    Route::post('auth/complete', [Site\AuthController::class, 'complete'])->name('auth.complete')->middleware('throttle:6,1');
    Route::get('auth/restart', [Site\AuthController::class, 'restart'])->name('auth.restart');
    Route::get('register', [Site\AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [Site\AuthController::class, 'register'])->name('register.submit')->middleware('throttle:6,1');
    Route::get('forgot-password', [Site\AuthController::class, 'showForgot'])->name('password.request');
    Route::post('forgot-password', [Site\AuthController::class, 'sendReset'])->name('password.email')->middleware('throttle:5,1');
    Route::post('forgot-password/phone', [Site\AuthController::class, 'sendPhoneReset'])->name('password.phone')->middleware('throttle:5,1');
    Route::post('forgot-password/phone/reset', [Site\AuthController::class, 'phoneReset'])->name('password.phone.reset')->middleware('throttle:6,1');
    Route::get('reset-password/{token}', [Site\AuthController::class, 'showReset'])->name('password.reset');
    Route::post('reset-password', [Site\AuthController::class, 'reset'])->name('password.update')->middleware('throttle:6,1');
});
Route::post('logout', [Site\AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->group(function () {
    Route::get('/', [Student\DashboardController::class, 'index'])->name('dashboard');
    Route::get('courses', [Student\LearningController::class, 'index'])->name('courses');
    Route::get('courses/{enrollment}', [Student\LearningController::class, 'course'])->name('courses.show');
    Route::get('lessons/{lesson}', [Student\LearningController::class, 'lesson'])->name('lessons.show');
    Route::post('lessons/{lesson}/complete', [Student\LearningController::class, 'complete'])->name('lessons.complete');
    Route::get('lessons/{lesson}/file', [Student\LearningController::class, 'file'])->name('lessons.file');
    Route::post('lessons/{lesson}/position', [Student\LearningController::class, 'position'])->name('lessons.position')->middleware('throttle:30,1');
    Route::get('materials/{material}', [Student\LearningController::class, 'material'])->name('materials.show');
    Route::post('courses/{enrollment}/discussion', [Student\LearningController::class, 'post'])->name('discussion.post')->middleware('throttle:10,1');
    Route::get('enrollments/{enrollment}/edit', [Student\DashboardController::class, 'editEnrollment'])->name('enrollments.edit');
    Route::put('enrollments/{enrollment}', [Student\DashboardController::class, 'updateEnrollment'])->name('enrollments.update');
    Route::get('classes', [Student\DashboardController::class, 'classes'])->name('classes');
    Route::get('materials', [Student\DashboardController::class, 'materials'])->name('materials');
    Route::get('exams', [Student\DashboardController::class, 'exams'])->name('exams');
    Route::get('orders', [Student\DashboardController::class, 'orders'])->name('orders');
    Route::get('notifications', [Student\DashboardController::class, 'notifications'])->name('notifications');
    Route::get('profile', [Student\DashboardController::class, 'profile'])->name('profile');
    Route::get('trainings', [Student\TrainingDashboardController::class, 'index'])->name('trainings');
    Route::get('trainings/{registration}/certificate', [Student\TrainingDashboardController::class, 'certificate'])->name('trainings.certificate');
    Route::put('profile', [Student\DashboardController::class, 'updateProfile'])->name('profile.update');
    Route::post('profile/devices/logout', [Student\DashboardController::class, 'logoutDevices'])->name('profile.devices.logout');
});

/*
|--------------------------------------------------------------------------
| Website
|--------------------------------------------------------------------------
*/
Route::get('/', [Site\HomeController::class, 'home'])->name('home');
Route::get('locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED, true), 404);
    if ($u = auth()->user()) {
        $u->forceFill(['locale' => $locale])->save();
    }
    $back = url()->previous();
    $to = str_starts_with($back, url('/')) ? $back : route('home');
    return redirect($to)->withCookie(cookie()->forever('locale', $locale, null, null, null, false));
})->name('locale');
Route::get('manifest.webmanifest', function () {
    $icon = icon_url() ?: asset('favicon.svg');
    return response()->json([
        'name' => setting('site_name', 'Smart Vision Academy'), 'short_name' => setting('site_short_name', 'Smart Vision'),
        'id' => '/', 'start_url' => '/?source=pwa', 'scope' => '/', 'display' => 'standalone', 'lang' => app()->getLocale(), 'background_color' => '#0A0118', 'theme_color' => '#0A0118',
        'description' => __('Nursing coaching, model tests and books from Smart Vision Academy.'),
        'shortcuts' => [
            ['name' => __('My dashboard'), 'url' => '/my'],
            ['name' => __('All courses'), 'url' => '/all-course'],
            ['name' => __('Question Bank & Practice'), 'url' => '/question-bank'],
        ],
        'icons' => [['src' => $icon, 'sizes' => '192x192 512x512', 'type' => str_ends_with($icon, '.svg') ? 'image/svg+xml' : 'image/png', 'purpose' => 'any']],
    ])->header('Content-Type', 'application/manifest+json')->header('Cache-Control', 'public, max-age=86400');
})->name('manifest');
Route::get('about', [Site\PageController::class, 'about'])->name('about');
Route::get('search', [Site\HomeController::class, 'search'])->name('search');
Route::get('nav/suggest', [Site\NavController::class, 'suggest'])->name('nav.suggest')->middleware('throttle:90,1');
Route::get('nav/cart', [Site\NavController::class, 'cart'])->name('nav.cart');
Route::post('nav/cart/remove', [Site\NavController::class, 'cartRemove'])->name('nav.cart.remove')->middleware('throttle:60,1');
Route::middleware('auth')->group(function () {
    Route::get('nav/notifications', [Site\NavController::class, 'notifications'])->name('nav.notifications');
    Route::post('nav/notifications/read', [Site\NavController::class, 'notificationsRead'])->name('nav.notifications.read');
});

Route::get('coaching', fn (\Illuminate\Http\Request $r) => redirect('/all-course'.($r->getQueryString() ? '?'.$r->getQueryString() : ''), 301));
Route::get('all-course', [Site\CourseController::class, 'index'])->name('courses.index');
Route::get('course/{slug}', fn (string $slug) => redirect()->route('courses.show', $slug, 301));
Route::get('shop', [Site\ShopController::class, 'index'])->name('books.index');
Route::get('book/{slug}', fn (string $slug) => redirect()->route('books.show', $slug, 301));
Route::get('faq', [Site\PageController::class, 'faq'])->name('faq');
Route::get('course-fees', [Site\CourseController::class, 'fees'])->name('courses.fees');
Route::get('courses/{slug}', [Site\CourseController::class, 'show'])->name('courses.show');
Route::post('courses/{slug}/review', [Site\CourseController::class, 'review'])->name('courses.review')->middleware(['auth', 'throttle:5,1']);
Route::get('courses/{slug}/enroll', [Site\CourseController::class, 'enroll'])->name('courses.enroll')->middleware('auth');
Route::post('courses/{slug}/enroll', [Site\CourseController::class, 'submitEnroll'])->name('courses.enroll.submit')->middleware(['auth', 'throttle:6,1']);

Route::get('publications', fn (\Illuminate\Http\Request $r) => redirect('/shop'.($r->getQueryString() ? '?'.$r->getQueryString() : ''), 301));
Route::get('books/{slug}', [Site\ShopController::class, 'show'])->name('books.show');
Route::get('cart', [Site\ShopController::class, 'cart'])->name('cart');
// Online payment (SSLCommerz). Callbacks come from the gateway: CSRF exempt, no session.
Route::post('payment/sslcommerz/success', [Site\PaymentController::class, 'success'])->name('payment.ssl.success');
Route::post('payment/sslcommerz/fail', [Site\PaymentController::class, 'fail'])->name('payment.ssl.fail');
Route::post('payment/sslcommerz/cancel', [Site\PaymentController::class, 'cancel'])->name('payment.ssl.cancel');
Route::post('payment/sslcommerz/ipn', [Site\PaymentController::class, 'ipn'])->name('payment.ssl.ipn');
Route::get('payment/done/{payment}', [Site\PaymentController::class, 'done'])->name('payment.done')->middleware('signed');
Route::get('pay/order/{order}', [Site\PaymentController::class, 'order'])->name('payment.order')->middleware('throttle:10,1');
Route::get('pay/enrollment/{enrollment}', [Site\PaymentController::class, 'enrollment'])->name('payment.enrollment')->middleware(['auth', 'throttle:10,1']);
Route::post('cart/add', [Site\ShopController::class, 'add'])->name('cart.add')->middleware('throttle:60,1');
Route::post('cart/update', [Site\ShopController::class, 'update'])->name('cart.update');
Route::get('checkout', [Site\ShopController::class, 'checkout'])->name('checkout');
Route::post('checkout', [Site\ShopController::class, 'placeOrder'])->name('checkout.place')->middleware('throttle:8,1');
Route::post('checkout/coupon', [Site\ShopController::class, 'coupon'])->name('checkout.coupon')->middleware('throttle:15,1');
Route::get('order/{order}/thank-you', [Site\ShopController::class, 'thanks'])->name('orders.thanks');
Route::get('track-order', [Site\ShopController::class, 'track'])->name('orders.track')->middleware('throttle:30,1');
Route::get('order/{order}/invoice', [Site\ShopController::class, 'invoice'])->name('orders.invoice')->middleware('throttle:30,1');

Route::get('practice', [Site\PracticeController::class, 'index'])->name('practice.index');
Route::prefix('question-bank')->name('qb.')->group(function () {
    Route::get('/', [Site\QbController::class, 'hub'])->name('hub');
    Route::get('papers', [Site\QbController::class, 'papers'])->name('papers');
    Route::get('institutions', [Site\QbController::class, 'institutions'])->name('institutions');
    Route::get('posts', [Site\QbController::class, 'posts'])->name('posts');
    Route::get('institutions/{slug}', [Site\QbController::class, 'browse'])->defaults('kind', 'institution')->name('institution');
    Route::get('posts/{slug}', [Site\QbController::class, 'browse'])->defaults('kind', 'post')->name('post');
    Route::get('model-tests', [Site\QbController::class, 'models'])->name('models');
    Route::get('gk', [Site\QbController::class, 'gk'])->name('gk');
    Route::get('subjects', [Site\QbController::class, 'subjects'])->name('subjects');
    Route::get('subjects/{id}', [Site\QbController::class, 'subject'])->whereNumber('id')->name('subject');
    Route::get('practice/fast', [Site\QbController::class, 'fast'])->name('fast');
    Route::get('practice/fast/run', [Site\QbController::class, 'fastRun'])->name('fast.run');
    Route::post('practice/answer/{question}', [Site\QbController::class, 'fastAnswer'])->name('fast.answer')->middleware('throttle:240,1');
    Route::get('paper/{slug}', [Site\QbController::class, 'paper'])->name('paper');
    Route::get('paper/{slug}/source', [Site\QbController::class, 'source'])->name('paper.source');
    Route::get('paper/{slug}/exam', [Site\QbController::class, 'paperIntro'])->name('paper.intro');
    Route::post('paper/{slug}/start', [Site\QbController::class, 'startPaper'])->name('paper.start')->middleware('throttle:12,1');
    Route::get('answers', [Site\QbController::class, 'answers'])->name('answers')->middleware('throttle:60,1');
    Route::get('answer/{question}', [Site\QbController::class, 'answers'])->name('answer')->middleware('throttle:120,1');
    Route::middleware('auth')->group(function () {
        Route::post('bookmark/{question}', [Site\QbController::class, 'bookmark'])->name('bookmark')->middleware('throttle:120,1');
        Route::post('read/{question}', [Site\QbController::class, 'read'])->name('read')->middleware('throttle:240,1');
        Route::post('study-ping', [Site\QbController::class, 'studyPing'])->name('ping')->middleware('throttle:qb-ping');
        Route::get('my/progress', [Site\QbController::class, 'myProgress'])->name('progress');
        Route::get('my/bookmarks', [Site\QbController::class, 'myBookmarks'])->name('bookmarks');
        Route::get('my/mistakes', [Site\QbController::class, 'myMistakes'])->name('mistakes');
        Route::post('paper/{slug}/like', [Site\QbController::class, 'like'])->name('paper.like')->middleware('throttle:60,1');
        Route::post('paper/{slug}/comment', [Site\QbController::class, 'comment'])->name('paper.comment')->middleware('throttle:20,1');
        Route::delete('paper/{slug}/comment/{comment}', [Site\QbController::class, 'deleteComment'])->name('paper.comment.delete');
    });
    Route::post('report/{question}', [Site\QbController::class, 'report'])->name('report')->middleware('throttle:20,1');
});
// The old year-wise bank now lives inside Question Bank & Practice; keep old links and bookmarks working.
Route::permanentRedirect('question-bank-subjects', 'question-bank/subjects')->name('practice.bank');
Route::post('practice', [Site\PracticeController::class, 'start'])->name('practice.start')->middleware(['auth', 'throttle:10,1']);
Route::get('tests', [Site\ExamController::class, 'index'])->name('exams.index');
Route::get('tests/{slug}', [Site\ExamController::class, 'show'])->name('exams.show');
Route::post('tests/{slug}/start', [Site\ExamController::class, 'start'])->name('exams.start')->middleware('throttle:12,1');
Route::get('tests/{slug}/merit', [Site\ExamController::class, 'merit'])->name('exams.merit');
Route::get('attempt/{token}', [Site\ExamController::class, 'take'])->name('exams.take');
Route::post('attempt/{token}/answer', [Site\ExamController::class, 'answer'])->name('exams.answer')->middleware('throttle:240,1');
Route::post('attempt/{token}/tab', [Site\ExamController::class, 'tabSwitch'])->name('exams.tab')->middleware('throttle:60,1');
Route::post('attempt/{token}/submit', [Site\ExamController::class, 'submit'])->name('exams.submit');
Route::get('result/{code}', [Site\ExamController::class, 'result'])->name('exams.result');
Route::get('result', [Site\ExamController::class, 'lookup'])->name('exams.lookup')->middleware('throttle:30,1');

Route::get('free-resources', [Site\ResourceController::class, 'index'])->name('resources.index');
Route::get('free-resources/{slug}', [Site\ResourceController::class, 'show'])->name('resources.show');
Route::get('free-resources/{slug}/file', [Site\ResourceController::class, 'file'])->name('resources.file');
Route::middleware('auth')->group(function () {
    Route::post('free-resources/{slug}/like', [Site\ResourceController::class, 'like'])->name('resources.like')->middleware('throttle:60,1');
    Route::post('free-resources/{slug}/comment', [Site\ResourceController::class, 'comment'])->name('resources.comment')->middleware('throttle:20,1');
    Route::delete('free-resources/{slug}/comment/{comment}', [Site\ResourceController::class, 'deleteComment'])->name('resources.comment.delete');
});
Route::get('q/{code}', [Site\ResourceController::class, 'qr'])->name('qr.go')->middleware('throttle:120,1');

Route::get('career', [Site\PageController::class, 'career'])->name('career');
Route::get('career/{slug}', [Site\PageController::class, 'careerPost'])->name('career.show');
Route::get('training', [Site\TrainingController::class, 'index'])->name('trainings.index');
Route::get('training/{slug}', [Site\TrainingController::class, 'show'])->name('trainings.show');
Route::get('training/{slug}/resources', [Site\TrainingController::class, 'resources'])->name('trainings.resources')->middleware('throttle:20,1');
Route::post('training/{slug}/register', [Site\TrainingController::class, 'register'])->name('trainings.register')->middleware(['auth', 'throttle:6,1']);
Route::post('training/{slug}/interest', [Site\TrainingController::class, 'interest'])->name('trainings.interest')->middleware('throttle:6,1');
Route::get('certificate/{no}', [Student\TrainingDashboardController::class, 'verify'])->name('certificates.verify');
Route::get('research-consultancy', [Site\PageController::class, 'research'])->name('research');
Route::get('services/{slug}', [Site\PageController::class, 'service'])->name('services.show');
Route::get('news-activities', [Site\MoreController::class, 'news'])->name('news.index');
Route::get('news-activities/{slug}', [Site\MoreController::class, 'newsShow'])->name('news.show');
Route::get('gk-affairs', [Site\GkAffairController::class, 'index'])->name('gk.index');
Route::get('gk-affairs/{slug}', [Site\GkAffairController::class, 'show'])->name('gk.show');
Route::get('official-links', [Site\MoreController::class, 'links'])->name('links.index');
Route::get('go/{slug}', [Site\MoreController::class, 'go'])->name('links.go');
Route::get('go/{slug}/qr', [Site\MoreController::class, 'qr'])->name('links.qr');
Route::get('notices', [Site\PageController::class, 'notices'])->name('notices.index');
Route::get('notices/{slug}', [Site\PageController::class, 'notice'])->name('notices.show');
Route::get('contact', [Site\PageController::class, 'contact'])->name('contact');
Route::post('inquiry', [Site\PageController::class, 'inquiry'])->name('inquiry')->middleware('throttle:6,1');
Route::get('sitemap.xml', [Site\PageController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [Site\PageController::class, 'robots'])->name('robots');

// Feature modules register their own routes in routes/modules/*.php.
foreach (glob(__DIR__.'/modules/*.php') ?: [] as $moduleRoutes) {
    require $moduleRoutes;
}

// CMS pages (privacy, terms, refund policy). Keep last.
Route::get('{slug}', [Site\PageController::class, 'page'])->where('slug', '[a-z0-9\-]+')->name('page');
