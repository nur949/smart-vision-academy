<?php

// Website improvement plan: home demo class, reminders and browser push.
return [
    'home' => [
        'sections' => ['demo' => ['label' => 'Demo class', 'fields' => [
            'home_demo_video' => ['type' => 'url', 'label' => 'Demo class video (YouTube, Vimeo or Drive)', 'help' => 'Shown on the home page as a free demo lecture. Leave empty to use the first course that has a sample class video.'],
            'home_demo_title' => ['type' => 'text', 'label' => 'Demo class heading', 'default' => 'Watch a free demo class'],
            'home_demo_text' => ['type' => 'textarea', 'label' => 'Demo class text', 'rows' => 2, 'default' => 'See how our teachers explain a topic before you enroll. Real class, real teacher, no sign-up needed.'],
        ]]],
    ],
    'lms' => [
        'fields' => [
            'push_enabled' => ['type' => 'toggle', 'label' => 'Send browser push notifications', 'default' => true, 'help' => 'Students who allow notifications get class reminders, results and notices on their phone or computer.'],
            'sms_class_reminder' => ['type' => 'toggle', 'label' => 'SMS reminder one hour before a live class', 'default' => true, 'help' => 'Only sends when an SMS gateway is set up.'],
            'sms_daily_mcq' => ['type' => 'toggle', 'label' => 'SMS when the daily 10 MCQ are ready', 'default' => false, 'help' => 'Only to students who turned on daily MCQ alerts. Costs one SMS per student per day.'],
        ],
    ],
];
