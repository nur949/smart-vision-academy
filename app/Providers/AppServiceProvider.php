<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Page;
use App\Models\QuestionReport;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($path = config('app.public_path')) {
            $this->app->usePublicPath($path);
        }
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Feature modules ship their own lang/modules/<name>/bn.json next to the main file.
        foreach (glob(lang_path('modules/*'), GLOB_ONLYDIR) ?: [] as $dir) {
            $this->app['translator']->addJsonPath($dir);
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(90)->by($r->user()?->id ?: $r->ip()));
        // Own bucket: the default throttle key is shared per user, so answering questions would starve the heartbeat.
        RateLimiter::for('qb-ping', fn (Request $r) => Limit::perMinute(6)->by('qb-ping:'.($r->user()?->id ?: $r->ip())));

        // Every in-app notice a student gets is mirrored to their subscribed browsers.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, function ($event) {
            if ($event->channel !== 'database' || ! $event->notification instanceof \App\Notifications\StudentNotice || ! $event->notifiable instanceof \App\Models\User) {
                return;
            }
            try {
                \App\Services\WebPushService::toUser($event->notifiable, $event->notification->title, $event->notification->message, $event->notification->url);
            } catch (\Throwable $e) {
                report($e);
            }
        });

        // Daily 10 MCQ: in-app notices already went out; add browser push and, when the gateway is on, SMS.
        \Illuminate\Support\Facades\Event::listen(\App\Events\DailyMcqReady::class, function ($event) {
            try {
                $ids = \App\Models\User::where('daily_mcq_alerts', true)->pluck('id');
                \App\Services\WebPushService::toUsers($ids, 'Today\'s '.$event->questionCount.' MCQ are ready', 'Answer them in ten minutes and keep your streak going.', route('exampro.daily'));
                if (\App\Services\Sms::enabled() && (string) setting('sms_daily_mcq', '0') === '1') {
                    \App\Models\User::whereIn('id', $ids)->whereNotNull('phone')->pluck('phone')
                        ->each(fn ($phone) => \App\Services\Sms::send($phone, 'Smart Vision: today\'s '.$event->questionCount.' MCQ are ready. '.route('exampro.daily')));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        });

        View::composer('layouts.site', function ($view) {
            static $data = null;
            $data ??= [
                'navCategories' => Category::active()->ofType('course')->whereNull('parent_id')->with(['children' => fn ($q) => $q->active()])->ordered()->get(),
                'footerPages' => Page::where('is_active', true)->where('in_footer', true)->orderBy('title')->get(['title', 'slug']),
                'navFeatured' => \App\Models\Course::active()->where('is_featured', true)->whereNotNull('thumbnail')->ordered()->first(),
                'navBookCats' => Category::active()->ofType('book')->whereNull('parent_id')->ordered()->get(['id', 'name', 'slug']),
                'footerPayments' => \App\Models\PaymentMethod::where('is_active', true)->orderBy('sort_order')->get(['name', 'logo']),
            ];
            $view->with($data);
        });

        View::composer(['site.partials.page-hero', 'site.courses.show', 'site.exams.index', 'site.auth.*', 'site.pages.contact'], function ($view) {
            static $mosaic = null;
            $mosaic ??= \App\Models\Course::active()->whereNotNull('thumbnail')->orderByDesc('is_featured')->ordered()->limit(12)->pluck('thumbnail')->all();
            $view->with('heroMosaic', $mosaic);
        });

        View::composer('layouts.admin', function ($view) {
            $u = auth()->user();
            if (! $u) {
                return;
            }
            $badges = [];
            if ($u->hasPermission('payments') || $u->hasPermission('enrollments')) {
                $pending = Enrollment::forStaff($u)->whereIn('status', ['pending', 'correction'])->count();
                $badges['admin.enrollments.index'] = $pending;
                $badges['admin.payments'] = $pending + Order::where('payment_status', 'submitted')->whereNot('status', 'cancelled')->count();
            }
            if ($u->hasPermission('orders')) {
                $badges['admin.orders.index'] = Order::where('status', 'pending')->count();
            }
            if ($u->hasPermission('exams')) {
                $badges['admin.attempts.index'] = ExamAttempt::forStaff($u)->where('status', 'submitted')->count();
            }
            if ($u->hasPermission('inquiries')) {
                $badges['inquiries'] = Inquiry::where('status', 'new')->count();
            }
            if ($u->hasPermission('questions')) {
                $badges['question-reports'] = QuestionReport::where('status', 'open')->count();
            }
            $view->with('navBadges', $badges);
        });
    }
}
