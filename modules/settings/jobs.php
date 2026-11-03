<?php

// Jobs & Recruitment.
return [
    'jobs' => [
        'title' => 'Jobs and recruitment', 'icon' => 'briefcase',
        'fields' => [
            'jobs_intro' => ['type' => 'textarea', 'label' => 'Jobs page intro', 'rows' => 2, 'default' => 'For nurses, midwives and roles open to their qualifications and experience. Every listing links to the original application.'],
            'jobs_reminders_enabled' => ['type' => 'toggle', 'label' => 'Deadline reminders for saved jobs', 'default' => true, 'help' => 'Sent once, three days before the deadline, only to learners who ticked "Remind me". Goes as an in-app notice, browser push and email when email sending is set up.'],
            'jobs_cv_retention_days' => ['type' => 'number', 'label' => 'Keep own-vacancy CVs for (days after the deadline)', 'default' => 180, 'help' => 'Minimum 30. CVs of appointed staff are kept.'],
        ],
    ],
];
