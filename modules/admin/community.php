<?php

use App\Models;

$sources = Models\Alumnus::SOURCES;

return [
    'menu' => [
        'Community' => [
            'forum-questions', 'forum-answers', 'forum-reports',
            'alumni',
            'webinars', 'webinar-registrations',
            ['Class chat replay', 'admin.community.chat.index', 'message', 'lms'],
            'lesson-chat-messages',
        ],
    ],

    'resources' => [
        'forum-questions' => [
            'model' => Models\ForumQuestion::class, 'perm' => 'discussions',
            'title' => 'Forum questions', 'singular' => 'Question', 'icon' => 'help', 'view_url' => 'forum.show',
            'search' => ['title', 'body', 'user.name'],
            'with' => ['user:id,name', 'subject:id,name'],
            'filters' => [
                'is_hidden' => ['label' => 'Status', 'options' => ['0' => 'Visible', '1' => 'Hidden'], 'chips' => true],
                'subject_id' => ['label' => 'Subject', 'model' => Models\Subject::class, 'display' => 'name', 'order_by' => 'name'],
            ],
            'can_create' => false,
            'columns' => [
                'title' => ['label' => 'Question'],
                'user' => ['label' => 'Asked by', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'subject' => ['label' => 'Subject', 'type' => 'relation', 'relation' => 'subject', 'attribute' => 'name'],
                'answers_count' => ['label' => 'Answers'],
                'votes_count' => ['label' => 'Votes'],
                'created_at' => ['label' => 'Asked', 'type' => 'date'],
                'is_hidden' => ['label' => 'Hidden', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:200'],
                'body' => ['type' => 'textarea', 'label' => 'Question', 'rows' => 8, 'rules' => 'required|max:5000'],
                'subject_id' => $subject + ['col' => 6],
                'image' => ['type' => 'image', 'label' => 'Image'],
                'is_hidden' => ['type' => 'toggle', 'label' => 'Hidden from the forum', 'group' => 'Moderation', 'help' => 'Hidden questions disappear from the forum and search. Delete only spam.'],
            ],
        ],

        'forum-answers' => [
            'model' => Models\ForumAnswer::class, 'perm' => 'discussions',
            'title' => 'Forum answers', 'singular' => 'Answer', 'icon' => 'message',
            'search' => ['body', 'user.name'],
            'with' => ['user:id,name', 'question:id,title'],
            'filters' => ['is_hidden' => ['label' => 'Status', 'options' => ['0' => 'Visible', '1' => 'Hidden'], 'chips' => true]],
            'can_create' => false,
            'columns' => [
                'body' => ['label' => 'Answer'],
                'question' => ['label' => 'Question', 'type' => 'relation', 'relation' => 'question', 'attribute' => 'title'],
                'user' => ['label' => 'By', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'votes_count' => ['label' => 'Votes'],
                'created_at' => ['label' => 'Posted', 'type' => 'date'],
                'is_hidden' => ['label' => 'Hidden', 'type' => 'toggle'],
            ],
            'fields' => [
                'body' => ['type' => 'textarea', 'label' => 'Answer', 'rows' => 8, 'rules' => 'required|max:5000'],
                'is_hidden' => ['type' => 'toggle', 'label' => 'Hidden from the forum', 'group' => 'Moderation'],
            ],
        ],

        'forum-reports' => [
            'model' => Models\ForumReport::class, 'perm' => 'discussions',
            'title' => 'Forum reports', 'singular' => 'Report', 'icon' => 'alert', 'view_url' => 'forum.show',
            'search' => ['note', 'user.name'],
            'with' => ['user:id,name', 'question:id,title,slug', 'answer:id,body'],
            'filters' => [
                'status' => ['label' => 'Status', 'options' => Models\ForumReport::STATUSES, 'chips' => true],
                'reason' => ['label' => 'Reason', 'options' => Models\ForumReport::REASONS],
            ],
            'can_create' => false,
            'columns' => [
                'reported_text' => ['label' => 'Reported post'],
                'target' => ['label' => 'Post'],
                'reason' => ['label' => 'Reason', 'type' => 'badge', 'options' => Models\ForumReport::REASONS],
                'user' => ['label' => 'Reported by', 'type' => 'relation', 'relation' => 'user', 'attribute' => 'name'],
                'created_at' => ['label' => 'Reported', 'type' => 'date'],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\ForumReport::STATUSES],
            ],
            'fields' => [
                'reported_text' => ['type' => 'info', 'label' => 'Reported post'],
                'note' => ['type' => 'info', 'label' => 'Note from the reporter'],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => Models\ForumReport::STATUSES, 'default' => 'open', 'col' => 6, 'help' => 'Hide the post itself under Forum questions or Forum answers, then mark this report resolved.'],
                'admin_note' => ['type' => 'textarea', 'label' => 'Moderator note', 'rows' => 3, 'rules' => 'nullable|max:500'],
            ],
        ],

        'alumni' => [
            'model' => Models\Alumnus::class, 'perm' => 'pages',
            'title' => 'Alumni network', 'singular' => 'Alumni record', 'icon' => 'globe',
            'search' => ['name', 'institution', 'current_position', 'city', 'country'],
            'filters' => [
                'is_active' => ['label' => 'Status', 'options' => ['1' => 'Published', '0' => 'Waiting for approval'], 'chips' => true],
                'source' => ['label' => 'Added by', 'options' => $sources, 'chips' => true],
            ],
            'order' => ['created_at', 'desc'],
            'export' => true,
            'export_columns' => [
                'name' => 'Name', 'phone' => 'Mobile', 'batch_label' => 'Batch', 'passing_year' => 'Year', 'exam_passed' => 'Exam passed',
                'current_position' => 'Current position', 'institution' => 'Institution', 'city' => 'City', 'country' => 'Country', 'is_active' => 'Published',
            ],
            'columns' => [
                'photo' => ['type' => 'image'],
                'name' => ['label' => 'Name'],
                'current_position' => ['label' => 'Position'],
                'institution' => ['label' => 'Institution'],
                'country' => ['label' => 'Country'],
                'source' => ['label' => 'Added by', 'type' => 'badge', 'options' => $sources],
                'is_active' => ['label' => 'Published', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Full name', 'rules' => 'required|max:120', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Mobile (private, for verification)', 'rules' => 'nullable|max:20', 'col' => 6],
                'batch_label' => ['type' => 'text', 'label' => 'Batch at Smart Vision', 'rules' => 'nullable|max:80', 'col' => 6, 'help' => 'For example: BNMC Licensing, July 2022 batch'],
                'passing_year' => ['type' => 'number', 'label' => 'Year passed', 'col' => 6],
                'exam_passed' => ['type' => 'text', 'label' => 'Exam passed', 'rules' => 'nullable|max:160', 'help' => 'For example: BNMC licensing exam, Senior Staff Nurse recruitment (PSC)'],
                'current_position' => ['type' => 'text', 'label' => 'Current position', 'rules' => 'required|max:160', 'col' => 6, 'help' => 'For example: Senior Staff Nurse'],
                'institution' => ['type' => 'text', 'label' => 'Institution', 'rules' => 'required|max:200', 'col' => 6, 'help' => 'Write it the same way every time so the filter groups people together, for example: Dhaka Medical College Hospital.'],
                'city' => ['type' => 'text', 'label' => 'City', 'rules' => 'nullable|max:100', 'col' => 6],
                'country' => ['type' => 'text', 'label' => 'Country', 'rules' => 'required|max:100', 'default' => 'Bangladesh', 'col' => 6],
                'latitude' => ['type' => 'decimal', 'label' => 'Latitude (optional)', 'col' => 6],
                'longitude' => ['type' => 'decimal', 'label' => 'Longitude (optional)', 'col' => 6],
                'quote' => ['type' => 'textarea', 'label' => 'A line from them', 'rows' => 3, 'rules' => 'nullable|max:400'],
                'photo' => ['type' => 'image', 'label' => 'Photo', 'help' => 'Square photo, at least 400 x 400 px. Publish only with the person\'s permission.'],
                'consent' => ['type' => 'toggle', 'label' => 'The person agreed to be listed publicly', 'group' => 'Publishing'],
                'source' => ['type' => 'select', 'label' => 'Added by', 'options' => $sources, 'default' => 'admin', 'group' => 'Publishing'],
                'sort_order' => $order,
                'is_active' => ['type' => 'toggle', 'label' => 'Published', 'default' => true, 'group' => 'Publishing'],
            ],
        ],

        'webinars' => [
            'model' => Models\Webinar::class, 'perm' => 'career',
            'title' => 'Weekly webinars', 'singular' => 'Webinar', 'icon' => 'video', 'view_url' => 'webinars.show',
            'search' => ['title', 'speaker_name'],
            'order' => ['starts_at', 'desc'],
            'date_filter' => 'starts_at',
            'columns' => [
                'speaker_photo' => ['type' => 'image'],
                'title' => ['label' => 'Webinar'],
                'starts_at' => ['label' => 'Starts', 'type' => 'date'],
                'speaker_name' => ['label' => 'Speaker'],
                'registrations' => ['label' => 'Registered', 'type' => 'count', 'relation' => 'registrations'],
                'is_sample' => ['label' => 'Sample', 'type' => 'toggle'],
                'registration_open' => ['label' => 'Registration open', 'type' => 'toggle'],
                'is_active' => ['label' => 'Published', 'type' => 'toggle'],
            ],
            'row_links' => [['Registrations', 'admin.resource.index', 'users', ['webinar-registrations'], 'f_webinar_id']],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:200'],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'title'],
                'excerpt' => ['type' => 'textarea', 'label' => 'One-line summary', 'rows' => 2, 'rules' => 'nullable|max:300'],
                'description' => ['type' => 'richtext', 'label' => 'What the session covers'],
                'starts_at' => ['type' => 'datetime', 'label' => 'Starts at (Dhaka time)', 'rules' => 'required', 'col' => 6],
                'duration_minutes' => ['type' => 'number', 'label' => 'Duration (minutes)', 'default' => 60, 'col' => 6],
                'platform_url' => ['type' => 'url', 'label' => 'Join link (Zoom, Google Meet, YouTube Live)', 'help' => 'Shown only to registered people, from 30 minutes before the start.'],
                'recording_url' => ['type' => 'url', 'label' => 'Recording link (YouTube)', 'help' => 'Add after the session. Past webinars with a recording show the video.'],
                'speaker_name' => ['type' => 'text', 'label' => 'Speaker name', 'rules' => 'nullable|max:120', 'col' => 6, 'group' => 'Speaker'],
                'speaker_title' => ['type' => 'text', 'label' => 'Speaker title', 'rules' => 'nullable|max:200', 'col' => 6, 'group' => 'Speaker'],
                'speaker_photo' => ['type' => 'image', 'label' => 'Speaker photo', 'group' => 'Speaker'],
                'registration_open' => ['type' => 'toggle', 'label' => 'Registration open', 'default' => true, 'group' => 'Publishing'],
                'is_sample' => ['type' => 'toggle', 'label' => 'Sample content (replace with a real session or turn off)', 'default' => false, 'group' => 'Publishing'],
                'is_active' => $active,
            ] + $seo,
        ],

        'webinar-registrations' => [
            'model' => Models\WebinarRegistration::class, 'perm' => 'career',
            'title' => 'Webinar registrations', 'singular' => 'Registration', 'icon' => 'users',
            'search' => ['name', 'phone', 'email'],
            'with' => ['webinar:id,title'],
            'filters' => ['webinar_id' => ['label' => 'Webinar', 'model' => Models\Webinar::class, 'display' => 'title', 'order_by' => 'starts_at']],
            'can_create' => false,
            'export' => true,
            'export_columns' => ['name' => 'Name', 'phone' => 'Mobile', 'email' => 'Email', 'webinar.title' => 'Webinar', 'created_at' => 'Registered', 'reminded_at' => 'Reminded'],
            'columns' => [
                'name' => ['label' => 'Name'],
                'phone' => ['label' => 'Mobile', 'type' => 'code'],
                'email' => ['label' => 'Email'],
                'webinar' => ['label' => 'Webinar', 'type' => 'relation', 'relation' => 'webinar', 'attribute' => 'title'],
                'created_at' => ['label' => 'Registered', 'type' => 'date'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Mobile', 'rules' => 'required|max:20', 'col' => 6],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email|max:150'],
            ],
        ],

        'lesson-chat-messages' => [
            'model' => Models\LessonChatMessage::class, 'perm' => 'lms',
            'title' => 'Class chat messages', 'singular' => 'Chat message', 'icon' => 'message',
            'search' => ['body', 'name'],
            'with' => ['lesson:id,title'],
            'filters' => [
                'source' => ['label' => 'Source', 'options' => ['live' => 'Sent in class', 'import' => 'Imported'], 'chips' => true],
                'is_hidden' => ['label' => 'Status', 'options' => ['0' => 'Visible', '1' => 'Hidden'], 'chips' => true],
            ],
            'can_create' => false,
            'columns' => [
                'body' => ['label' => 'Message'],
                'name' => ['label' => 'From'],
                'lesson' => ['label' => 'Lesson', 'type' => 'relation', 'relation' => 'lesson', 'attribute' => 'title'],
                'created_at' => ['label' => 'Saved', 'type' => 'date'],
                'is_hidden' => ['label' => 'Hidden', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'From', 'rules' => 'required|max:120'],
                'body' => ['type' => 'textarea', 'label' => 'Message', 'rows' => 3, 'rules' => 'required|max:2000'],
                'is_hidden' => ['type' => 'toggle', 'label' => 'Hidden from students', 'group' => 'Moderation'],
            ],
        ],
    ],
];
