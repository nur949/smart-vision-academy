<?php

use App\Models;

$epActive = ['type' => 'toggle', 'label' => 'Active', 'default' => true, 'group' => 'Publishing'];
$epOrder = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.', 'group' => 'Publishing'];

return [
    'menu' => [
        'Exams' => [
            'exam-packs',
            ['Exam purchases', 'admin.exampro.purchases', 'wallet', 'payments'],
            'exam-subscriptions',
            'scholarship-awards',
        ],
    ],

    'resources' => [
        'exam-packs' => [
            'model' => Models\ExamPack::class, 'perm' => 'exams',
            'title' => 'Test packs', 'singular' => 'Test pack', 'icon' => 'layers', 'view_url' => 'exampro.pack',
            'search' => ['title', 'title_bn'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'cover' => ['type' => 'image'],
                'title' => ['label' => 'Pack'],
                'price' => ['label' => 'Price', 'type' => 'money'],
                'discount_price' => ['label' => 'Offer price', 'type' => 'money'],
                'validity_days' => ['label' => 'Days'],
                'exams' => ['label' => 'Tests', 'type' => 'count', 'relation' => 'exams'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Pack title', 'rules' => 'required|max:200', 'col' => 6],
                'title_bn' => ['type' => 'text', 'label' => 'Title in Bangla', 'rules' => 'nullable|max:200', 'col' => 6],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'title'],
                'description' => ['type' => 'textarea', 'label' => 'What is inside', 'rows' => 4, 'rules' => 'nullable|max:3000'],
                'price' => ['type' => 'money', 'label' => 'Price (Tk)', 'rules' => 'required', 'col' => 4],
                'discount_price' => ['type' => 'money', 'label' => 'Offer price (Tk)', 'col' => 4, 'help' => 'Leave empty for no offer.'],
                'validity_days' => ['type' => 'number', 'label' => 'Access for (days)', 'default' => 180, 'rules' => 'required|min:1|max:1000', 'col' => 4],
                'exams' => ['type' => 'multiselect', 'label' => 'Tests in this pack', 'relation' => 'exams', 'model' => Models\Exam::class, 'display' => 'title', 'order_by' => 'title', 'scope' => ['is_practice', false], 'help' => 'Set those tests to the Paid tier so they need the pack to start.'],
                'cover' => ['type' => 'image', 'label' => 'Cover image'],
                'sort_order' => $epOrder,
                'is_active' => $epActive,
            ],
        ],

        'exam-subscriptions' => [
            'model' => Models\ExamSubscription::class, 'perm' => 'payments',
            'title' => 'Test subscriptions', 'singular' => 'Subscription', 'icon' => 'cycle',
            'search' => ['user.name', 'user.phone', 'payment_reference'],
            'filters' => ['status' => ['label' => 'Status', 'options' => Models\ExamSubscription::STATUSES, 'chips' => true]],
            'order' => ['ends_at', 'desc'],
            'date_filter' => 'starts_at',
            'can_create' => false,
            'export' => true,
            'columns' => [
                'user' => ['label' => 'Student', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'starts_at' => ['label' => 'From', 'type' => 'date'],
                'ends_at' => ['label' => 'Until', 'type' => 'date'],
                'payment_reference' => ['label' => 'Payment', 'type' => 'code'],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\ExamSubscription::STATUSES],
            ],
            'fields' => [
                'payment_reference' => ['type' => 'info', 'label' => 'Payment reference'],
                'ends_at' => ['type' => 'datetime', 'label' => 'Access until', 'rules' => 'required', 'col' => 6],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => Models\ExamSubscription::STATUSES, 'col' => 6],
            ],
        ],

        'scholarship-awards' => [
            'model' => Models\ScholarshipAward::class, 'perm' => 'exams',
            'title' => 'Scholarship awards', 'singular' => 'Scholarship award', 'icon' => 'award',
            'search' => ['code', 'user.name', 'user.phone'],
            'can_create' => false,
            'export' => true,
            'columns' => [
                'code' => ['label' => 'Code', 'type' => 'code'],
                'user' => ['label' => 'Student', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'exam' => ['label' => 'Test', 'type' => 'relation', 'relation' => 'exam', 'attribute' => 'title'],
                'percent' => ['label' => 'Waiver %'],
                'score_percentage' => ['label' => 'Score %'],
                'expires_at' => ['label' => 'Valid until', 'type' => 'date'],
                'used_at' => ['label' => 'Used', 'type' => 'date'],
            ],
            'fields' => [
                'code' => ['type' => 'info', 'label' => 'Code'],
                'percent' => ['type' => 'number', 'label' => 'Waiver (%)', 'rules' => 'required|min:1|max:100', 'col' => 4],
                'expires_at' => ['type' => 'datetime', 'label' => 'Valid until', 'col' => 4],
                'course_id' => ['type' => 'belongs', 'label' => 'Only for course', 'model' => Models\Course::class, 'display' => 'title', 'order_by' => 'title', 'col' => 4, 'help' => 'Leave empty for any course.'],
            ],
        ],
    ],
];
