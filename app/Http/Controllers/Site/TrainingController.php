<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PaymentMethod;
use App\Models\Training;
use App\Models\TrainingRegistration;
use App\Support\Notifier;
use App\Support\Numbering;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrainingController extends Controller
{
    public function index()
    {
        $upcoming = Training::active()->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '>=', now()->startOfDay()))->orderBy('starts_at')->get();
        $past = Training::active()->where('starts_at', '<', now()->startOfDay())->latest('starts_at')->limit(6)->get();
        return view('site.training.index', compact('upcoming', 'past'));
    }

    public function show(Request $request, string $slug)
    {
        $training = Training::active()->where('slug', $slug)->firstOrFail();
        $methods = PaymentMethod::for('training');
        $mine = $request->user() ? $training->registrations()->where('user_id', $request->user()->id)->latest()->first() : null;
        return view('site.training.show', compact('training', 'methods', 'mine'));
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
            return redirect()->route('trainings.show', $slug)->with('error', 'Training resources are available to confirmed participants. Enter your registration number and mobile below.');
        }
        $abs = \App\Support\Uploader::absolute($training->resource_file);
        abort_unless($abs, 404);
        return response()->download($abs, \Illuminate\Support\Str::slug($training->title).'-resources.'.pathinfo($abs, PATHINFO_EXTENSION));
    }

    public function register(Request $request, string $slug)
    {
        $training = Training::active()->where('slug', $slug)->firstOrFail();
        if (! $training->isOpen()) {
            return back()->with('error', 'Registration for this training is closed.');
        }
        $paid = (float) $training->fee > 0;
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
        ]);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Enter a valid Bangladeshi mobile number.']);
        }
        if (! empty($data['transaction_id']) && \App\Support\TrxGuard::inUse($data['transaction_id'])) {
            return back()->withInput()->withErrors(['transaction_id' => 'This transaction ID has already been used. Check the ID or contact us.']);
        }
        if ($training->registrations()->where('phone', $phone)->whereIn('status', ['pending', 'approved'])->exists()) {
            return back()->with('error', 'This mobile number is already registered for this training.');
        }
        $reg = TrainingRegistration::create([
            'registration_no' => Numbering::training(), 'training_id' => $training->id, 'user_id' => $request->user()?->id,
            'name' => clean_dashes($data['name']), 'phone' => $phone, 'email' => $data['email'] ?? null,
            'organization' => $data['organization'] ?? null, 'designation' => $data['designation'] ?? null,
            'amount' => $paid ? $training->fee : 0, 'payment_method' => $data['payment_method'] ?? null,
            'sender_number' => $data['sender_number'] ?? null, 'transaction_id' => isset($data['transaction_id']) ? strtoupper($data['transaction_id']) : null,
            'payment_proof' => $request->hasFile('payment_proof') ? Uploader::store($request->file('payment_proof'), 'payment-proofs', true) : null,
            'status' => $paid ? 'pending' : 'approved', 'note' => $data['note'] ?? null,
        ]);
        ActivityLog::record('training.register', $reg, "Registration {$reg->registration_no} for {$training->title}");
        Notifier::staff('training', 'Training registration '.$reg->registration_no.': '.$training->title, [
            'Registration' => $reg->registration_no, 'Training' => $training->title, 'Name' => $reg->name, 'Mobile' => $reg->phone,
            'Organization' => $reg->organization, 'Amount' => money($reg->amount), 'Transaction ID' => $reg->transaction_id,
        ], $reg->email);
        Notifier::person($reg->email, 'Registration received: '.$reg->registration_no, "Thank you for registering for {$training->title}.\n\nRegistration number: {$reg->registration_no}".($paid ? "\n\nWe will confirm after verifying the payment." : ''));
        return back()->with('success', 'Registration '.$reg->registration_no.' received. '.($paid ? 'We will confirm after verifying the payment.' : 'Your seat is confirmed.'));
    }
}
