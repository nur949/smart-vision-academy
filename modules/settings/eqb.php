<?php

return [
    'eqb' => [
        'title' => 'Question paper builder', 'icon' => 'file-text',
        'fields' => [
            'eqb_enabled' => ['type' => 'toggle', 'label' => 'Let learners build their own question papers', 'default' => true, 'help' => 'Off: the builder, the basket and My papers are hidden, and the Add to paper button disappears from the Question Bank.'],
            'eqb_free_questions' => ['type' => 'number', 'label' => 'Questions per paper without Pro', 'default' => 20, 'help' => 'Smart Vision Pro has no limit (up to 300 per paper). The answer key and explanations are for Pro only, and only for answers already released in the Question Bank.'],
        ],
    ],
];
