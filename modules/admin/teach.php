<?php

use App\Models;

/*
| Teacher panel, admin side: instructor payouts and course announcements.
| Invites, content approvals and analytics are custom screens (routes/modules/teach.php).
*/

$instructor = ['type' => 'belongs', 'label' => 'Instructor', 'model' => Models\User::class, 'display' => 'name', 'order_by' => 'name', 'scope' => ['role', 'instructor']];

return [
    'menu' => [
        'LMS' => [
            ['Content approvals', 'admin.approvals.index', 'clipboard-check', 'lms'],
            'course-announcements',
        ],
        'Teachers' => [
            ['Teachers', 'admin.teachers.index', 'users', 'users'],
            'teacher-payouts',
            ['Teacher analytics', 'admin.teachers.analytics', 'bar-chart', 'reports'],
        ],
    ],

    'resources' => [
        'teacher-payouts' => [
            'model' => Models\TeacherPayout::class, 'perm' => 'users',
            'title' => 'Teacher payouts', 'singular' => 'Payout', 'icon' => 'wallet',
            'search' => ['reference', 'basis'],
            'with' => ['user'],
            'filters' => [
                'status' => ['label' => 'Status', 'options' => Models\TeacherPayout::STATUSES, 'chips' => true],
            ],
            'order' => ['month', 'desc'],
            'export' => true,
            'columns' => [
                'user' => ['label' => 'Instructor', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'month' => ['label' => 'Month', 'type' => 'date'],
                'amount' => ['label' => 'Amount', 'type' => 'money'],
                'basis' => ['label' => 'Basis'],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\TeacherPayout::STATUSES],
                'paid_at' => ['label' => 'Paid on', 'type' => 'date'],
            ],
            'fields' => [
                'user_id' => $instructor + ['rules' => 'required', 'col' => 6],
                'month' => ['type' => 'date', 'label' => 'Month', 'rules' => 'required', 'col' => 3, 'help' => 'Any day in the month. Saved as the 1st.'],
                'amount' => ['type' => 'money', 'label' => 'Amount (Tk)', 'rules' => 'required|numeric|min:0|max:10000000', 'col' => 3],
                'basis' => ['type' => 'textarea', 'label' => 'How it was worked out', 'rows' => 2, 'rules' => 'nullable|max:500', 'help' => 'For example: 12 live classes at Tk 1,500, plus Tk 2,000 for the model test set.'],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => Models\TeacherPayout::STATUSES, 'default' => 'pending', 'col' => 4, 'group' => 'Payment'],
                'method' => ['type' => 'select', 'label' => 'Paid by', 'options' => ['' => 'Not paid yet'] + Models\TeacherPayout::METHODS, 'col' => 4, 'group' => 'Payment'],
                'paid_at' => ['type' => 'datetime', 'label' => 'Paid on', 'col' => 4, 'group' => 'Payment', 'help' => 'Filled in automatically when you mark it paid.'],
                'reference' => ['type' => 'text', 'label' => 'Transaction or voucher number', 'rules' => 'nullable|max:100', 'group' => 'Payment'],
            ],
        ],

        'course-announcements' => [
            'model' => Models\CourseAnnouncement::class, 'perm' => 'lms',
            'title' => 'Course announcements', 'singular' => 'Announcement', 'icon' => 'bell',
            'search' => ['title', 'body'],
            'with' => ['course', 'author'],
            'filters' => ['course_id' => ['label' => 'Course', 'model' => Models\Course::class, 'display' => 'title']],
            'order' => ['published_at', 'desc'],
            'columns' => [
                'title' => ['label' => 'Announcement'],
                'course' => ['label' => 'Course', 'type' => 'relation', 'relation' => 'course', 'attribute' => 'title'],
                'batch' => ['label' => 'Batch', 'type' => 'relation', 'relation' => 'batch', 'attribute' => 'name'],
                'author' => ['label' => 'By', 'type' => 'relation', 'relation' => 'author', 'attribute' => 'name'],
                'published_at' => ['label' => 'Published', 'type' => 'date'],
            ],
            'fields' => [
                'course_id' => $course + ['rules' => 'required', 'col' => 6],
                'batch_id' => $batch + ['col' => 6, 'help' => 'Leave empty to show it to every batch of the course.'],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:200'],
                'body' => ['type' => 'textarea', 'label' => 'Message', 'rows' => 5, 'rules' => 'required|max:3000'],
                'published_at' => ['type' => 'datetime', 'label' => 'Publish from', 'rules' => 'required', 'group' => 'Publishing'],
            ],
        ],
    ],
];
