<?php

namespace App\Models;

use App\Notifications\StudentNotice;
use Illuminate\Database\Eloquent\Model;

/** A hospital, NGO, agency or institute that posts jobs through the employer portal. */
class Employer extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['document'];

    public const TYPES = [
        'hospital' => 'Hospital or clinic',
        'ngo' => 'NGO or development organisation',
        'agency' => 'Recruiting agency',
        'education' => 'Nursing college or institute',
        'pharma' => 'Pharmaceutical or health company',
        'other' => 'Other',
    ];

    public const STATUSES = ['pending' => 'Waiting for verification', 'approved' => 'Verified', 'rejected' => 'Not approved', 'suspended' => 'Suspended'];

    protected $casts = ['verified_at' => 'datetime', 'credits_expire_on' => 'date'];

    protected static function booted(): void
    {
        // Admin decisions on the account reach the employer by notice and push.
        static::updated(function (self $e) {
            if (! $e->wasChanged('status') || ! $e->user) {
                return;
            }
            if ($e->status === 'approved' && ! $e->verified_at) {
                $e->forceFill(['verified_at' => now()])->saveQuietly();
            }
            $message = match ($e->status) {
                'approved' => __('Your employer account is verified. You can now post jobs.'),
                'rejected' => __('Your employer account was not approved.').($e->review_note ? ' '.$e->review_note : ''),
                'suspended' => __('Your employer account is suspended. Please contact the Academy.'),
                default => null,
            };
            if ($message) {
                $e->user->notify(new StudentNotice(__('Employer account update'), $message, route('employer.dashboard'), $e->status === 'approved' ? 'success' : 'warning'));
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function jobs()
    {
        return $this->hasMany(JobPost::class);
    }

    public function orders()
    {
        return $this->hasMany(EmployerOrder::class);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    public function url(): string
    {
        return route('employers.show', $this->slug);
    }

    public static function paidPosting(): bool
    {
        return (string) setting('employer_paid_posting', '0') === '1';
    }

    public function creditsValid(): bool
    {
        return ! $this->credits_expire_on || $this->credits_expire_on->endOfDay()->isFuture();
    }

    public function availablePosts(): int
    {
        return $this->creditsValid() ? (int) $this->post_credits : 0;
    }

    public function availableFeatured(): int
    {
        return $this->creditsValid() ? (int) $this->featured_credits : 0;
    }

    /** Free posting is capped per month so the portal is not flooded; 0 means no cap. */
    public function freePostsLeftThisMonth(): ?int
    {
        $cap = (int) setting('employer_free_posts_per_month', 10);
        if ($cap <= 0) {
            return null;
        }
        $used = $this->jobs()->where('created_at', '>=', now('Asia/Dhaka')->startOfMonth())->whereNotIn('status', ['draft'])->count();

        return max(0, $cap - $used);
    }
}
