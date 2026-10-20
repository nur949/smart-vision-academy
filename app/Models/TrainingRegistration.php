<?php

namespace App\Models;

use App\Support\Mailer;
use Illuminate\Database\Eloquent\Model;

class TrainingRegistration extends Model
{
    public const STATUSES = ['pending' => 'Pending verification', 'correction' => 'Correction needed', 'approved' => 'Approved', 'attended' => 'Attended', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'interested' => 'Interest noted'];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'certificate_issued_at' => 'datetime'];

    public function training()
    {
        return $this->belongsTo(Training::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Marking a participant attended issues a certificate number and emails it. */
    public function afterAdminSave($request): void
    {
        if ($this->status === 'attended' && ! $this->certificate_no) {
            $this->forceFill(['certificate_no' => 'SVA-CT-'.now()->format('y').'-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT), 'certificate_issued_at' => now()])->saveQuietly();
            Mailer::event($this->email, 'Certificate available | '.$this->training?->title, 'Your certificate is ready', [
                'Training' => $this->training?->title, 'Certificate no.' => $this->certificate_no, 'Verify' => route('certificates.verify', $this->certificate_no),
            ], 'training', 'Download certificate', route('student.trainings'));
        }
    }
}
