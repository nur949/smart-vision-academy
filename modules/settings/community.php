<?php

return [
    'community' => [
        'title' => 'Community', 'icon' => 'users',
        'fields' => [
            'community_title' => ['type' => 'text', 'label' => 'Community page heading', 'default' => 'Study together, *ask freely*'],
            'community_intro' => ['type' => 'textarea', 'label' => 'Community page intro', 'rows' => 2, 'default' => 'Ask doubts, find a study partner from your batch, join the weekly webinar and see where our students work now.'],
            'forum_enabled' => ['type' => 'toggle', 'label' => 'Doubt forum', 'default' => true],
            'forum_senior_min_accepted' => ['type' => 'number', 'label' => 'Accepted answers needed for the Senior badge', 'default' => 5],
            'alumni_intro' => ['type' => 'textarea', 'label' => 'Alumni page intro', 'rows' => 2, 'default' => 'Nurses and midwives who prepared with us, and where they work today.'],
            'alumni_submissions' => ['type' => 'toggle', 'label' => 'Let former students send their details for the alumni page', 'default' => true, 'help' => 'Submissions wait for approval under Community, Alumni network.'],
            'live_chat_enabled' => ['type' => 'toggle', 'label' => 'Class chat during live lessons', 'default' => true, 'help' => 'Opens 30 minutes before a live lesson and closes 30 minutes after it ends. Saved and shown under the recording.'],
            'webinar_reminder_hours' => ['type' => 'number', 'label' => 'Send webinar reminders this many hours before', 'default' => 3],
        ],
    ],
];
