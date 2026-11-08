<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A super admin signs in as another account to see exactly what that person sees, then returns.
 * Only super admins may start it, never into another super admin, and both ends are logged.
 * The learner's device limit is not touched, so their own sessions stay signed in.
 */
class ImpersonationController extends Controller
{
    public const SESSION_KEY = 'impersonator_id';

    public function start(Request $request, User $user)
    {
        $admin = $request->user();
        abort_unless($admin->isSuperAdmin(), 403);
        abort_if($request->session()->has(self::SESSION_KEY), 403, 'Return to your own account first.');
        if ($user->id === $admin->id || $user->isSuperAdmin()) {
            return back()->with('error', 'You cannot sign in as this account.');
        }
        if ($user->status !== 'active') {
            return back()->with('error', 'This account is suspended. Activate it first.');
        }

        ActivityLog::record('impersonate.start', $user, "{$admin->name} signed in as {$user->name}");
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $admin->id);

        return redirect()->to($this->homeFor($user))->with('status', __('You are signed in as :name.', ['name' => $user->name]));
    }

    public function stop(Request $request)
    {
        $adminId = $request->session()->pull(self::SESSION_KEY);
        $admin = $adminId ? User::find($adminId) : null;
        abort_unless($admin && $admin->isSuperAdmin() && $admin->status === 'active', 403);

        $was = $request->user();
        Auth::login($admin);
        $request->session()->regenerate();
        // The super admin already passed two-step verification before starting.
        $request->session()->put('2fa_passed', true);
        ActivityLog::record('impersonate.stop', $was, "{$admin->name} returned from {$was?->name}");

        return redirect()->to($this->backFor($was))->with('success', 'Back in your own account.');
    }

    private function homeFor(User $user): string
    {
        return match (true) {
            $user->isStaff() && $user->role === 'instructor' && \Route::has('teach.dashboard') => route('teach.dashboard'),
            $user->isStaff() => route('admin.dashboard'),
            $user->isEmployer() && \Route::has('employer.dashboard') => route('employer.dashboard'),
            default => route('student.dashboard'),
        };
    }

    private function backFor(?User $user): string
    {
        if ($user && ! $user->isStaff() && ! $user->isEmployer()) {
            return route('admin.students.show', $user);
        }

        return $user && $user->isStaff() ? route('admin.users.index') : route('admin.dashboard');
    }
}
