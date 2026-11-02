<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Support\Sanitizer;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class SettingController extends Controller
{
    /** Flatten a group's fields, including section-based groups. */
    protected function fields(array $group): array
    {
        if (isset($group['fields'])) {
            return $group['fields'];
        }
        return collect($group['sections'] ?? [])->flatMap(fn ($s) => $s['fields'])->all();
    }

    public function edit(string $group = 'general')
    {
        $groups = config('settings');
        abort_unless(isset($groups[$group]), 404);
        return view('admin.settings', [
            'groups' => $groups,
            'current' => $group,
            'group' => $groups[$group],
            'values' => Setting::pluck('value', 'key'),
        ]);
    }

    public function update(Request $request, string $group)
    {
        $groups = config('settings');
        abort_unless(isset($groups[$group]), 404);
        $fields = $this->fields($groups[$group]);

        $rules = [];
        foreach ($fields as $key => $f) {
            $rules[$key] = match ($f['type']) {
                'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:8192',
                'email' => 'nullable|email',
                'url' => 'nullable|url:http,https',
                'number' => 'nullable|numeric',
                default => 'nullable|string|max:20000',
            };
        }
        $request->validate($rules);

        $changed = [];
        foreach ($fields as $key => $f) {
            $current = Setting::firstOrNew(['key' => $key]);
            $old = $current->value;
            // Secret fields are never sent back to the browser, so an empty box means "keep the saved value".
            if (! empty($f['secret']) && ! $request->filled($key)) {
                if (! $request->boolean("remove_$key")) {
                    continue;
                }
                $current->value = null;
                $current->save();
                $changed[] = $key;
                continue;
            }
            switch ($f['type']) {
                case 'image':
                    if ($request->hasFile($key)) {
                        Uploader::delete($current->value);
                        $current->value = Uploader::store($request->file($key), 'settings');
                    } elseif ($request->boolean("remove_$key")) {
                        Uploader::delete($current->value);
                        $current->value = null;
                    } else {
                        continue 2;
                    }
                    break;
                case 'toggle':
                    $current->value = $request->boolean($key) ? '1' : '0';
                    break;
                case 'richtext':
                    $current->value = $request->filled($key) ? Sanitizer::html(clean_dashes((string) $request->input($key))) : null;
                    break;
                default:
                    $current->value = $request->filled($key) ? clean_dashes(trim((string) $request->input($key))) : null;
            }
            if ($old !== $current->value) {
                $changed[] = $key;
            }
            $current->save();
        }

        Cache::forget('site_settings');
        if ($changed) {
            ActivityLog::record('settings.update', null, 'Changed '.$groups[$group]['title'].' settings', ['fields' => $changed]);
        }
        return back()->with('success', $groups[$group]['title'].' settings saved.');
    }

    /** Send a test email to check SMTP and routing. */
    public function testMail(Request $request)
    {
        $request->validate(['to' => 'required|email']);
        try {
            Mail::raw('This is a test email from '.setting('site_name', 'Smart Vision Academy').' sent at '.now()->format('d M Y, h:i A').' (Dhaka time). If you can read this, outgoing email works.', fn ($m) => $m->to($request->input('to'))->subject('Test email'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Sending failed: '.$e->getMessage());
        }
        ActivityLog::record('settings.mail_test', null, 'Sent a test email to '.$request->input('to'));
        return back()->with('success', 'Test email sent to '.$request->input('to').' (mailer: '.config('mail.default').').');
    }
}
