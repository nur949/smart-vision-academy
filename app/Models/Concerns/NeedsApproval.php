<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Content an instructor creates or edits waits for an admin review when
 * "Require approval for teacher uploads" is on. Admin-made content and
 * everything created before this workflow stays approved.
 */
trait NeedsApproval
{
    public const APPROVAL_STATUSES = ['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    /** Columns whose change sends approved teacher content back for review. */
    protected function reviewedColumns(): array
    {
        return ['title', 'question', 'options', 'correct_option', 'video_url', 'live_url', 'file', 'url', 'body', 'explanation'];
    }

    /** Questions have no "available" scope, so pending ones are also kept inactive. */
    protected function approvalGatesActive(): bool
    {
        return false;
    }

    protected static function bootNeedsApproval(): void
    {
        static::saving(function ($model) {
            $user = auth()->user();
            if ($user instanceof User && $user->isScopedInstructor()) {
                if (! $model->exists && $model->created_by === null) {
                    $model->created_by = $user->id;
                }
                $changed = ! $model->exists || $model->isDirty(array_intersect($model->reviewedColumns(), array_keys($model->getAttributes())));
                if ($changed && self::approvalRequired()) {
                    $model->approval_status = 'pending';
                    $model->reviewed_by = null;
                    $model->reviewed_at = null;
                }
            }
            if ($model->approvalGatesActive() && ($model->approval_status ?? 'approved') !== 'approved') {
                $model->is_active = false;
            }
        });
    }

    public static function approvalRequired(): bool
    {
        return (string) setting('teach_require_approval', '1') === '1';
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isApproved(): bool
    {
        return ($this->approval_status ?? 'approved') === 'approved';
    }

    public function approvalLabel(): string
    {
        return self::APPROVAL_STATUSES[$this->approval_status] ?? 'Approved';
    }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where($this->getTable().'.approval_status', 'approved');
    }

    public function scopePendingReview(Builder $q): Builder
    {
        return $q->where($this->getTable().'.approval_status', 'pending');
    }
}
