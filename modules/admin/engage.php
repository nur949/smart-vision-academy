<?php

use App\Models;

$active = ['type' => 'toggle', 'label' => 'Active', 'default' => true, 'group' => 'Publishing'];
$order = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.', 'group' => 'Publishing'];

return [
    'menu' => [
        'LMS' => ['badges', 'course-certificates'],
    ],
    'resources' => [
        'badges' => [
            'model' => Models\Badge::class, 'perm' => 'lms',
            'title' => 'Badges', 'singular' => 'Badge', 'icon' => 'award',
            'search' => ['name', 'name_bn', 'key'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'name' => ['label' => 'Badge'],
                'rule' => ['label' => 'Earned when', 'type' => 'badge', 'options' => Models\Badge::RULES],
                'threshold' => ['label' => 'Target'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name (English)', 'rules' => 'required|max:120', 'col' => 6],
                'name_bn' => ['type' => 'text', 'label' => 'Name (Bangla)', 'rules' => 'nullable|max:120', 'col' => 6],
                'key' => ['type' => 'unique', 'label' => 'Key', 'rules' => 'required|max:60|alpha_dash', 'col' => 6, 'help' => 'Short code, for example streak-7.'],
                'icon' => ['type' => 'icon', 'label' => 'Icon', 'default' => 'award', 'col' => 6],
                'description' => ['type' => 'text', 'label' => 'Description', 'rules' => 'nullable|max:250'],
                'rule' => ['type' => 'select', 'label' => 'Earned when', 'options' => Models\Badge::RULES, 'col' => 6],
                'threshold' => ['type' => 'number', 'label' => 'Target', 'rules' => 'required|integer|min:1|max:100000', 'default' => 1, 'col' => 6, 'help' => 'A count, percentage or number of days. For the leaderboard rule it is the rank, for example 10 for top 10.'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],
        'course-certificates' => [
            'model' => Models\CourseCertificate::class, 'perm' => 'lms',
            'title' => 'Course certificates', 'singular' => 'Course certificate', 'icon' => 'graduation', 'label' => 'number',
            'search' => ['number', 'name'],
            'order' => ['issued_at', 'desc'],
            'can_create' => false,
            'columns' => [
                'number' => ['label' => 'Certificate no.'],
                'name' => ['label' => 'Student'],
                'course' => ['label' => 'Course', 'type' => 'relation', 'relation' => 'course', 'attribute' => 'title'],
                'issued_at' => ['label' => 'Issued', 'type' => 'date'],
            ],
            'fields' => [
                'number' => ['type' => 'info', 'label' => 'Certificate no.'],
                'name' => ['type' => 'text', 'label' => 'Name on the certificate', 'rules' => 'required|max:150', 'help' => 'Certificates are issued automatically when a student completes a course. Fix the spelling of the name here if needed.'],
            ],
        ],
    ],
];
