<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        if (Auth::check() && Auth::user()->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|string|max:190',
            'password' => 'required|string|max:200',
        ]);

        // Throttle per IP and per account, so attackers cannot rotate either one.
        $ipKey = 'admin-login-ip|'.$request->ip();
        $userKey = 'admin-login-user|'.Str::lower($data['email']);
        foreach ([$ipKey => 8, $userKey => 5] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                Log::warning('Admin login locked out', ['ip' => $request->ip(), 'login' => $data['email']]);
                throw ValidationException::withMessages([
                    'email' => 'Too many attempts. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minutes.',
                ]);
            }
        }

        $field = filter_var($data['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $login = $field === 'phone' ? (bd_phone($data['email']) ?? $data['email']) : $data['email'];
        $user = User::where($field, $login)->first();

        if (! $user || ! $user->isStaff() || ! Auth::validate([$field => $login, 'password' => $data['password']])) {
            RateLimiter::hit($ipKey, 900);
            RateLimiter::hit($userKey, 900);
            Log::notice('Admin login failed', ['ip' => $request->ip(), 'login' => $data['email']]);
            throw ValidationException::withMessages(['email' => 'These credentials do not match a staff account.']);
        }
        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['email' => 'This account is suspended.']);
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($userKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->hasTwoFactor()) {
            $request->session()->put('2fa_passed', false);
            return redirect()->route('admin.2fa.challenge');
        }

        ActivityLog::record('login', $user, 'Signed in to the admin panel');
        return redirect()->intended(route('admin.dashboard'));
    }

    public function challenge()
    {
        abort_unless(Auth::user()?->hasTwoFactor(), 404);
        return view('admin.auth.two-factor');
    }

    public function verifyChallenge(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->hasTwoFactor(), 404);
        $request->validate(['code' => 'required|string|max:10']);

        $key = '2fa|'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 6)) {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors(['email' => 'Too many wrong codes. Sign in again.']);
        }
        if (! Totp::verify($user->two_factor_secret, $request->input('code'))) {
            RateLimiter::hit($key, 600);
            return back()->withErrors(['code' => 'That code is not correct. Use the current 6-digit code from your app.']);
        }
        RateLimiter::clear($key);
        $request->session()->put('2fa_passed', true);
        ActivityLog::record('login', $user, 'Signed in with two-step verification');
        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        ActivityLog::record('logout', $request->user(), 'Signed out');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
