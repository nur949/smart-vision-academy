<?php

use App\Models;

// Student account: requests for a business (employer or teacher) account.
return [
    'menu' => [
        'Operations' => ['business-applications'],
    ],
    'resources' => [
        'business-applications' => [
            'model' => Models\BusinessApplication::class, 'perm' => 'students',
            'title' => 'Business account requests', 'singular' => 'Business account request', 'icon' => 'briefcase', 'label' => 'business_name',
            'search' => ['business_name', 'phone', 'details'],
            'filters' => [
                'status' => ['label' => 'Status', 'options' => Models\BusinessApplication::STATUSES, 'chips' => true],
                'type' => ['label' => 'Type', 'options' => Models\BusinessApplication::TYPES],
            ],
            'order' => ['id', 'desc'],
            'export' => true,
            'can_create' => false,
            'form_intro' => 'admin.account.business-intro',
            'extra_actions' => [
                ['Invite a teacher', 'admin.teachers.create', 'plus'],
                ['Employers', 'admin.resource.index', 'building', ['employers']],
            ],
            'columns' => [
                'business_name' => ['label' => 'Business'],
                'type' => ['label' => 'Type', 'type' => 'badge', 'options' => Models\BusinessApplication::TYPES],
                'user' => ['label' => 'Student', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'phone' => ['label' => 'Phone'],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\BusinessApplication::STATUSES],
                'created_at' => ['label' => 'Received', 'type' => 'date'],
            ],
            'fields' => [
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => Models\BusinessApplication::STATUSES, 'col' => 6, 'help' => 'Approval is manual: set the account up first (see the steps above), then mark the request approved. The student sees this status on the business account page.'],
                'staff_note' => ['type' => 'textarea', 'label' => 'Staff note', 'rows' => 3, 'rules' => 'nullable|max:2000', 'help' => 'Internal. Call notes, reasons, the account you created.'],
            ],
        ],
    ],
];
