<?php

return [
    'osce' => [
        'title' => 'OSCE', 'icon' => 'clipboard-check',
        'fields' => [
            'osce_reading_seconds' => ['type' => 'number', 'label' => 'Reading time before each station (seconds)', 'default' => 60, 'help' => 'The candidate reads the task card for this long before the station clock starts. A circuit can set its own.'],
            'osce_intro' => ['type' => 'textarea', 'label' => 'OSCE page introduction', 'rows' => 3, 'default' => 'Practise the practical exam the way it is run: a task card, a reading minute, a timed station and a marked checklist. Do a circuit alone or with a friend as the examiner, and see which kind of station needs more work.'],
        ],
    ],
];
