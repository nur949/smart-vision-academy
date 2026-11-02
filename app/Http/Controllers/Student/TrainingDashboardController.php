<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\TrainingRegistration;
use Illuminate\Http\Request;

/** My Trainings: registration and payment status, schedule, materials and certificate. */
class TrainingDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $registrations = TrainingRegistration::with('training')
            ->where(fn ($q) => $q->where('user_id', $user->id)->when($user->phone, fn ($w) => $w->orWhere('phone', $user->phone)))
            ->latest()->get();

        return view('student.trainings', compact('registrations'));
    }

    /** Printable certificate, only after the participant is marked attended. */
    public function certificate(Request $request, TrainingRegistration $registration)
    {
        abort_unless($registration->user_id === $request->user()->id || $registration->phone === $request->user()->phone, 403);
        abort_unless($registration->status === 'attended' && $registration->certificate_no, 404);

        return view('student.certificate', ['reg' => $registration->load('training')]);
    }

    /** Public verification exposes only the minimum certificate details. */
    public function verify(string $no)
    {
        $reg = TrainingRegistration::with('training')->where('certificate_no', strtoupper($no))->where('status', 'attended')->first();
        if (! $reg && $course = \App\Models\CourseCertificate::with('course:id,title')->where('number', strtoupper($no))->first()) {
            return view('site.engage.certificate-verify', ['cert' => $course, 'no' => $no]);
        }

        return view('site.training.verify', compact('reg', 'no'));
    }
}
