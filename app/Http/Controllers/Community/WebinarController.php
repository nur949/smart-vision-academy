<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Webinar;
use App\Models\WebinarRegistration;
use App\Notifications\StudentNotice;
use Illuminate\Http\Request;

class WebinarController extends Controller
{
    public function index()
    {
        $upcoming = Webinar::active()->upcoming()->withCount('registrations')->get()->reject->isPast()->values();
        $past = Webinar::active()->where('starts_at', '<', now())->orderByDesc('starts_at')->paginate(9);
        $past->setCollection($past->getCollection()->filter->isPast()->values());

        return view('site.community.webinars.index', compact('upcoming', 'past'));
    }

    public function show(Request $request, string $slug)
    {
        $webinar = Webinar::active()->where('slug', $slug)->firstOrFail();
        $registration = $this->registrationFor($request, $webinar);
        $count = $webinar->registrations()->count();
        $more = Webinar::active()->upcoming()->where('id', '!=', $webinar->id)->limit(3)->get();

        return view('site.community.webinars.show', compact('webinar', 'registration', 'count', 'more'));
    }

    public function register(Request $request, string $slug)
    {
        $webinar = Webinar::active()->where('slug', $slug)->firstOrFail();
        if (! $webinar->canRegister()) {
            return back()->with('error', __('Registration for this webinar is closed.'));
        }
        if ($request->filled('website')) {
            return back();
        }

        $user = $request->user();
        $rules = ['email' => 'nullable|email|max:150'];
        if (! $user || ! $user->phone) {
            $rules['phone'] = ['required', 'string', 'max:20', 'regex:/^(\+?88)?01[3-9]\d{8}$/'];
        }
        if (! $user) {
            $rules['name'] = 'required|string|max:120';
        }
        $data = $request->validate($rules);

        $phone = bd_phone($data['phone'] ?? $user->phone) ?: preg_replace('/\D/', '', $data['phone'] ?? $user->phone);
        $registration = WebinarRegistration::firstOrCreate(
            ['webinar_id' => $webinar->id, 'phone' => $phone],
            [
                'user_id' => $user?->id,
                'name' => trim(clean_dashes(strip_tags($user?->name ?? $data['name']))),
                'email' => $data['email'] ?? $user?->email,
            ],
        );
        $request->session()->put('webinar_reg.'.$webinar->id, $registration->id);

        if ($user && $registration->wasRecentlyCreated) {
            $user->notify(new StudentNotice(
                __('Webinar seat saved'),
                __(':title on :date. The join link opens 30 minutes before the start.', ['title' => $webinar->title, 'date' => dhaka_time($webinar->starts_at)]),
                $webinar->url(),
                'success',
            ));
        }

        return redirect($webinar->url())->with('success', $registration->wasRecentlyCreated ? __('You are registered. We will remind you before it starts.') : __('You are already registered for this webinar.'));
    }

    protected function registrationFor(Request $request, Webinar $webinar): ?WebinarRegistration
    {
        if ($user = $request->user()) {
            $mine = $webinar->registrations()->where(fn ($q) => $q->where('user_id', $user->id)
                ->when($user->phone, fn ($w) => $w->orWhere('phone', bd_phone($user->phone) ?: $user->phone)))->first();
            if ($mine) {
                return $mine;
            }
        }
        $id = $request->session()->get('webinar_reg.'.$webinar->id);
        return $id ? $webinar->registrations()->find($id) : null;
    }
}
