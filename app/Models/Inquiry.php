<?php

namespace App\Models;

use App\Support\Mailer;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['appointment_at' => 'datetime'];

    public function updates()
    {
        return $this->hasMany(InquiryUpdate::class)->latest('id');
    }

    /** Submission history as readable lines for the admin screen. */
    public function getHistoryLogAttribute(): string
    {
        return $this->updates()->with('user')->get()->map(fn ($u) => local_date($u->created_at, 'd M Y, h:i A').' · '.(Taxonomy::INQUIRY_STATUSES[$u->status] ?? $u->status).' · '.($u->user?->name ?? 'Website').($u->note ? ' · '.$u->note : ''))->implode('
') ?: 'No history yet.';
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function service()
    {
        return $this->belongsTo(ConsultancyService::class, 'consultancy_service_id');
    }

    /** Admin edits keep a submission history of status changes and notes. */
    public function afterAdminSave($request): void
    {
        if ($this->wasChanged('appointment_at') && $this->appointment_at) {
            Mailer::event($this->email, 'Appointment confirmed | '.$this->reference, 'Your appointment is confirmed', [
                'Reference' => $this->reference, 'Service' => $this->service?->title ?? $this->departmentLabel(),
                'Date and time' => local_date($this->appointment_at, 'l, d M Y, h:i A').' (Asia/Dhaka)', 'Mode' => $this->preferred_contact,
            ], $this->department);
        }
        if ($this->wasChanged('status') || $request->filled('history_note')) {
            InquiryUpdate::create(['inquiry_id' => $this->id, 'user_id' => $request->user()?->id, 'status' => $this->status, 'note' => $request->input('history_note'), 'created_at' => now()]);
        }
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function departmentLabel(): string
    {
        return Taxonomy::DEPARTMENTS[$this->department] ?? ucfirst($this->department);
    }
}
