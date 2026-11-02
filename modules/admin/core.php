<?php

use App\Models;

// Website improvement plan: syllabus explorer chapters.
return [
    'menu' => ['Question Bank' => ['syllabus-chapters']],
    'resources' => [
        'syllabus-chapters' => [
            'model' => Models\SyllabusChapter::class, 'perm' => 'questions',
            'title' => 'Syllabus chapters', 'singular' => 'Chapter', 'icon' => 'list', 'view_url' => null,
            'search' => ['title', 'title_bn'],
            'filters' => ['subject_id' => ['label' => 'Subject', 'model' => Models\Subject::class, 'display' => 'name']],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'title' => ['label' => 'Chapter'],
                'subject' => ['label' => 'Subject', 'type' => 'relation', 'relation' => 'subject', 'attribute' => 'name'],
                'marks' => ['label' => 'Marks'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'subject_id' => ['type' => 'belongs', 'label' => 'Subject', 'model' => Models\Subject::class, 'display' => 'name', 'order_by' => 'name', 'rules' => 'required'],
                'title' => ['type' => 'text', 'label' => 'Chapter', 'rules' => 'required|max:200', 'col' => 6],
                'title_bn' => ['type' => 'text', 'label' => 'Chapter in Bangla', 'col' => 6],
                'topics' => ['type' => 'list', 'label' => 'Topics in this chapter', 'rows' => 8, 'help' => 'One per line, written exactly as the topic on the questions (see Question bank > Questions). Topics not in any chapter still show under the subject.'],
                'marks' => ['type' => 'number', 'label' => 'Marks in the exam', 'help' => 'Optional, from the official mark distribution.'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],
    ],
];
