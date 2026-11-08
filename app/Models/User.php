<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'status', 'avatar', 'gender', 'date_of_birth',
        'institution', 'bnmc_reg_no', 'address', 'district', 'bio', 'designation',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'date_of_birth' => 'date',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
        ];
    }

    public function isStaff(): bool
    {
        return (bool) (config("roles.roles.{$this->role}.staff") ?? false);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isEmployer(): bool
    {
        return $this->role === 'employer';
    }

    public function employerProfile()
    {
        return $this->hasOne(Employer::class);
    }

    /** Where this account lands after signing in. */
    public function homeUrl(): string
    {
        return $this->isEmployer() ? route('employer.dashboard') : route('student.dashboard');
    }

    public function roleLabel(): string
    {
        return config("roles.roles.{$this->role}.label", ucfirst((string) $this->role));
    }

    /** Role matrix: config defaults, overridable by the Super Admin in settings. */
    public static function grants(): array
    {
        $saved = json_decode((string) setting('role_grants'), true);
        return is_array($saved) ? $saved + config('roles.grants') : config('roles.grants');
    }

    public function hasPermission(?string $permission): bool
    {
        if (! $this->isStaff() || $this->status !== 'active') {
            return false;
        }
        if (! $permission || $this->isSuperAdmin()) {
            return true;
        }
        return in_array($permission, self::grants()[$this->role] ?? [], true);
    }

    /** Instructors only see the courses and exams assigned to them. */
    public function isScopedInstructor(): bool
    {
        return $this->role === 'instructor';
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret && $this->two_factor_confirmed_at;
    }

    public function scopeStaff(Builder $q): Builder
    {
        return $q->where('role', '!=', 'student');
    }

    public function scopeStudents(Builder $q): Builder
    {
        return $q->where('role', 'student');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /** Enrollments that currently grant LMS access. */
    public function activeEnrollments()
    {
        return $this->enrollments()->where('status', 'approved')->whereNull('suspended_at')
            ->where(fn ($q) => $q->whereNull('access_ends_at')->orWhere('access_ends_at', '>', now()));
    }

    public function activeEnrollmentFor(int $courseId): ?Enrollment
    {
        return $this->activeEnrollments()->where('course_id', $courseId)->latest('id')->first();
    }

    public function hasCourseAccess(?int $courseId, ?int $batchId = null): bool
    {
        if (! $courseId) {
            return false;
        }
        return $this->activeEnrollments()->where('course_id', $courseId)
            ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))->exists();
    }

    /** Share of the profile fields filled in, for the "N% completed" nudge in the account menu. */
    public function profileCompletion(): int
    {
        $fields = ['name', 'email', 'phone', 'avatar', 'gender', 'date_of_birth', 'institution', 'district', 'address'];
        $filled = count(array_filter($fields, fn ($f) => filled($this->getAttribute($f))));

        return (int) round($filled / count($fields) * 100);
    }

    public function avatarUrl(): ?string
    {
        return media($this->avatar);
    }
}
