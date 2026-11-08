<?php

use App\Models;

/*
| Student challenges (1 vs 1 MCQ). Read-only for staff: students create and play them.
| The switch and limits are under Site settings > Challenges.
*/

return [
    'menu' => [
        'Examination' => ['challenges'],
    ],

    'resources' => [
        'challenges' => [
            'model' => Models\Challenge::class, 'perm' => 'exams',
            'title' => 'Challenges', 'singular' => 'Challenge', 'icon' => 'trophy', 'label' => 'code',
            'search' => ['code', 'creator.name', 'creator.phone', 'opponent.name', 'opponent.phone'],
            'filters' => [
                'status' => ['label' => 'Status', 'options' => Models\Challenge::STATUSES, 'chips' => true],
                'mode' => ['label' => 'Opponent', 'options' => Models\Challenge::MODES],
                'source' => ['label' => 'Questions from', 'options' => Models\Challenge::SOURCES],
            ],
            'order' => ['id', 'desc'],
            'can_create' => false,
            'can_delete' => false,
            'export' => true,
            'columns' => [
                'code' => ['label' => 'Challenge', 'type' => 'code'],
                'creator' => ['label' => 'Created by', 'type' => 'relation', 'relation' => 'creator', 'attribute' => 'name'],
                'opponent' => ['label' => 'Opponent', 'type' => 'relation', 'relation' => 'opponent', 'attribute' => 'name'],
                'mode' => ['label' => 'Opponent type', 'type' => 'badge', 'options' => Models\Challenge::MODES],
                'source' => ['label' => 'Questions from', 'type' => 'badge', 'options' => Models\Challenge::SOURCES],
                'question_count' => ['label' => 'Questions'],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\Challenge::STATUSES],
                'winner' => ['label' => 'Winner', 'type' => 'relation', 'relation' => 'winner', 'attribute' => 'name'],
                'created_at' => ['label' => 'Created', 'type' => 'date'],
            ],
            'export_columns' => [
                'code' => 'Challenge', 'creator.name' => 'Created by', 'opponent.name' => 'Opponent', 'mode' => 'Opponent type',
                'source' => 'Questions from', 'question_count' => 'Questions', 'time_limit_seconds' => 'Time limit (seconds)',
                'status' => 'Status', 'winner.name' => 'Winner', 'is_draw' => 'Draw', 'created_at' => 'Created', 'finished_at' => 'Finished',
            ],
            'fields' => [
                'code' => ['type' => 'info', 'label' => 'Challenge'],
                'status' => ['type' => 'info', 'label' => 'Status'],
                'question_count' => ['type' => 'info', 'label' => 'Questions'],
                'time_limit_seconds' => ['type' => 'info', 'label' => 'Time limit (seconds)'],
                'expires_at' => ['type' => 'info', 'label' => 'Open until'],
            ],
        ],
    ],
];
