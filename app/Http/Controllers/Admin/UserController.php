<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Staff accounts and the role permission matrix. */
class UserController extends Controller
{
    protected function staffRoles(): array
    {
        return collect(config('roles.roles'))->filter(fn ($r) => $r['staff'])->map(fn ($r) => $r['label'])->all();
    }

    public function index()
    {
        $users = User::staff()->orderByRaw("FIELD(role, 'super_admin') DESC")->orderBy('name')->get();
        $grants = User::grants();
        return view('admin.users.index', ['users' => $users, 'roles' => $this->staffRoles(), 'grants' => $grants, 'permissions' => config('roles.permissions')]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'content_manager', 'status' => 'active']), 'roles' => $this->staffRoles()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = new User($data);
        $user->role = $data['role'];
        $user->status = $data['status'];
        $user->password = Hash::make($data['password']);
        $user->save();
        ActivityLog::record('user.create', $user, "Created staff account {$user->name} ({$user->roleLabel()})");
        return redirect()->route('admin.users.index')->with('success', 'Staff account created.');
    }

    public function edit(User $user)
    {
        abort_unless($user->isStaff(), 404);
        return view('admin.users.form', ['user' => $user, 'roles' => $this->staffRoles()]);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);
        $data = $this->validated($request, $user);
        if ($user->id === $request->user()->id && ($data['role'] !== 'super_admin' || $data['status'] !== 'active')) {
            return back()->with('error', 'You cannot remove your own Super Admin access.');
        }
        if ($user->isSuperAdmin() && $data['role'] !== 'super_admin' && User::where('role', 'super_admin')->where('status', 'active')->count() <= 1) {
            return back()->with('error', 'At least one active Super Admin is required.');
        }
        $before = ['role' => $user->role, 'status' => $user->status];
        $user->fill(collect($data)->only(['name', 'email', 'phone', 'designation'])->all());
        $user->role = $data['role'];
        $user->status = $data['status'];
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        if ($request->boolean('reset_2fa')) {
            $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);
        }
        $user->save();
        ActivityLog::record('user.update', $user, "Updated staff {$user->name}", ['before' => $before, 'after' => ['role' => $user->role, 'status' => $user->status], 'password_reset' => ! empty($data['password']), '2fa_reset' => $request->boolean('reset_2fa')]);
        return redirect()->route('admin.users.index')->with('success', 'Staff account saved.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);
        if ($user->id === $request->user()->id || $user->isSuperAdmin()) {
            return back()->with('error', 'Super Admin accounts cannot be deleted here. Suspend instead.');
        }
        ActivityLog::record('user.delete', $user, "Deleted staff account {$user->name}");
        $user->delete();
        return back()->with('success', 'Staff account deleted.');
    }

    public function saveMatrix(Request $request)
    {
        $grants = [];
        foreach (array_keys($this->staffRoles()) as $role) {
            if ($role === 'super_admin') {
                continue;
            }
            $grants[$role] = array_values(array_intersect(array_keys(config('roles.permissions')), (array) $request->input("grants.$role", [])));
        }
        Setting::updateOrCreate(['key' => 'role_grants'], ['value' => json_encode($grants)]);
        Cache::forget('site_settings');
        ActivityLog::record('roles.update', null, 'Changed the role permission matrix', $grants);
        return back()->with('success', 'Role permissions saved.');
    }

    protected function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user?->id)],
            'designation' => 'nullable|string|max:120',
            'role' => ['required', Rule::in(array_keys($this->staffRoles()))],
            'status' => 'required|in:active,suspended',
            'password' => [$user ? 'nullable' : 'required', Password::min(10)->mixedCase()->numbers()],
        ]);
    }
}
