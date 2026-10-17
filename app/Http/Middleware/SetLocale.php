<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public site and student panel default to Bangla with an English toggle
 * (cookie "locale"). The admin panel and the API stay in English.
 */
class SetLocale
{
    public const SUPPORTED = ['bn', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(config('app.admin_path').'*') || $request->is('api/*')) {
            app()->setLocale('en');
            return $next($request);
        }
        $locale = $request->cookie('locale');
        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = $request->user()?->locale ?: setting('default_locale', 'bn');
        }
        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'bn');
        return $next($request);
    }
}
