<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A question paper a learner built from their basket, printable with an optional answer key. */
class EqbPaper extends Model
{
    public const ORDERS = ['added' => 'As added', 'shuffle' => 'Shuffled'];

    protected $fillable = ['title', 'exam_line', 'duration_minutes', 'marks_per_question', 'instructions', 'question_order', 'shuffle_seed', 'two_columns', 'include_answers', 'include_explanations', 'question_ids'];

    protected $casts = [
        'question_ids' => 'array',
        'duration_minutes' => 'integer',
        'shuffle_seed' => 'integer',
        'marks_per_question' => 'decimal:2',
        'two_columns' => 'boolean',
        'include_answers' => 'boolean',
        'include_explanations' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Ids in the order they were added, always integers. */
    public function questionIds(): array
    {
        return array_values(array_map('intval', $this->question_ids ?: []));
    }

    /** Ids in print order: as added, or a stable shuffle from the stored seed. */
    public function printOrder(array $ids): array
    {
        if ($this->question_order !== 'shuffle' || ! $this->shuffle_seed) {
            return array_values($ids);
        }
        $seed = (string) $this->shuffle_seed;
        usort($ids, fn ($a, $b) => crc32($seed.':'.$a) <=> crc32($seed.':'.$b) ?: $a <=> $b);

        return $ids;
    }
}
