<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Employer portal: signed-in employer accounts that are not suspended. */
class EnsureEmployer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isEmployer() || ! $user->employerProfile) {
            return redirect()->route('employer.register');
        }
        if ($user->status !== 'active' || $user->employerProfile->status === 'suspended') {
            abort(403, __('This employer account is suspended. Please contact the Academy.'));
        }

        return $next($request);
    }
}
