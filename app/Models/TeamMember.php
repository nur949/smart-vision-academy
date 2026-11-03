<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TeamMember extends Model
{
    use HasActive;

    public const GROUPS = ['faculty' => 'Faculty / instructor', 'leadership' => 'Leadership', 'advisor' => 'Advisor'];

    public const SOCIALS = ['facebook_url' => 'Facebook', 'linkedin_url' => 'LinkedIn', 'youtube_url' => 'YouTube', 'website_url' => 'Website'];

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'show_profile' => 'boolean',
        'expertise' => 'array',
        'education' => 'array',
        'experience' => 'array',
        'achievements' => 'array',
        'experience_years' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $m) {
            if (! $m->slug) {
                $base = Str::slug($m->name) ?: 'teacher-'.Str::lower(Str::random(6));
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->where('id', '!=', $m->id ?? 0)->exists(); $i++) {
                    $slug = $base.'-'.$i;
                }
                $m->slug = $slug;
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Faculty members whose profile page is open to visitors. */
    public function scopePublicProfiles(Builder $q): Builder
    {
        return $q->active()->where('group', 'faculty')->where('show_profile', true);
    }

    public function hasProfile(): bool
    {
        return $this->is_active && $this->show_profile && $this->group === 'faculty' && $this->slug;
    }

    public function url(): ?string
    {
        return $this->hasProfile() ? route('teachers.show', $this->slug) : null;
    }

    /** Subjects as a list, from the comma separated field. */
    public function subjectList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,،]/u', (string) $this->subjects))));
    }

    public function socialLinks(): array
    {
        return collect(self::SOCIALS)->filter(fn ($label, $field) => filled($this->{$field}))
            ->map(fn ($label, $field) => ['label' => $label, 'url' => $this->{$field}])->all();
    }
}
