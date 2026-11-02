<?php

return [
    'engage' => [
        'title' => 'Engagement', 'icon' => 'award',
        'fields' => [
            'engage_daily_question' => ['type' => 'toggle', 'label' => 'Show the daily question', 'default' => true, 'help' => 'One MCQ a day on the home page, picked from public papers whose answers are released.'],
            'engage_cert_min_avg' => ['type' => 'number', 'label' => 'Minimum exam average for a course certificate (%)', 'default' => 0, 'help' => 'Certificates are issued when every lesson is complete. Set above 0 to also require this average across the course exams.'],
            'engage_leaderboard_full_names' => ['type' => 'toggle', 'label' => 'Show full names on the leaderboard', 'default' => false, 'help' => 'Off: first name and last initial only, for example Rahima K.'],
        ],
    ],
];
