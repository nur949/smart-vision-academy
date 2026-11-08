<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\DeviceLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * One settings page that gathers password, notices, language, reading and devices.
 * Profile details stay on the profile page; device sign-out and daily MCQ notices use their own routes.
 */
class AccountController extends Controller
{
    public function settings(Request $request)
    {
        return view('student.account.settings', [
            'user' => $request->user(),
            'devices' => DeviceLimit::sessions($request->user()),
            'currentSession' => $request->session()->getId(),
        ]);
    }

    public function password(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            // Same strength as the profile form: letters and numbers on top of the defaults.
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()->letters()->numbers()],
        ]);

        $user = $request->user();
        $remembered = $request->cookies->has(Auth::guard('web')->getRecallerName());
        $user->forceFill(['password' => Hash::make($data['password']), 'remember_token' => Str::random(60)])->save();
        // New session id and remember cookie for this device; a lost or shared phone keeps neither.
        Auth::guard('web')->login($user, $remembered);
        $signedOut = DeviceLimit::logoutOthers($user, $request->session()->getId());
        ActivityLog::record('update', $user, 'Changed own password');

        return redirect()->route('student.settings')->with('success', $signedOut
            ? __('Password changed. Other devices were signed out.')
            : __('Password changed.'));
    }
}
