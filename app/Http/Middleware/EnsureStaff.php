<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panel gate: active staff accounts only, and administrators with
 * two-step verification must have passed the code check this session.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isStaff() || $user->status !== 'active') {
            if ($user && ! $user->isStaff()) {
                return redirect()->route('student.dashboard');
            }
            Auth::logout();
            return redirect()->route('admin.login')->withErrors(['email' => __('Your account cannot access the admin panel.')]);
        }
        if ($user->hasTwoFactor() && ! $request->session()->get('2fa_passed') && ! $request->routeIs('admin.2fa.*')) {
            return redirect()->route('admin.2fa.challenge');
        }
        return $next($request);
    }
}
