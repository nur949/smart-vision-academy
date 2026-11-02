<?php

return [
    'exampro' => [
        'title' => 'Exam system', 'icon' => 'timer',
        'fields' => [
            'exampro_sub_price' => ['type' => 'money', 'label' => 'Monthly subscription price (Tk)', 'default' => 99, 'help' => 'Unlimited access to every test set to the Paid tier.'],
            'exampro_sub_days' => ['type' => 'number', 'label' => 'Subscription length (days)', 'default' => 30],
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
