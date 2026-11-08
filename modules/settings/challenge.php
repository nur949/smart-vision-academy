<?php

return [
    'challenge' => [
        'title' => 'Challenges', 'icon' => 'trophy',
        'fields' => [
            'challenge_enabled' => ['type' => 'toggle', 'label' => 'Let students challenge each other', 'default' => true, 'help' => 'Off hides the Challenge button and closes the challenge pages. Past results stay in the admin list.'],
            'challenge_max_questions' => ['type' => 'number', 'label' => 'Most questions in one challenge', 'default' => 50, 'help' => 'Between 5 and 50. Values outside this range are clamped.'],
            'challenge_expiry_hours' => ['type' => 'number', 'label' => 'Hours to accept and play', 'default' => 48, 'help' => 'Between 1 and 168. An invitation nobody accepts in this time expires. Players who have not played by then lose their turn.'],
        ],
    ],
];
