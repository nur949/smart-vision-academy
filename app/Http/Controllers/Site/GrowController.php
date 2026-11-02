<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\EnrollmentGroup;
use App\Models\Lead;
use App\Models\LeadMagnet;
use App\Models\SavedCart;
use App\Services\Cart;
use App\Services\Grow\Offers;
use App\Services\Grow\Proof;
use App\Services\Grow\SavedCarts;
use App\Services\Sms;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GrowController extends Controller
{
    /** Free PDF in exchange for name and phone. Same phone + same PDF is stored once. */
    public function lead(Request $request)
    {
        if ($request->filled('website')) {
            return back();
        }
        $data = $request->validateWithBag('lead', [
            'lead_magnet_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('lead_magnets', 'id')->where('is_active', true)],
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email:filter|max:190',
            'source' => 'nullable|string|max:255',
            'consent' => 'accepted',
        ], ['consent.accepted' => __('Please agree so we can send you the file and admission updates.')]);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('Enter a valid Bangladeshi mobile number, for example 01712345678.')])->errorBag('lead');
        }
        $magnet = LeadMagnet::findOrFail($data['lead_magnet_id']);
        $source = Str::limit((string) (parse_url((string) ($data['source'] ?? ''), PHP_URL_PATH) ?: '/'), 250, '');

        $lead = Lead::firstOrCreate(['phone' => $phone, 'lead_magnet_id' => $magnet->id], [
            'name' => clean_dashes($data['name']), 'email' => $data['email'] ?? null, 'source' => $source,
            'consent' => true, 'user_id' => $request->user()?->id,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
        ]);

        if ($lead->wasRecentlyCreated) {
            $link = URL::temporarySignedRoute('grow.magnets.download', now()->addDays(2), ['magnet' => $magnet->id, 'lead' => $lead->id]);
            $msg = __(':title: download your free file here (link works for 2 days): :url', ['title' => $magnet->label(), 'url' => $link]);
            if (Sms::enabled()) {
                Sms::send($phone, $msg);
            }
            Notifier::person($lead->email, $magnet->label(), $msg);
        }

        session()->flash('grow_download', [
            'magnet' => $magnet->id,
            'url' => URL::temporarySignedRoute('grow.magnets.download', now()->addHours(2), ['magnet' => $magnet->id, 'lead' => $lead->id]),
        ]);

        return redirect()->to(url()->previous().'#lead-'.$magnet->id);
    }

    public function download(Request $request, LeadMagnet $magnet, Lead $lead)
    {
        abort_unless($lead->lead_magnet_id === $magnet->id && $magnet->is_active, 404);
        $path = $magnet->filePath();
        abort_unless($path, 404);
        $magnet->increment('download_count');

        return response()->download($path, (Str::slug($magnet->title) ?: 'download').'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Real enrollment counts for cached pages or widgets. Empty text below the threshold. */
    public function proof(Request $request)
    {
        $course = $request->filled('course') ? Course::active()->where('slug', (string) $request->query('course'))->first() : null;

        return response()->json(['text' => Proof::line($course)]);
    }

    /** Live fee breakdown on the admission form. The same math runs again on submit. */
    public function quote(Request $request)
    {
        $data = $request->validate([
            'course' => 'required|string|max:200',
            'referral_code' => 'nullable|string|max:20',
            'group_code' => 'nullable|string|max:12',
            'use_credits' => 'nullable|boolean',
            'pay_plan' => 'nullable|in:full,installments',
        ]);
        $course = Course::active()->where('slug', $data['course'])->firstOrFail();
        $q = Offers::quote($course, $request->user(), $data, false);
        // Mirror Admissions::withScholarship() so the preview matches what submit charges.
        $q['scholarship'] = 0.0;
        if ($q['net'] > 0 && class_exists(\App\Services\Scholarship::class) && ($offer = \App\Services\Scholarship::quote($request->user(), $course, (float) $q['net']))) {
            $q['scholarship'] = (float) $offer['saving'];
            $q['net'] = round($offer['price']);
            if ($q['plan'] === 'installments' && $q['installments']) {
                $q['installments'] = \App\Services\Grow\Installments::split($q['net'], count($q['installments']));
            }
            $q['due_now'] = $q['plan'] === 'installments' && $q['installments'] ? $q['installments'][0]['amount'] : $q['net'];
        }

        return response()->json([
            'base' => money($q['base']), 'promo' => $q['promo'] > 0 ? '-'.money($q['promo']) : null,
            'credits' => $q['credits'] > 0 ? '-'.money($q['credits']) : null, 'net' => money($q['net']),
            'scholarship' => $q['scholarship'] > 0 ? '-'.money($q['scholarship']) : null,
            'due_now' => money($q['due_now']), 'due_now_value' => $q['due_now'],
            'installments' => collect($q['installments'])->map(fn ($r, $i) => __('Part :n: :amount by :date', ['n' => num($i + 1), 'amount' => money($r['amount']), 'date' => local_date($r['due'])]))->all(),
            'group' => $q['group'] ? ($q['group']['full']
                ? __('Group :code is complete. :p% group discount applied.', ['code' => $q['group']['code'], 'p' => num($q['group']['percent'])])
                : __('Group :code has :size of :min students with you. When it is complete, your :p% discount is added as account credit.', ['code' => $q['group']['code'], 'size' => num($q['group']['size']), 'min' => num($q['group']['min']), 'p' => num($q['group']['percent'])]))
                : null,
            'errors' => $q['errors'],
        ]);
    }

    /** Start a group for a course; friends join with the code on their admission form. */
    public function group(Request $request)
    {
        abort_unless(Offers::on('group'), 404);
        $data = $request->validate(['course' => 'required|string|max:200']);
        $course = Course::active()->where('slug', $data['course'])->firstOrFail();
        $user = $request->user();
        abort_if($user->isStaff(), 403);
        $group = EnrollmentGroup::where('owner_id', $user->id)->where('course_id', $course->id)->whereNull('completed_at')->first()
            ?? EnrollmentGroup::create([
                'course_id' => $course->id, 'owner_id' => $user->id, 'code' => EnrollmentGroup::newCode(),
                'min_size' => max(2, (int) setting('grow_group_min', 3)), 'discount_percent' => min(90, max(1, (float) setting('grow_group_percent', 20))),
            ]);

        return redirect()->route('courses.enroll', $course->slug)->withInput(['group_code' => $group->code])
            ->with('success', __('Your group code is :code. Share it with your friends and use it on your own form too.', ['code' => $group->code]));
    }

    /** Guest typed a phone or email at checkout: keep the cart for one reminder. */
    public function cartContact(Request $request)
    {
        $data = $request->validate(['phone' => 'nullable|string|max:20', 'email' => 'nullable|email:filter|max:190']);
        if (! $request->user()) {
            SavedCarts::contact(bd_phone($data['phone'] ?? null), $data['email'] ?? null, Cart::items());
        }

        return response()->json(['ok' => true]);
    }

    /** Signed link from the reminder: put the saved books back into this browser's cart. */
    public function cartRestore(Request $request, SavedCart $cart)
    {
        $items = collect($cart->items ?: [])->mapWithKeys(fn ($q, $id) => [(int) $id => min(20, max(1, (int) $q))])->filter()->all();
        session(['cart' => Cart::items() + $items]);
        SavedCarts::sync(Cart::items());

        return redirect()->route('cart');
    }
}
