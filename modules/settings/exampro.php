<?php

return [
    'exampro' => [
        'title' => 'Exam system', 'icon' => 'timer',
        'fields' => [
            'exampro_sub_price' => ['type' => 'money', 'label' => 'Smart Vision Pro: 1 month price (Tk)', 'default' => 99, 'help' => 'Pro opens every paid test and the full Question Bank.'],
            'exampro_sub_days' => ['type' => 'number', 'label' => 'Smart Vision Pro: 1 month length (days)', 'default' => 30],
            'exampro_plan_3_price' => ['type' => 'money', 'label' => 'Smart Vision Pro: 3 months price (Tk)', 'default' => 249, 'help' => 'Leave 0 to hide this plan.'],
            'exampro_plan_6_price' => ['type' => 'money', 'label' => 'Smart Vision Pro: 6 months price (Tk)', 'default' => 449, 'help' => 'Leave 0 to hide this plan.'],
            'exampro_plan_12_price' => ['type' => 'money', 'label' => 'Smart Vision Pro: 12 months price (Tk)', 'default' => 799, 'help' => 'Leave 0 to hide this plan.'],
            'qb_pro_enabled' => ['type' => 'toggle', 'label' => 'Question Bank needs Pro', 'default' => true, 'help' => 'Off: the whole Question Bank is free for everyone.'],
            'qb_free_questions' => ['type' => 'number', 'label' => 'Free answers at the start of every paper', 'default' => 10],
            'qb_free_daily' => ['type' => 'number', 'label' => 'Free answers and practice per day (logged-in learners)', 'default' => 20, 'help' => 'Counts answers revealed outside the free part of a paper, fast practice and mock test questions.'],
            'qb_pro_with_course' => ['type' => 'toggle', 'label' => 'Enrolled course students get Pro', 'default' => true],
            'exampro_weekly_day' => ['type' => 'select', 'label' => 'Weekly free test day', 'default' => '5', 'options' => ['6' => 'Saturday', '0' => 'Sunday', '1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday'], 'help' => 'Shown as the next slot when no weekly test is scheduled yet.'],
            'exampro_weekly_time' => ['type' => 'text', 'label' => 'Weekly free test time (24h, Dhaka)', 'default' => '21:00', 'help' => 'For example 21:00 for 9 PM.'],
            'exampro_daily_size' => ['type' => 'number', 'label' => 'Daily MCQ: questions per day', 'default' => 10, 'help' => 'Between 3 and 30. Changing it applies from the next day.'],
            'exampro_daily_notify' => ['type' => 'toggle', 'label' => 'Daily MCQ: notify students who opted in', 'default' => true],
            'exampro_scholarship_bands' => ['type' => 'textarea', 'label' => 'Scholarship bands', 'rows' => 4, 'default' => "80:50\n65:30\n50:15", 'help' => 'One per line: minimum score % then waiver %. 80:50 means 80% or more earns 50% off the course fee.'],
            'exampro_scholarship_cap' => ['type' => 'number', 'label' => 'Scholarship cap (% of the listed fee)', 'default' => 50, 'help' => 'The most a student can save on a course fee when the scholarship is combined with other discounts.'],
            'exampro_scholarship_days' => ['type' => 'number', 'label' => 'Scholarship valid for (days)', 'default' => 60],
        ],
    ],
];
