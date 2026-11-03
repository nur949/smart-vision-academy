<?php

// Jobs & Recruitment.
return [
    'jobs' => [
        'title' => 'Jobs and recruitment', 'icon' => 'briefcase',
        'fields' => [
            'jobs_intro' => ['type' => 'textarea', 'label' => 'Jobs page intro', 'rows' => 2, 'default' => 'For nurses, midwives and roles open to their qualifications and experience. Every listing links to the original application.'],
            'jobs_reminders_enabled' => ['type' => 'toggle', 'label' => 'Deadline reminders for saved jobs', 'default' => true, 'help' => 'Sent once, three days before the deadline, only to learners who ticked "Remind me". Goes as an in-app notice, browser push and email when email sending is set up.'],
            'employer_registration_open' => ['type' => 'toggle', 'label' => 'Employers can register and post jobs', 'default' => true],
            'employer_auto_approve' => ['type' => 'toggle', 'label' => 'Verify new employers automatically', 'default' => false, 'help' => 'Keep this off so every organisation is checked before its jobs go live.'],
            'employer_job_needs_approval' => ['type' => 'toggle', 'label' => 'Employer jobs need approval before going live', 'default' => true],
            'employer_paid_posting' => ['type' => 'toggle', 'label' => 'Paid job posting', 'default' => false, 'help' => 'Off: employers post for free (within the monthly limit below). On: each job uses one post from a package bought under Job post packages.'],
            'employer_free_posts_per_month' => ['type' => 'number', 'label' => 'Free job posts per employer per month', 'default' => 10, 'help' => '0 means no limit. Used only while paid posting is off.'],
            'jobs_cv_retention_days' => ['type' => 'number', 'label' => 'Keep own-vacancy CVs for (days after the deadline)', 'default' => 180, 'help' => 'Minimum 30. CVs of appointed staff are kept.'],
        ],
    ],
];
