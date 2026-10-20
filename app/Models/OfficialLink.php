<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

/** An official channel reached through a permanent /go/{slug} redirect, so printed QR never needs reprinting. */
class OfficialLink extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function permanentUrl(): string
    {
        return route('links.go', $this->slug);
    }
}
