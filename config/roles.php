<?php

/*
|--------------------------------------------------------------------------
| Roles and permissions
|--------------------------------------------------------------------------
| Each staff role gets only the admin modules it needs (least privilege).
| Super Admin always has every permission. Students never reach /admin.
*/

return [

    'roles' => [
        'super_admin' => ['label' => 'Super Admin', 'staff' => true],
        'coaching_admin' => ['label' => 'Coaching Admin', 'staff' => true],
        'instructor' => ['label' => 'Instructor / Exam Manager', 'staff' => true],
        'publications_admin' => ['label' => 'Publications / Order Admin', 'staff' => true],
        'content_manager' => ['label' => 'Content Manager', 'staff' => true],
        'student' => ['label' => 'Student / Customer', 'staff' => false],
        'employer' => ['label' => 'Employer (job poster)', 'staff' => false],
    ],

    // Permission => human label (shown on the role matrix screen).
    'permissions' => [
        'dashboard' => 'Dashboard',
        'users' => 'Users and roles',
        'students' => 'Student accounts',
        'payments' => 'Payment verification',
        'inquiries' => 'Inquiries',
        'taxonomy' => 'Programmes, years, subjects, categories',
        'courses' => 'Courses and batches',
        'enrollments' => 'Enrollments',
        'lms' => 'LMS modules and lessons',
        'discussions' => 'Discussion moderation',
        'questions' => 'Question bank',
        'exams' => 'Exams, marking and results',
        'books' => 'Books and stock',
        'orders' => 'Orders, invoices and delivery',
        'resources' => 'Resources and QR codes',
        'notices' => 'Notices',
        'pages' => 'Pages and website content',
        'career' => 'Career, training and research',
        'jobs' => 'Job listings and CV resources',
        'recruitment' => 'Own vacancies: applicants and CVs',
        'reports' => 'Reports and exports',
        'settings' => 'Settings and email routing',
        'activity' => 'Activity logs',
        'backups' => 'Backups',
    ],

    'grants' => [
        'coaching_admin' => ['dashboard', 'students', 'payments', 'inquiries', 'taxonomy', 'courses', 'enrollments', 'lms', 'discussions', 'notices', 'reports'],
        'instructor' => ['dashboard', 'lms', 'discussions', 'questions', 'exams'],
        'publications_admin' => ['dashboard', 'payments', 'inquiries', 'books', 'orders', 'reports'],
        'content_manager' => ['dashboard', 'inquiries', 'resources', 'notices', 'pages', 'career', 'jobs'],
    ],
];
