<?php

namespace App\Models\Concerns;

/** Public name for reviews and results: full name, first name with an initial, or anonymous. */
trait HasDisplayName
{
    public const DISPLAY_MODES = [
        'full' => 'Full name',
        'short' => 'First name and initial',
        'anonymous' => 'Anonymous verified student',
    ];

    public function displayName(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name)) ?: [];

        return match ($this->display_mode ?? 'full') {
            'anonymous' => __('Verified student'),
            'short' => count($parts) > 1 ? $parts[0].' '.mb_substr(end($parts), 0, 1).'.' : (string) ($parts[0] ?? ''),
            default => (string) $this->name,
        };
    }

    public function isAnonymous(): bool
    {
        return ($this->display_mode ?? 'full') === 'anonymous';
    }
}
