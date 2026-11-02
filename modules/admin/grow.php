<?php

use App\Models;

return [
    'menu' => [
        'Growth' => [
            'leads', 'lead-magnets', 'popups', 'referrals', 'user-credits', 'enrollment-groups',
            ['Installments', 'admin.grow.installments', 'wallet', 'enrollments'],
        ],
    ],

    'resources' => [
        'leads' => [
            'model' => Models\Lead::class, 'perm' => 'inquiries',
            'title' => 'Leads', 'singular' => 'Lead', 'icon' => 'user-check', 'label' => 'name',
            'search' => ['name', 'phone', 'email', 'source'],
            'filters' => [
                'status' => ['label' => 'Status', 'options' => Models\Lead::STATUSES, 'chips' => true],
                'lead_magnet_id' => ['label' => 'Free PDF', 'model' => Models\LeadMagnet::class, 'display' => 'title'],
            ],
            'with' => ['magnet'],
            'export' => true,
            'can_create' => false,
            'columns' => [
                'name' => ['label' => 'Name'],
                'phone' => ['label' => 'Phone'],
                'magnet' => ['label' => 'Free PDF', 'type' => 'relation', 'relation' => 'magnet', 'attribute' => 'title'],
                'source' => ['label' => 'Page'],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\Lead::STATUSES],
                'created_at' => ['label' => 'Received', 'type' => 'date'],
            ],
            'export_columns' => ['name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'magnet.title' => 'Free PDF', 'source' => 'Page', 'consent' => 'SMS consent', 'status' => 'Status', 'created_at' => 'Received'],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'rules' => 'required|max:20', 'col' => 6],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email', 'col' => 6],
                'source' => ['type' => 'info', 'label' => 'Page'],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => Models\Lead::STATUSES, 'default' => 'new'],
            ],
        ],

        'lead-magnets' => [
            'model' => Models\LeadMagnet::class, 'perm' => 'pages',
            'title' => 'Free PDFs', 'singular' => 'Free PDF', 'icon' => 'file-text',
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'cover' => ['type' => 'image'],
                'title' => ['label' => 'Title'],
                'leads' => ['label' => 'Leads', 'type' => 'count', 'relation' => 'leads'],
                'download_count' => ['label' => 'Downloads'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title (English)', 'rules' => 'required|max:190', 'col' => 6],
                'title_bn' => ['type' => 'text', 'label' => 'Title (Bangla)', 'rules' => 'nullable|max:190', 'col' => 6],
                'description' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 3, 'help' => 'One or two lines on what is inside.'],
                'file' => ['type' => 'file', 'label' => 'PDF file', 'private' => true, 'mimes' => 'pdf', 'max_kb' => 30720, 'help' => 'Stored privately. Visitors get a time-limited download link after they submit their phone number.'],
                'cover' => ['type' => 'image', 'label' => 'Cover image', 'help' => 'Portrait, about 600 x 800 px.'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'popups' => [
            'model' => Models\Popup::class, 'perm' => 'pages',
            'title' => 'Popups', 'singular' => 'Popup', 'icon' => 'bell',
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'title' => ['label' => 'Title'],
                'trigger' => ['label' => 'Shows', 'type' => 'badge', 'options' => Models\Popup::TRIGGERS],
                'pages' => ['label' => 'Pages', 'type' => 'badge', 'options' => Models\Popup::PAGES],
                'ends_at' => ['label' => 'Ends', 'type' => 'date'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'form_intro' => 'Only one popup shows on a page: the first active one (by sort order) that matches the page, audience and dates. It never shows on the admission, checkout or payment pages.',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'required|max:120'],
                'body' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 3, 'rules' => 'nullable|max:500'],
                'image' => ['type' => 'image', 'label' => 'Image', 'help' => 'Optional, 16:9, about 920 x 520 px.'],
                'button_text' => ['type' => 'text', 'label' => 'Button text', 'rules' => 'nullable|max:40', 'col' => 6],
                'button_url' => ['type' => 'text', 'label' => 'Button link', 'rules' => 'nullable|max:255|starts_with:https://,http://,/', 'col' => 6, 'help' => 'Full link (https://...) or a site path like /courses.'],
                'coupon_code' => ['type' => 'text', 'label' => 'Book coupon code', 'rules' => 'nullable|max:40|alpha_dash', 'help' => 'Optional. Must exist under Publications > Coupons. Coupons apply to printed books only.'],
                'trigger' => ['type' => 'select', 'label' => 'When to show', 'options' => Models\Popup::TRIGGERS, 'default' => 'exit_intent', 'group' => 'Rules', 'col' => 6],
                'delay_seconds' => ['type' => 'number', 'label' => 'Delay (seconds)', 'default' => 10, 'rules' => 'nullable|integer|min:3|max:600', 'group' => 'Rules', 'col' => 3, 'help' => 'Also used on phones for exit intent.'],
                'scroll_percent' => ['type' => 'number', 'label' => 'Scroll (%)', 'default' => 50, 'rules' => 'nullable|integer|min:10|max:95', 'group' => 'Rules', 'col' => 3],
                'pages' => ['type' => 'select', 'label' => 'Pages', 'options' => Models\Popup::PAGES, 'default' => 'all', 'group' => 'Rules', 'col' => 4],
                'audience' => ['type' => 'select', 'label' => 'Who sees it', 'options' => Models\Popup::AUDIENCES, 'default' => 'all', 'group' => 'Rules', 'col' => 4],
                'frequency' => ['type' => 'select', 'label' => 'How often', 'options' => Models\Popup::FREQUENCIES, 'default' => 'session', 'group' => 'Rules', 'col' => 4],
                'starts_at' => ['type' => 'datetime', 'label' => 'Starts', 'group' => 'Rules', 'col' => 6],
                'ends_at' => ['type' => 'datetime', 'label' => 'Ends', 'group' => 'Rules', 'col' => 6],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'referrals' => [
            'model' => Models\Referral::class, 'perm' => 'enrollments',
            'title' => 'Referrals', 'singular' => 'Referral', 'icon' => 'gift', 'label' => 'code',
            'search' => ['code'],
            'filters' => ['status' => ['label' => 'Status', 'options' => Models\Referral::STATUSES, 'chips' => true]],
            'with' => ['referrer', 'referee', 'enrollment'],
            'export' => true,
            'can_create' => false,
            'can_delete' => false,
            'columns' => [
                'code' => ['label' => 'Code', 'type' => 'code'],
                'referrer' => ['label' => 'Referrer', 'type' => 'relation', 'relation' => 'referrer', 'attribute' => 'name'],
                'referee' => ['label' => 'New student', 'type' => 'relation', 'relation' => 'referee', 'attribute' => 'name'],
                'enrollment' => ['label' => 'Enrollment', 'type' => 'relation', 'relation' => 'enrollment', 'attribute' => 'enrollment_no'],
                'discount_amount' => ['label' => 'Discount', 'type' => 'money'],
                'reward_amount' => ['label' => 'Reward', 'type' => 'money'],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\Referral::STATUSES],
                'created_at' => ['label' => 'Date', 'type' => 'date'],
            ],
            'form_intro' => 'Rewards are credited automatically when the new student\'s enrollment is approved. To change a balance, add an entry under Credits.',
            'fields' => [
                'code' => ['type' => 'info', 'label' => 'Code'],
                'discount_amount' => ['type' => 'info', 'label' => 'Discount given'],
                'reward_amount' => ['type' => 'info', 'label' => 'Reward'],
                'status' => ['type' => 'info', 'label' => 'Status'],
            ],
        ],

        'user-credits' => [
            'model' => Models\UserCredit::class, 'perm' => 'enrollments',
            'title' => 'Credits', 'singular' => 'Credit entry', 'icon' => 'wallet', 'label' => 'note',
            'search' => ['note'],
            'filters' => ['type' => ['label' => 'Type', 'options' => Models\UserCredit::TYPES, 'chips' => true]],
            'with' => ['user', 'creator'],
            'export' => true,
            'can_delete' => false,
            'columns' => [
                'user' => ['label' => 'Student', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'amount' => ['label' => 'Amount', 'type' => 'money'],
                'type' => ['label' => 'Type', 'type' => 'badge', 'options' => Models\UserCredit::TYPES],
                'note' => ['label' => 'Note'],
                'creator' => ['label' => 'By', 'type' => 'relation', 'relation' => 'creator', 'attribute' => 'name'],
                'created_at' => ['label' => 'Date', 'type' => 'date'],
            ],
            'form_intro' => 'The ledger never changes old rows. To correct a balance, add a new entry: positive to give credit, negative to take it back. A student\'s balance is the sum of their entries.',
            'fields' => [
                'user_id' => ['type' => 'belongs', 'label' => 'Student', 'model' => Models\User::class, 'display' => 'name', 'order_by' => 'name', 'scope' => ['role', 'student'], 'rules' => 'required'],
                'amount' => ['type' => 'decimal', 'label' => 'Amount (Tk)', 'rules' => 'required|numeric|between:-100000,100000|not_in:0', 'help' => 'Negative to deduct.'],
                'note' => ['type' => 'text', 'label' => 'Reason', 'rules' => 'required|max:190'],
            ],
        ],

        'enrollment-groups' => [
            'model' => Models\EnrollmentGroup::class, 'perm' => 'enrollments',
            'title' => 'Group admissions', 'singular' => 'Group', 'icon' => 'users', 'label' => 'code',
            'search' => ['code'],
            'with' => ['course', 'owner'],
            'can_create' => false,
            'columns' => [
                'code' => ['label' => 'Code', 'type' => 'code'],
                'course' => ['label' => 'Course', 'type' => 'relation', 'relation' => 'course', 'attribute' => 'title'],
                'owner' => ['label' => 'Started by', 'type' => 'relation', 'relation' => 'owner', 'attribute' => 'name'],
                'members' => ['label' => 'Members', 'type' => 'count', 'relation' => 'members'],
                'min_size' => ['label' => 'Needed'],
                'discount_percent' => ['label' => 'Discount %'],
                'completed_at' => ['label' => 'Completed', 'type' => 'date'],
            ],
            'fields' => [
                'code' => ['type' => 'info', 'label' => 'Code'],
                'min_size' => ['type' => 'number', 'label' => 'Students needed', 'rules' => 'required|integer|min:2|max:20', 'col' => 6],
                'discount_percent' => ['type' => 'decimal', 'label' => 'Discount %', 'rules' => 'required|numeric|min:1|max:90', 'col' => 6],
            ],
        ],
    ],
];
