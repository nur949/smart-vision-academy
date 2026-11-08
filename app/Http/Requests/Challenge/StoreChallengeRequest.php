<?php

namespace App\Http\Requests\Challenge;

use App\Models\Challenge;
use App\Services\Challenges;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStudent();
    }

    public function rules(): array
    {
        return [
            'source' => ['required', Rule::in(array_keys(Challenge::SOURCES))],
            'paper' => ['required_if:source,paper', 'nullable', 'string', 'max:191', Rule::exists('papers', 'slug')->where('is_active', true)],
            'subject_id' => ['required_if:source,subject', 'nullable', 'integer', Rule::exists('subjects', 'id')],
            'topic' => ['nullable', 'string', 'max:191'],
            'question_count' => ['required', 'integer', 'min:'.Challenges::MIN_QUESTIONS, 'max:'.Challenges::maxQuestions()],
            'seconds' => ['required', 'integer', Rule::in(Challenges::SECONDS_PER_QUESTION)],
            'mode' => ['required', Rule::in(array_keys(Challenge::MODES))],
            'opponent_id' => [
                'required_if:mode,invite', 'nullable', 'integer', Rule::notIn([$this->user()->id]),
                Rule::exists('users', 'id')->where('role', 'student')->where('status', 'active'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'opponent_id.required_if' => __('Pick the student you want to challenge.'),
            'opponent_id.not_in' => __('You cannot challenge yourself.'),
            'opponent_id.exists' => __('Pick the student you want to challenge.'),
        ];
    }

    public function attributes(): array
    {
        return ['question_count' => __('number of questions'), 'seconds' => __('time per question'), 'subject_id' => __('subject'), 'paper' => __('paper')];
    }
}
