<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Student area: blocks suspended accounts. */
class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->status !== 'active') {
            Auth::guard('web')->logout();
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Your account is suspended. Please contact support.')], 403);
            }
            return redirect()->route('login')->withErrors(['login' => __('Your account is suspended. Please contact support.')]);
        }
        return $next($request);
    }
}
