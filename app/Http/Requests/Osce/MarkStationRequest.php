<?php

namespace App\Http\Requests\Osce;

use App\Models\OsceAttempt;
use Illuminate\Foundation\Http\FormRequest;

class MarkStationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attempt = $this->route('attempt');

        return $attempt instanceof OsceAttempt && $attempt->isRunBy($this->user());
    }

    public function rules(): array
    {
        return [
            'position' => ['required', 'integer', 'min:1', 'max:8'],
            'marks' => ['nullable', 'array', 'max:60'],
            'marks.*' => ['nullable', 'string', 'in:done,partial,not'],
            'global_rating' => ['nullable', 'integer', 'min:1', 'max:10'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['global_rating' => __('global rating'), 'comment' => __('comment'), 'marks' => __('checklist')];
    }
}
