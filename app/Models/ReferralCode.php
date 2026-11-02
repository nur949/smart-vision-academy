<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ReferralCode extends Model
{
    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** The student's own code, created on first use. */
    public static function for(User $user): self
    {
        return self::where('user_id', $user->id)->first() ?? self::create(['user_id' => $user->id, 'code' => self::newCode($user)]);
    }

    protected static function newCode(User $user): string
    {
        $stem = strtoupper(substr((string) preg_replace('/[^A-Za-z]/', '', Str::ascii((string) $user->name)), 0, 4)) ?: 'SVA';
        do {
            $code = $stem.random_int(1000, 99999);
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
