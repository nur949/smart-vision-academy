<?php

/* Teacher panel options, merged into the existing LMS settings tab. */
return [
    'lms' => [
        'title' => 'LMS', 'icon' => 'book-open',
        'fields' => [
            'teach_require_approval' => ['type' => 'toggle', 'label' => 'Require approval for teacher uploads', 'default' => true, 'help' => 'Lessons, materials and questions an instructor adds stay hidden from students until an admin approves them under Content approvals.'],
            'teach_live_sms' => ['type' => 'toggle', 'label' => 'Text students when a live class is scheduled', 'default' => false, 'help' => 'Uses the SMS gateway. The in-app notice is always sent.'],
            'teach_quiet_days' => ['type' => 'number', 'label' => 'Flag a student as inactive after this many days', 'default' => 7],
        ],
    ],
];
