<?php

use App\Models;

/*
| OSCE circuits and attempts. Stations are the OSCE checklists under Study
| tools; a circuit picks 4 to 8 of them. The examiner desk and the attempt
| detail page are custom screens in Admin\OsceController.
*/

$oscePublishing = ['group' => 'Publishing'];

return [
    'menu' => [
        'Exams' => [
            'osce-exams',
            ['OSCE examiner', 'admin.osce.examine', 'stethoscope', 'exams'],
            'osce-attempts',
        ],
    ],

    'resources' => [
        'osce-exams' => [
            'model' => Models\OsceExam::class, 'perm' => 'exams',
            'title' => 'OSCE circuits', 'singular' => 'OSCE circuit', 'icon' => 'clipboard-check', 'view_url' => 'osce.show',
            'search' => ['title'],
            'order' => ['sort_order', 'asc'],
            'filters' => ['mode' => ['label' => 'Mode', 'options' => Models\OsceExam::MODES, 'chips' => true]],
            'extra_actions' => [['Examiner desk', 'admin.osce.examine', 'stethoscope']],
            'columns' => [
                'title' => ['label' => 'Circuit'],
                'mode' => ['label' => 'Mode', 'type' => 'badge', 'options' => Models\OsceExam::MODES],
                'access' => ['label' => 'Access', 'type' => 'badge', 'options' => Models\OsceExam::ACCESS],
                'stations' => ['label' => 'Stations', 'type' => 'count', 'relation' => 'stations'],
                'attempts' => ['label' => 'Attempts', 'type' => 'count', 'relation' => 'attempts'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Circuit title', 'rules' => 'required|max:200'],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'title'],
                'description' => ['type' => 'textarea', 'label' => 'What the candidate should know', 'rows' => 3, 'rules' => 'nullable|max:3000'],
                'stations' => ['type' => 'multiselect', 'label' => 'Stations (4 to 8)', 'relation' => 'stations', 'model' => Models\OsceChecklist::class, 'display' => 'title', 'order_by' => 'sort_order', 'scope' => ['is_active', true], 'help' => 'Stations come from Study tools > OSCE checklists, where each one has its task card, marks and time. The circuit runs them in the checklist sort order.'],
                'mode' => ['type' => 'select', 'label' => 'Mode', 'options' => Models\OsceExam::MODES, 'default' => 'practice', 'col' => 6, 'help' => 'Practice: the student runs it and marks themselves or a friend marks. Examined: only a staff examiner can start it from the Examiner desk.'],
                'access' => ['type' => 'select', 'label' => 'Who can take it', 'options' => Models\OsceExam::ACCESS, 'default' => 'free', 'col' => 6],
                'course_id' => ['type' => 'belongs', 'label' => 'Linked course', 'model' => Models\Course::class, 'display' => 'title', 'order_by' => 'title', 'help' => 'Required when access is limited to course students.'],
                'reading_seconds' => ['type' => 'number', 'label' => 'Reading time before each station (seconds)', 'rules' => 'nullable|min:0|max:600', 'help' => 'Leave empty to use the default from Site settings > OSCE.', 'group' => 'Timing and pass mark'],
                'pass_percent' => ['type' => 'number', 'label' => 'Overall pass mark (%)', 'default' => 60, 'rules' => 'required|min:0|max:100', 'group' => 'Timing and pass mark'],
                'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.'] + $oscePublishing,
                'is_active' => ['type' => 'toggle', 'label' => 'Active', 'default' => true] + $oscePublishing,
            ],
        ],

        'osce-attempts' => [
            'model' => Models\OsceAttempt::class, 'perm' => 'exams',
            'title' => 'OSCE attempts', 'singular' => 'OSCE attempt', 'icon' => 'list', 'label' => 'code',
            'search' => ['code', 'user.name', 'user.phone'],
            'filters' => [
                'status' => ['label' => 'Status', 'options' => Models\OsceAttempt::STATUSES, 'chips' => true],
                'mode' => ['label' => 'Mode', 'options' => Models\OsceAttempt::MODES],
                'osce_exam_id' => ['label' => 'Circuit', 'model' => Models\OsceExam::class, 'display' => 'title', 'order_by' => 'title'],
                'passed' => ['label' => 'Result', 'options' => ['1' => 'Pass', '0' => 'Not passed']],
            ],
            'order' => ['id', 'desc'],
            'date_filter' => 'started_at',
            'can_create' => false,
            'can_delete' => false,
            'export' => true,
            'row_links' => [['Result', 'admin.osce.attempt', 'eye', []]],
            'columns' => [
                'code' => ['label' => 'Attempt', 'type' => 'code'],
                'user' => ['label' => 'Candidate', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'exam' => ['label' => 'Circuit', 'type' => 'relation', 'relation' => 'exam', 'attribute' => 'title'],
                'examiner' => ['label' => 'Examiner', 'type' => 'relation', 'relation' => 'examiner', 'attribute' => 'name'],
                'mode' => ['label' => 'Mode', 'type' => 'badge', 'options' => Models\OsceAttempt::MODES],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\OsceAttempt::STATUSES],
                'percentage' => ['label' => 'Score %'],
                'passed' => ['label' => 'Result', 'type' => 'badge', 'options' => [1 => 'Pass', 0 => 'Not passed']],
                'started_at' => ['label' => 'Started', 'type' => 'date'],
            ],
            'export_columns' => [
                'code' => 'Attempt', 'user.name' => 'Candidate', 'user.phone' => 'Mobile', 'exam.title' => 'Circuit', 'examiner.name' => 'Examiner',
                'mode' => 'Mode', 'status' => 'Status', 'score' => 'Score', 'total' => 'Out of', 'percentage' => 'Score %',
                'stations_passed' => 'Stations passed', 'passed' => 'Passed', 'started_at' => 'Started', 'completed_at' => 'Finished',
            ],
            'fields' => [
                'code' => ['type' => 'info', 'label' => 'Attempt'],
                'status' => ['type' => 'info', 'label' => 'Status'],
                'percentage' => ['type' => 'info', 'label' => 'Score %'],
            ],
        ],
    ],
];
