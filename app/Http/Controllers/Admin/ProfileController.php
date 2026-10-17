<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\QrMaker;
use App\Support\Totp;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $setup = null;
        if (! $user->hasTwoFactor()) {
            $secret = $request->session()->get('2fa_setup_secret') ?: Totp::secret();
            $request->session()->put('2fa_setup_secret', $secret);
            $uri = Totp::uri($secret, $user->email ?: $user->phone, setting('site_name', 'Smart Vision Academy'));
            $setup = ['secret' => $secret, 'qr' => QrMaker::dataUri($uri, 220)];
        }
        return view('admin.profile', compact('user', 'setup'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email,'.$user->id,
            'phone' => 'nullable|string|max:20|unique:users,phone,'.$user->id,
            'designation' => 'nullable|string|max:120',
            'bio' => 'nullable|string|max:2000',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'current_password' => 'nullable|required_with:password|current_password',
            'password' => ['nullable', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        $user->fill(collect($data)->only(['name', 'email', 'designation', 'bio'])->all());
        $user->phone = $data['phone'] ? (bd_phone($data['phone']) ?? $data['phone']) : null;
        if ($request->hasFile('avatar')) {
            Uploader::delete($user->avatar);
            $user->avatar = Uploader::store($request->file('avatar'), 'avatars');
        }
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            ActivityLog::record('password', $user, 'Changed own password');
        }
        $user->save();
        return back()->with('success', 'Profile saved.');
    }

    public function enableTwoFactor(Request $request)
    {
        $request->validate(['code' => 'required|string|max:10']);
        $secret = $request->session()->get('2fa_setup_secret');
        if (! $secret || ! Totp::verify($secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'The code did not match. Scan the QR code again and enter the current code.']);
        }
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('2fa_setup_secret');
        $request->session()->put('2fa_passed', true);
        ActivityLog::record('2fa', $user, 'Turned on two-step verification');
        return back()->with('success', 'Two-step verification is on. You will need a code from your app at every sign in.');
    }

    public function disableTwoFactor(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password']);
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        ActivityLog::record('2fa', $user, 'Turned off two-step verification');
        return back()->with('success', 'Two-step verification is off.');
    }
}
