<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PaymentMethod;
use App\Models\Taxonomy;
use App\Models\Training;
use App\Models\TrainingRegistration;
use App\Support\Mailer;
use App\Support\Notifier;
use App\Support\Numbering;
use App\Support\TrxGuard;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TrainingController extends Controller
{
    public function index(Request $request)
    {
        $query = Training::active();
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('excerpt', 'like', "%$q%"));
        }
        if (isset(Taxonomy::TRAINING_CATEGORIES[$c = $request->get('category')])) {
            $query->where('category', $c);
        }
        if (isset(Taxonomy::TRAINING_MODES[$m = $request->get('mode')])) {
            $query->where('mode', $m);
        }
        match ($request->get('price')) {
            'free' => $query->where('fee', '<=', 0),
            'paid' => $query->where('fee', '>', 0),
            default => null,
        };
        if ($request->get('when') === 'month') {
            $query->whereBetween('starts_at', [now(), now()->addMonth()]);
        }
        $all = $query->orderByRaw('starts_at IS NULL')->orderBy('starts_at')->get();
        $upcoming = $all->filter(fn ($t) => $t->availability() !== 'completed')->values();
        $past = Training::active()->where(fn ($q) => $q->where('status', 'completed')->orWhere('starts_at', '<', now()->startOfDay()))->latest('starts_at')->limit(6)->get();

        return view('site.training.index', compact('upcoming', 'past'));
    }

    public function show(Request $request, string $slug)
    {
        $training = Training::active()->where('slug', $slug)->firstOrFail();
        $methods = PaymentMethod::for('training');
        $mine = $request->user() ? $training->registrations()->where('user_id', $request->user()->id)->latest()->first() : null;
        $related = Training::active()->where('id', '!=', $training->id)->where('category', $training->category)->limit(3)->get();

        return view('site.training.show', compact('training', 'methods', 'mine', 'related'));
    }

    /**
     * Training resources for confirmed participants: logged-in registrants,
     * or anyone with a confirmed registration number and the mobile used.
     */
    public function resources(Request $request, string $slug)
    {
        $training = Training::active()->where('slug', $slug)->firstOrFail();
        abort_unless($training->resource_file, 404);
        $q = $training->registrations()->whereIn('status', ['approved', 'attended']);
        $ok = $request->user()?->hasPermission('career')
            || ($request->user() && (clone $q)->where('user_id', $request->user()->id)->exists())
            || ($request->filled('reg') && (clone $q)->where('registration_no', strtoupper(trim((string) $request->get('reg'))))->where('phone', bd_phone($request->get('phone')) ?? '-')->exists());
        if (! $ok) {
            return redirect()->route('trainings.show', $slug)->with('error', __('Training resources are available to confirmed participants. Enter your registration number and mobile below.'));
        }
        $abs = Uploader::absolute($training->resource_file);
        abort_unless($abs, 404);

        return response()->download($abs, Str::slug($training->title).'-resources.'.pathinfo($abs, PATHINFO_EXTENSION));
    }

    /** Express interest for a training without a confirmed batch. */
    public function interest(Request $request, string $slug)
    {
        $training = Training::active()->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['name' => 'required|string|max:120', 'phone' => 'required|string|max:20', 'email' => 'nullable|email|max:190', 'organization' => 'nullable|string|max:190']);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => __('Enter a valid Bangladeshi mobile number.')]);
        }
        if (! $training->registrations()->where('phone', $phone)->where('kind', 'interest')->exists()) {
            TrainingRegistration::create([
                'registration_no' => Numbering::training(), 'training_id' => $training->id, 'kind' => 'interest', 'user_id' => $request->user()?->id,
                'name' => clean_dashes($data['name']), 'phone' => $phone, 'email' => $data['email'] ?? null, 'organization' => $data['organization'] ?? null,
                'amount' => 0, 'status' => 'interested',
            ]);
        }

        return back()->with('success', __('Thank you. We will contact you when a batch for :title is confirmed.', ['title' => $training->title]));
    }

    public function register(Request $request, string $slug)
    {
        $training = Training::active()->where('slug', $slug)->firstOrFail();
        $user = $request->user();
        $existing = $training->registrations()->where('kind', 'registration')->where('user_id', $user->id)->whereNotIn('status', ['rejected', 'cancelled'])->latest()->first();
        $resubmit = $existing && $existing->status === 'correction';
        if ($existing && ! $resubmit) {
            return back()->with('error', __('You already have registration :no for this training.', ['no' => $existing->registration_no]));
        }
        if (! $resubmit && ! $training->isOpen()) {
            return back()->with('error', __('Registration for this training is closed or full.'));
        }
        $paid = ! $training->isFree();
        $methods = PaymentMethod::for('training');
        $method = $methods->firstWhere('code', $request->input('payment_method'));
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:190',
            'organization' => 'nullable|string|max:190',
            'designation' => 'nullable|string|max:120',
            'note' => 'nullable|string|max:1000',
            'payment_method' => [$paid ? 'required' : 'nullable', Rule::in($methods->pluck('code'))],
            'sender_number' => [$paid && $method?->needs_transaction ? 'required' : 'nullable', 'string', 'max:30'],
            'transaction_id' => [$paid && $method?->needs_transaction ? 'required' : 'nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9\-]+$/'],
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'confirm' => 'accepted',
        ], ['confirm.accepted' => __('Please review and confirm your details.')]);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => __('Enter a valid Bangladeshi mobile number.')]);
        }
        $trx = isset($data['transaction_id']) ? strtoupper($data['transaction_id']) : null;
        if ($trx && $trx !== $existing?->transaction_id && TrxGuard::inUse($trx)) {
            return back()->withInput()->withErrors(['transaction_id' => __('This transaction ID has already been used. Check the ID or contact us.')]);
        }
        if (! $resubmit && $training->registrations()->where('kind', 'registration')->where('phone', $phone)->whereIn('status', ['pending', 'correction', 'approved', 'attended'])->exists()) {
            return back()->with('error', __('This mobile number is already registered for this training.'));
        }

        $fields = [
            'name' => clean_dashes($data['name']), 'phone' => $phone, 'email' => $data['email'] ?? null,
            'organization' => $data['organization'] ?? null, 'designation' => $data['designation'] ?? null,
            'amount' => $paid ? $training->fee : 0, 'payment_method' => $data['payment_method'] ?? null,
            'sender_number' => $data['sender_number'] ?? null, 'transaction_id' => $trx, 'note' => $data['note'] ?? null,
            'status' => $paid ? 'pending' : 'approved',
        ];
        if ($request->hasFile('payment_proof')) {
            $fields['payment_proof'] = Uploader::store($request->file('payment_proof'), 'payment-proofs', true);
        }

        // Lock the training row so concurrent registrations cannot exceed capacity.
        $reg = DB::transaction(function () use ($training, $existing, $resubmit, $fields, $user) {
            $locked = Training::whereKey($training->id)->lockForUpdate()->first();
            if (! $resubmit && $locked->seatsLeft() === 0) {
                return null;
            }
            if ($resubmit) {
                $existing->update($fields);

                return $existing->fresh();
            }

            return TrainingRegistration::create($fields + ['registration_no' => Numbering::training(), 'training_id' => $training->id, 'kind' => 'registration', 'user_id' => $user->id]);
        });
        if (! $reg) {
            return back()->with('error', __('Sorry, this batch just became full.'));
        }

        ActivityLog::record('training.register', $reg, ($resubmit ? 'Resubmitted ' : 'Registration ').$reg->registration_no." for {$training->title}");
        Notifier::staff('training', 'Training registration '.$reg->registration_no.': '.$training->title, [
            'Registration' => $reg->registration_no, 'Training' => $training->title, 'Name' => $reg->name, 'Mobile' => $reg->phone,
            'Organization' => $reg->organization, 'Amount' => money($reg->amount), 'Transaction ID' => $reg->transaction_id,
        ], $reg->email);
        $rows = ['Registration' => $reg->registration_no, 'Training' => $training->title,
            'Schedule' => $training->starts_at ? local_date($training->starts_at, 'd M Y, h:i A') : 'To be announced', 'Fee' => $paid ? money($training->fee) : 'Free'];
        if ($paid) {
            Mailer::event($reg->email, 'Payment submitted for verification | '.$training->title, 'Payment submitted for verification', $rows + ['Status' => 'Pending verification. This is not a payment confirmation yet.'], 'training', 'View my trainings', route('student.trainings'));
        } else {
            Mailer::event($reg->email, 'Registration Confirmed | '.$training->title.' | '.($training->starts_at ? local_date($training->starts_at, 'd M Y') : 'TBA'), 'Registration confirmed', $rows + ['Status' => 'Confirmed'], 'training', 'View my trainings', route('student.trainings'));
        }

        return redirect()->route('student.trainings')->with('success', __('Registration :no received.', ['no' => $reg->registration_no]).' '.($paid ? __('We will confirm after verifying the payment.') : __('Your seat is confirmed.')));
    }
}
