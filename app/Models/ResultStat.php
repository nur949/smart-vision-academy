<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class ResultStat extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'year' => 'integer',
        'appeared' => 'integer',
        'passed' => 'integer',
        'govt_job_count' => 'integer',
        'merit_top10' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => cache()->forget('stories.results'));
        static::deleted(fn () => cache()->forget('stories.results'));
    }

    public function examLabel(): string
    {
        return SuccessEntry::EXAMS[$this->exam] ?? (string) $this->exam;
    }

    public function passRate(): ?float
    {
        return $this->appeared > 0 ? round($this->passed / $this->appeared * 100, 1) : null;
    }

    public static function adminRules($request): array
    {
        return [
            'passed' => 'required|integer|min:0|lte:appeared',
            'year' => ['required', 'integer', 'min:2015', 'max:2100', \Illuminate\Validation\Rule::unique('result_stats')->where('exam', (string) $request->input('exam'))->ignore($request->route('id'))],
        ];
    }
}
