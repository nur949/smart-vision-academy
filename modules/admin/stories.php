<?php

use App\Models;

// Required from config/admin.php: $active, $order and $course come from there.
$exams = Models\SuccessEntry::EXAMS;
$displayModes = Models\SuccessEntry::DISPLAY_MODES;

return [
    'menu' => [
        'Success & reviews' => [
            'success-entries',
            'video-reviews',
            'result-stats',
            'testimonials',
            'course-reviews',
        ],
    ],

    'resources' => [
        'success-entries' => [
            'model' => Models\SuccessEntry::class, 'perm' => 'pages',
            'title' => 'Success gallery', 'singular' => 'Result', 'icon' => 'trophy',
            'search' => ['name', 'batch', 'result', 'current_institution'],
            'with' => ['course'],
            'order' => ['is_active', 'asc'],
            'filters' => [
                'is_active' => ['label' => 'Status', 'options' => ['0' => 'Waiting for approval', '1' => 'Published'], 'chips' => true],
                'exam' => ['label' => 'Exam', 'options' => $exams],
                'year' => ['label' => 'Year', 'options' => array_combine(Models\SuccessEntry::years(), Models\SuccessEntry::years())],
                'course_id' => ['label' => 'Course', 'model' => Models\Course::class, 'display' => 'title', 'order_by' => 'title'],
            ],
            'export' => true,
            'columns' => [
                'photo' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'exam' => ['label' => 'Exam', 'type' => 'badge', 'options' => $exams],
                'result' => ['label' => 'Result'],
                'year' => ['label' => 'Year'],
                'created_at' => ['label' => 'Received', 'type' => 'date'],
                'is_featured' => ['label' => 'Featured', 'type' => 'toggle'],
                'is_active' => ['label' => 'Published', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Full name', 'rules' => 'required|max:120', 'col' => 6],
                'display_mode' => ['type' => 'select', 'label' => 'Show name as', 'options' => $displayModes, 'default' => 'full', 'rules' => 'required', 'col' => 6, 'help' => 'Students choose this when they submit. Respect their choice.'],
                'photo' => ['type' => 'image', 'label' => 'Photo', 'help' => 'Square photo, at least 400 px. Hidden when the name is anonymous.'],
                'exam' => ['type' => 'select', 'label' => 'Exam', 'options' => $exams, 'rules' => 'required', 'col' => 6],
                'year' => ['type' => 'number', 'label' => 'Year', 'rules' => 'required|integer|min:2015|max:2100', 'default' => (int) date('Y'), 'col' => 3],
                'merit_position' => ['type' => 'number', 'label' => 'Merit position', 'rules' => 'nullable|integer|min:1', 'col' => 3],
                'result' => ['type' => 'text', 'label' => 'Result', 'rules' => 'required|max:160', 'help' => 'For example: Passed, Merit 14, Selected for DGNM posting.'],
                'course_id' => $course + ['col' => 6],
                'batch' => ['type' => 'text', 'label' => 'Batch', 'col' => 6, 'rules' => 'nullable|max:120'],
                'quote' => ['type' => 'textarea', 'label' => 'Quote', 'rows' => 3, 'rules' => 'nullable|max:600'],
                'current_position' => ['type' => 'text', 'label' => 'Current position', 'group' => 'Where are they now', 'col' => 4, 'rules' => 'nullable|max:160'],
                'current_institution' => ['type' => 'text', 'label' => 'Workplace / institution', 'group' => 'Where are they now', 'col' => 4, 'rules' => 'nullable|max:160'],
                'country' => ['type' => 'text', 'label' => 'Country', 'group' => 'Where are they now', 'col' => 4, 'rules' => 'nullable|max:80'],
                'is_featured' => ['type' => 'toggle', 'label' => 'Feature at the top of the gallery', 'group' => 'Publishing'],
                'sort_order' => $order,
                'is_active' => ['type' => 'toggle', 'label' => 'Published', 'default' => true, 'group' => 'Publishing', 'help' => 'Student submissions arrive unpublished.'],
            ],
        ],

        'video-reviews' => [
            'model' => Models\VideoReview::class, 'perm' => 'pages',
            'title' => 'Video reviews', 'singular' => 'Video review', 'icon' => 'video',
            'search' => ['name', 'batch', 'quote'],
            'with' => ['course'],
            'order' => ['is_approved', 'asc'],
            'filters' => [
                'is_approved' => ['label' => 'Status', 'options' => ['0' => 'Waiting for approval', '1' => 'Published'], 'chips' => true],
                'exam' => ['label' => 'Exam', 'options' => $exams],
                'course_id' => ['label' => 'Course', 'model' => Models\Course::class, 'display' => 'title', 'order_by' => 'title'],
            ],
            'columns' => [
                'poster' => ['type' => 'image'],
                'name' => ['label' => 'Student'],
                'course' => ['label' => 'Course', 'type' => 'relation', 'relation' => 'course', 'attribute' => 'title'],
                'video_url' => ['label' => 'Link'],
                'created_at' => ['label' => 'Received', 'type' => 'date'],
                'is_approved' => ['label' => 'Published', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'col' => 6],
                'batch' => ['type' => 'text', 'label' => 'Batch', 'rules' => 'nullable|max:120', 'col' => 6],
                'course_id' => $course + ['col' => 6],
                'exam' => ['type' => 'select', 'label' => 'Exam', 'options' => ['' => 'Not set'] + $exams, 'col' => 6],
                'video_path' => ['type' => 'video', 'label' => 'Video file (mp4 / webm)', 'help' => 'Watch it fully before publishing. Student uploads also accept .mov.'],
                'video_url' => ['type' => 'url', 'label' => 'Or a YouTube / Facebook link', 'help' => 'Facebook videos open on Facebook; YouTube plays on the page.'],
                'poster' => ['type' => 'image', 'label' => 'Poster image', 'help' => 'Shown before the video loads. YouTube links use their own thumbnail when empty.'],
                'quote' => ['type' => 'textarea', 'label' => 'One-line quote', 'rows' => 2, 'rules' => 'nullable|max:300'],
                'sort_order' => $order,
                'is_approved' => ['type' => 'toggle', 'label' => 'Published', 'default' => true, 'group' => 'Publishing', 'help' => 'To reject a student video, delete it.'],
            ],
        ],

        'result-stats' => [
            'model' => Models\ResultStat::class, 'perm' => 'pages',
            'title' => 'Result numbers', 'singular' => 'Result row', 'icon' => 'bar-chart',
            'order' => ['year', 'desc'],
            'filters' => [
                'exam' => ['label' => 'Exam', 'options' => $exams],
            ],
            'columns' => [
                'year' => ['label' => 'Year'],
                'exam' => ['label' => 'Exam', 'type' => 'badge', 'options' => $exams],
                'appeared' => ['label' => 'Appeared'],
                'passed' => ['label' => 'Passed'],
                'govt_job_count' => ['label' => 'Govt jobs'],
                'is_active' => ['label' => 'Shown', 'type' => 'toggle'],
            ],
            'fields' => [
                'year' => ['type' => 'number', 'label' => 'Year', 'rules' => 'required|integer|min:2015|max:2100', 'default' => (int) date('Y'), 'col' => 4],
                'exam' => ['type' => 'select', 'label' => 'Exam', 'options' => $exams, 'rules' => 'required', 'col' => 8],
                'appeared' => ['type' => 'number', 'label' => 'Students who sat the exam', 'rules' => 'required|integer|min:1', 'col' => 6],
                'passed' => ['type' => 'number', 'label' => 'Passed', 'rules' => 'required|integer|min:0', 'col' => 6],
                'govt_job_count' => ['type' => 'number', 'label' => 'Got a government job', 'rules' => 'nullable|integer|min:0', 'col' => 6],
                'merit_top10' => ['type' => 'number', 'label' => 'In the top 10 merit list', 'rules' => 'nullable|integer|min:0', 'col' => 6],
                'note' => ['type' => 'text', 'label' => 'Note', 'rules' => 'nullable|max:300', 'help' => 'Source or remark, for example: BNMC result published 12 March.'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],
    ],
];
