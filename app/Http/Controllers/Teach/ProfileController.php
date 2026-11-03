<?php

namespace App\Http\Controllers\Teach;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TeamMember;
use App\Support\Uploader;
use Illuminate\Http\Request;

/** A teacher keeps their own public profile up to date; the office decides when it goes live. */
class ProfileController extends Controller
{
    private const LISTS = ['expertise', 'experience', 'education', 'achievements'];

    public function edit(Request $request)
    {
        $profile = TeamMember::where('user_id', $request->user()->id)->first();

        return view('teach.profile', ['profile' => $profile, 'me' => $request->user()]);
    }

    public function update(Request $request)
    {
        $me = $request->user();
        $url = 'nullable|url:http,https|max:255';
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'designation' => 'nullable|string|max:160',
            'qualification' => 'nullable|string|max:200',
            'subjects' => 'nullable|string|max:255',
            'experience_years' => 'nullable|integer|min:0|max:60',
            'bio' => 'nullable|string|max:400',
            'about' => 'nullable|string|max:5000',
            'expertise' => 'nullable|string|max:2000',
            'experience' => 'nullable|string|max:3000',
            'education' => 'nullable|string|max:2000',
            'achievements' => 'nullable|string|max:2000',
            'facebook_url' => $url,
            'linkedin_url' => $url,
            'youtube_url' => $url,
            'website_url' => $url,
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:min_width=300,min_height=300',
        ]);

        $profile = TeamMember::firstOrNew(['user_id' => $me->id]);
        $isNew = ! $profile->exists;
        foreach (array_diff(array_keys($data), ['photo', ...self::LISTS]) as $field) {
            $value = is_string($data[$field]) ? clean_dashes(trim($data[$field])) : $data[$field];
            $profile->{$field} = $value === '' ? null : $value;
        }
        foreach (self::LISTS as $field) {
            $lines = preg_split('/\R/u', (string) ($data[$field] ?? ''));
            $profile->{$field} = array_values(array_filter(array_map(fn ($l) => clean_dashes(trim($l)), $lines), 'strlen')) ?: null;
        }
        if ($request->hasFile('photo')) {
            Uploader::delete($profile->photo);
            $profile->photo = Uploader::store($request->file('photo'), 'team');
        }
        if ($isNew) {
            // A new profile waits for the office to publish it from Faculty and team.
            $profile->forceFill(['group' => 'faculty', 'is_active' => false, 'show_profile' => true, 'sort_order' => 100]);
        }
        $profile->save();

        ActivityLog::record($isNew ? 'create' : 'update', $profile, 'Teacher updated their public profile');

        return redirect()->route('teach.profile')->with('success', $isNew
            ? __('Profile saved. The office will review and publish it.')
            : __('Profile saved.'));
    }
}
