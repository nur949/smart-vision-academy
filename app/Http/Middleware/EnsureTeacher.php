<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Teacher panel gate: active instructors and Super Admins only. Staff sign in
 * through the admin login, and two-step verification applies here too.
 */
class EnsureTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }
        if (! in_array($user->role, ['instructor', 'super_admin'], true) || $user->status !== 'active') {
            return $user->isStaff() ? redirect()->route('admin.dashboard') : redirect()->route('student.dashboard');
        }
        if ($user->hasTwoFactor() && ! $request->session()->get('2fa_passed')) {
            return redirect()->route('admin.2fa.challenge');
        }

        return $next($request);
    }
}
