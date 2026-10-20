<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Otp;
use App\Services\Sms;
use App\Support\DeviceLimit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/** Student and customer accounts: sign in with mobile or email. */
class AuthController extends Controller
{
    /** Unified sign-in / sign-up: one field (email or phone), then OTP or password, then name for new users. */
    public function showLogin(Request $request)
    {
        $state = $request->session()->get('auth_flow');
        $step = $state['step'] ?? 'identify';

        return view('site.auth.login', ['step' => $step, 'state' => $state ?? []]);
    }

    public function identify(Request $request)
    {
        $data = $request->validate(['identifier' => 'required|string|max:190'], [], ['identifier' => __('Email or phone number')]);
        $raw = trim($data['identifier']);
        $isEmail = (bool) filter_var($raw, FILTER_VALIDATE_EMAIL);
        $value = $isEmail ? Str::lower($raw) : bd_phone($raw);
        if (! $value) {
            throw ValidationException::withMessages(['identifier' => __('Enter a valid email or Bangladeshi mobile number, for example 01712345678.')]);
        }
        $user = User::where($isEmail ? 'email' : 'phone', $value)->first();
        $flow = ['type' => $isEmail ? 'email' : 'phone', 'value' => $value, 'exists' => (bool) $user];

        if (! $isEmail && Sms::enabled()) {
            $wait = Otp::send($value);
            $flow['step'] = 'otp';
            $request->session()->put('auth_flow', $flow);

            return redirect()->route('login')->with('status', $wait ? __('Please wait :sec seconds before asking for a new code.', ['sec' => $wait]) : __('We sent a 6-digit code to :phone.', ['phone' => $value]));
        }
        $flow['step'] = $user ? 'password' : 'register';
        $request->session()->put('auth_flow', $flow);

        return redirect()->route('login');
    }

    public function verifyOtp(Request $request)
    {
        $flow = $request->session()->get('auth_flow');
        abort_unless(($flow['step'] ?? null) === 'otp', 419);
        $data = $request->validate(['code' => 'required|digits:6']);
        if (! Otp::verify($flow['value'], $data['code'])) {
            throw ValidationException::withMessages(['code' => __('The code is wrong or has expired.')]);
        }
        $user = User::where('phone', $flow['value'])->first();
        if ($user) {
            $request->session()->forget('auth_flow');

            return $this->finishLogin($request, $user, true);
        }
        $request->session()->put('auth_flow', ['step' => 'name', 'verified' => true] + $flow);

        return redirect()->route('login');
    }

    public function resendOtp(Request $request)
    {
        $flow = $request->session()->get('auth_flow');
        abort_unless(($flow['step'] ?? null) === 'otp', 419);
        $wait = Otp::send($flow['value']);

        return redirect()->route('login')->with('status', $wait ? __('Please wait :sec seconds before asking for a new code.', ['sec' => $wait]) : __('We sent a new code to :phone.', ['phone' => $flow['value']]));
    }

    public function password(Request $request)
    {
        $flow = $request->session()->get('auth_flow');
        abort_unless(($flow['step'] ?? null) === 'password', 419);
        $request->merge(['login' => $flow['value']]);
        $response = $this->attemptLogin($request);
        $request->session()->forget('auth_flow');

        return $response;
    }

    /** New account: name (plus password when the number was not verified by OTP). */
    public function complete(Request $request)
    {
        $flow = $request->session()->get('auth_flow');
        abort_unless(in_array($flow['step'] ?? null, ['register', 'name'], true), 419);
        $needsPassword = empty($flow['verified']);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => $flow['type'] === 'email' ? 'required|string|max:20' : 'nullable',
            'password' => $needsPassword ? ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()] : 'nullable',
        ]);
        $phone = $flow['type'] === 'phone' ? $flow['value'] : bd_phone($data['phone'] ?? '');
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('Enter a valid Bangladeshi mobile number, for example 01712345678.')]);
        }
        if (User::where('phone', $phone)->exists() || ($flow['type'] === 'email' && User::where('email', $flow['value'])->exists())) {
            $request->session()->forget('auth_flow');

            return redirect()->route('login')->with('error', __('An account already exists. Please sign in.'));
        }
        $user = User::create([
            'name' => clean_dashes($data['name']), 'phone' => $phone, 'email' => $flow['type'] === 'email' ? $flow['value'] : null,
            'password' => Hash::make($data['password'] ?? Str::random(32)), 'role' => 'student', 'status' => 'active',
            'locale' => app()->getLocale(),
        ]);
        $request->session()->forget('auth_flow');
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('student.dashboard'))->with('success', __('Welcome, :name!', ['name' => $user->name]));
    }

    public function restart(Request $request)
    {
        $request->session()->forget('auth_flow');

        return redirect()->route('login');
    }

    /** Shared ending for every successful sign-in. */
    protected function finishLogin(Request $request, User $user, bool $remember = false)
    {
        if ($user->status !== 'active') {
            return redirect()->route('login')->with('error', __('Your account is suspended. Please contact support.'));
        }
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        if ($user->isStaff()) {
            if ($user->hasTwoFactor()) {
                $request->session()->put('2fa_passed', false);

                return redirect()->route('admin.2fa.challenge');
            }

            return redirect()->intended(route('admin.dashboard'));
        }
        if (DeviceLimit::enforce($user, $request->session()->getId()) > 0) {
            session()->flash('status', __('You were signed out on your oldest device. One account can stay logged in on :n devices.', ['n' => (int) setting('max_devices', 2)]));
        }

        return redirect()->intended(route('student.dashboard'));
    }

    public function login(Request $request)
    {
        $response = $this->attemptLogin($request);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect' => $response->getTargetUrl()]);
        }

        return $response;
    }

    protected function attemptLogin(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:190', 'password' => 'required|string|max:200']);
        $key = 'login|'.Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['login' => __('Too many attempts. Try again in :n minutes.', ['n' => num((int) ceil(RateLimiter::availableIn($key) / 60))])]);
        }
        $isEmail = filter_var($data['login'], FILTER_VALIDATE_EMAIL);
        $credentials = $isEmail ? ['email' => $data['login']] : ['phone' => bd_phone($data['login']) ?? $data['login']];
        $credentials['password'] = $data['password'];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 600);
            throw ValidationException::withMessages(['login' => __('Mobile/email or password is not correct.')]);
        }
        RateLimiter::clear($key);
        $user = Auth::user();
        if ($user->status !== 'active') {
            Auth::logout();
            throw ValidationException::withMessages(['login' => __('Your account is suspended. Please contact support.')]);
        }
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        if ($user->isStaff()) {
            if ($user->hasTwoFactor()) {
                $request->session()->put('2fa_passed', false);

                return redirect()->route('admin.2fa.challenge');
            }

            return redirect()->intended(route('admin.dashboard'));
        }
        if (DeviceLimit::enforce($user, $request->session()->getId()) > 0) {
            session()->flash('status', 'You were signed out on your oldest device. One account can stay logged in on '.(int) setting('max_devices', 2).' devices.');
        }

        return redirect()->intended(route('student.dashboard'));
    }

    public function showRegister()
    {
        return redirect()->route('login');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:190|unique:users,email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'agree' => 'accepted',
        ], ['agree.accepted' => __('Please accept the terms to continue.')]);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('Enter a valid Bangladeshi mobile number, for example 01712345678.')]);
        }
        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => __('This mobile number already has an account. Log in instead.')]);
        }
        $user = User::create([
            'name' => clean_dashes($data['name']), 'phone' => $phone, 'email' => $data['email'] ?? null,
            'password' => Hash::make($data['password']), 'role' => 'student', 'status' => 'active',
        ]);
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('student.dashboard'))->with('success', __('Welcome to :site, :name.', ['site' => setting('site_name', 'Smart Vision Academy'), 'name' => $user->name]));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot(Request $request)
    {
        return view('site.auth.forgot', ['pwreset' => $request->session()->get('pwreset')]);
    }

    /** Password recovery by mobile OTP for phone-based accounts. */
    public function sendPhoneReset(Request $request)
    {
        $data = $request->validate(['phone' => 'required|string|max:20']);
        $phone = bd_phone($data['phone']);
        if ($phone && User::where('phone', $phone)->where('role', 'student')->exists()) {
            Otp::send($phone);
        }
        // Same screen and message whether or not the number has an account (no discovery).
        $request->session()->put('pwreset', ['phone' => $phone ?: '', 'step' => 'reset']);

        return redirect()->route('password.request')->with('status', __('If an account uses that number, a 6-digit code is on its way.'));
    }

    public function phoneReset(Request $request)
    {
        $flow = $request->session()->get('pwreset');
        abort_unless(($flow['step'] ?? null) === 'reset', 419);
        $data = $request->validate([
            'code' => 'required|digits:6',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        $user = User::where('phone', $flow['phone'])->where('role', 'student')->first();
        if (! $user || ! Otp::verify($flow['phone'], $data['code'])) {
            throw ValidationException::withMessages(['code' => __('The code is wrong or has expired.')]);
        }
        $user->forceFill(['password' => Hash::make($data['password']), 'remember_token' => Str::random(60)])->save();
        $request->session()->forget('pwreset');

        return $this->finishLogin($request, $user, true);
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        // Same message whether or not the email exists (no account discovery).
        return back()->with('status', __('If an account uses that email, a reset link is on its way. Check your inbox and spam folder.'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('site.auth.reset', ['token' => $token, 'email' => $request->get('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required', 'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __('Password changed. You can log in now.'))
            : back()->withErrors(['email' => __($status)]);
    }
}
