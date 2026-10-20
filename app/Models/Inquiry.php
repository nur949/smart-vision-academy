<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['appointment_at' => 'datetime'];

    public function updates()
    {
        return $this->hasMany(InquiryUpdate::class)->latest('id');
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
