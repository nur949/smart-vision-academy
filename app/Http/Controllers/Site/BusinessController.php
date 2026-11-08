<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BusinessApplication;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Open a business account: explains the employer portal and the teacher panel, and takes
 * a request from a learner. Staff approve by hand and set the account up the usual way.
 */
class BusinessController extends Controller
{
    public function show(Request $request)
    {
        $applications = $request->user()
            ? BusinessApplication::where('user_id', $request->user()->id)->latest('id')->limit(10)->get()
            : collect();

        return view('site.account.business', ['user' => $request->user(), 'applications' => $applications]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(BusinessApplication::TYPES))],
            'business_name' => 'required|string|min:2|max:150',
            'phone' => ['required', 'string', 'max:20', function ($a, $v, $fail) {
                if (! bd_phone($v)) {
                    $fail(__('Enter a valid Bangladeshi mobile number.'));
                }
            }],
            'details' => 'required|string|min:20|max:2000',
        ], [], [
            'type' => __('What do you need?'),
            'business_name' => __('Business or organisation name'),
            'phone' => __('Contact mobile'),
            'details' => __('About your business'),
        ]);

        $open = BusinessApplication::where('user_id', $user->id)->where('type', $data['type'])->whereIn('status', BusinessApplication::OPEN)->exists();
        if ($open) {
            return back()->withInput()->with('error', __('You already have a request of this type under review. We will contact you soon.'));
        }

        $application = BusinessApplication::create([
            'user_id' => $user->id,
            'type' => $data['type'],
            'business_name' => clean_dashes(trim($data['business_name'])),
            'phone' => bd_phone($data['phone']),
            'details' => clean_dashes(trim($data['details'])),
            'status' => 'new',
        ]);
        ActivityLog::record('create', $application, 'Business account request: '.$application->business_name);

        Notifier::staff($application->isEmployer() ? 'career' : 'coaching', 'Business account request: '.$application->business_name, [
            'Name' => $user->name,
            'Account mobile' => $user->phone,
            'Type' => BusinessApplication::TYPES[$application->type] ?? $application->type,
            'Business' => $application->business_name,
            'Phone' => $application->phone,
            'Details' => $application->details,
            'Review' => route('admin.resource.edit', ['business-applications', $application->id]),
        ], $user->email);

        return redirect()->route('business.apply')->with('success', __('Request sent. Our team will call you within two working days.'));
    }
}
