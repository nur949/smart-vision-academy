<?php

use App\Models;

$active = ['type' => 'toggle', 'label' => 'Active', 'default' => true, 'group' => 'Publishing'];
$featured = ['type' => 'toggle', 'label' => 'Featured', 'default' => false, 'group' => 'Publishing'];
$order = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.', 'group' => 'Publishing'];
$seo = [
    'meta_title' => ['type' => 'text', 'label' => 'SEO title', 'group' => 'SEO', 'help' => 'Leave empty to use the title.'],
    'meta_description' => ['type' => 'textarea', 'label' => 'SEO description', 'group' => 'SEO', 'rows' => 3],
];

return [
    'menu' => [
        'Guides and SEO' => ['blog-posts', 'exam-events', 'gov-notices', 'feed-sources', 'salary-scales', 'abroad-guides'],
    ],

    'resources' => [
        'blog-posts' => [
            'model' => Models\BlogPost::class, 'perm' => 'pages',
            'title' => 'Blog and study tips', 'singular' => 'Post', 'icon' => 'pen', 'view_url' => 'blog.show',
            'search' => ['title', 'excerpt'],
            'filters' => ['category' => ['label' => 'Category', 'options' => Models\BlogPost::CATEGORIES, 'chips' => true]],
            'order' => ['published_at', 'desc'],
            'with' => ['author:id,name'],
            'columns' => [
                'cover' => ['type' => 'image'],
                'title' => ['label' => 'Title'],
                'category' => ['label' => 'Category', 'type' => 'badge', 'options' => Models\BlogPost::CATEGORIES],
                'author' => ['label' => 'Author', 'type' => 'relation', 'relation' => 'author', 'attribute' => 'name'],
                'published_at' => ['label' => 'Published', 'type' => 'date'],
                'is_featured' => ['label' => 'Featured', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:200'],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'title', 'help' => 'Use English words for a readable link, for example bnmc-licensing-exam-tips.'],
                'category' => ['type' => 'select', 'label' => 'Category', 'options' => Models\BlogPost::CATEGORIES, 'default' => 'study_tips', 'col' => 6],
                'author_id' => ['type' => 'belongs', 'label' => 'Author', 'model' => Models\PostAuthor::class, 'display' => 'name', 'order_by' => 'name', 'col' => 6, 'help' => 'Empty = you.'],
                'excerpt' => ['type' => 'textarea', 'label' => 'Summary', 'rows' => 2, 'rules' => 'nullable|max:400', 'help' => 'One or two lines for the list and for search results.'],
                'body' => ['type' => 'richtext', 'label' => 'Article', 'help' => 'Reading time is worked out automatically.'],
                'cover' => ['type' => 'image', 'label' => 'Cover photo', 'help' => '1200 x 630 px works best.'],
                'tags' => ['type' => 'list', 'label' => 'Tags', 'rows' => 3, 'help' => 'One per line.'],
                'published_at' => ['type' => 'datetime', 'label' => 'Publish date and time', 'default' => now('Asia/Dhaka')->format('Y-m-d H:i'), 'group' => 'Publishing', 'help' => 'A future time schedules the post. Empty keeps it as a draft.'],
                'is_featured' => $featured,
                'sort_order' => $order,
                'is_active' => $active,
            ] + $seo,
        ],

        'exam-events' => [
            'model' => Models\ExamEvent::class, 'perm' => 'notices',
            'title' => 'Exam calendar', 'singular' => 'Exam date', 'icon' => 'calendar',
            'search' => ['title', 'notes'],
            'filters' => [
                'authority' => ['label' => 'Authority', 'options' => Models\ExamEvent::AUTHORITIES, 'chips' => true],
                'status' => ['label' => 'Status', 'options' => Models\ExamEvent::STATUSES],
            ],
            'order' => ['exam_date', 'desc'],
            'date_filter' => 'exam_date',
            'columns' => [
                'exam_date' => ['label' => 'Exam date', 'type' => 'day'],
                'title' => ['label' => 'Exam'],
                'authority' => ['label' => 'Authority', 'type' => 'badge', 'options' => Models\ExamEvent::AUTHORITIES],
                'application_deadline' => ['label' => 'Apply by', 'type' => 'day'],
                'status' => ['label' => 'Status', 'type' => 'badge', 'options' => Models\ExamEvent::STATUSES],
                'is_active' => ['label' => 'Shown', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Exam', 'rules' => 'required|max:200', 'help' => 'For example: BNMC licensing exam (Diploma in Nursing Science and Midwifery).'],
                'authority' => ['type' => 'select', 'label' => 'Held by', 'options' => Models\ExamEvent::AUTHORITIES, 'default' => 'bnmc', 'col' => 6],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => Models\ExamEvent::STATUSES, 'default' => 'upcoming', 'col' => 6],
                'exam_date' => ['type' => 'date', 'label' => 'Exam date (first day)', 'rules' => 'required', 'col' => 4],
                'exam_end_date' => ['type' => 'date', 'label' => 'Last day (if more than one day)', 'col' => 4],
                'application_deadline' => ['type' => 'date', 'label' => 'Application deadline', 'col' => 4],
                'circular_url' => ['type' => 'url', 'label' => 'Official circular link', 'help' => 'Add dates only from the official circular.'],
                'notes' => ['type' => 'textarea', 'label' => 'Notes', 'rows' => 3, 'rules' => 'nullable|max:1000'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'gov-notices' => [
            'model' => Models\GovNotice::class, 'perm' => 'notices',
            'title' => 'Government notices', 'singular' => 'Notice', 'icon' => 'bell',
            'search' => ['title', 'url'],
            'filters' => [
                'is_active' => ['label' => 'Status', 'options' => ['0' => 'Waiting for review', '1' => 'Published'], 'chips' => true],
                'source' => ['label' => 'Source', 'options' => Models\GovNotice::SOURCES],
            ],
            'order' => ['published_on', 'desc'],
            'date_filter' => 'published_on',
            'columns' => [
                'published_on' => ['label' => 'Date', 'type' => 'day'],
                'title' => ['label' => 'Notice'],
                'source' => ['label' => 'Source', 'type' => 'badge', 'options' => Models\GovNotice::SOURCES],
                'is_active' => ['label' => 'Published', 'type' => 'toggle'],
            ],
            'fields' => [
                'source' => ['type' => 'select', 'label' => 'Source', 'options' => Models\GovNotice::SOURCES, 'default' => 'bnmc', 'col' => 6],
                'published_on' => ['type' => 'date', 'label' => 'Notice date', 'default' => date('Y-m-d'), 'col' => 6],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'required|max:290'],
                'url' => ['type' => 'url', 'label' => 'Link to the official notice', 'rules' => 'required|max:500'],
                'sort_order' => $order,
                'is_active' => $active + ['help' => 'Imported notices wait here until you publish them, unless the source is set to publish automatically.'],
            ],
        ],

        'feed-sources' => [
            'model' => Models\FeedSource::class, 'perm' => 'notices',
            'title' => 'Notice import sources', 'singular' => 'Source', 'icon' => 'refresh',
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'name' => ['label' => 'Source'],
                'type' => ['label' => 'Type', 'type' => 'badge', 'options' => Models\FeedSource::TYPES],
                'last_fetched_at' => ['label' => 'Last checked', 'type' => 'date'],
                'last_error' => ['label' => 'Last error'],
                'auto_publish' => ['label' => 'Auto publish', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|max:120', 'col' => 6],
                'source' => ['type' => 'select', 'label' => 'Notices belong to', 'options' => Models\GovNotice::SOURCES, 'default' => 'bnmc', 'col' => 6],
                'type' => ['type' => 'select', 'label' => 'Type', 'options' => Models\FeedSource::TYPES, 'default' => 'rss', 'col' => 6],
                'url' => ['type' => 'url', 'label' => 'Feed or page address', 'rules' => 'required|max:500', 'col' => 6],
                'link_pattern' => ['type' => 'text', 'label' => 'Link must contain', 'help' => 'HTML pages only. Text every notice link contains, for example /notices/ or .pdf. Use * as a wildcard: */notice/*.pdf'],
                'auto_publish' => ['type' => 'toggle', 'label' => 'Publish new notices without review', 'default' => false, 'group' => 'Publishing'],
                'last_fetched_at' => ['type' => 'info', 'label' => 'Last checked'],
                'last_error' => ['type' => 'info', 'label' => 'Last error'],
                'sort_order' => $order,
                'is_active' => $active + ['help' => 'Checked every 6 hours.'],
            ],
        ],

        'salary-scales' => [
            'model' => Models\SalaryScale::class, 'perm' => 'pages',
            'title' => 'Nurse salary scale', 'singular' => 'Post', 'icon' => 'wallet',
            'filters' => ['sector' => ['label' => 'Sector', 'options' => Models\SalaryScale::SECTORS, 'chips' => true]],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'title' => ['label' => 'Post'],
                'grade' => ['label' => 'Grade'],
                'basic_min' => ['label' => 'Basic from'],
                'basic_max' => ['label' => 'Basic to'],
                'sector' => ['label' => 'Sector', 'type' => 'badge', 'options' => Models\SalaryScale::SECTORS],
                'is_active' => ['label' => 'Shown', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Post (English)', 'rules' => 'required|max:150', 'col' => 6],
                'title_bn' => ['type' => 'text', 'label' => 'Post (Bangla)', 'col' => 6],
                'sector' => ['type' => 'select', 'label' => 'Sector', 'options' => Models\SalaryScale::SECTORS, 'default' => 'govt', 'col' => 6],
                'grade' => ['type' => 'text', 'label' => 'Grade', 'col' => 6, 'help' => 'For example: Grade 10'],
                'basic_min' => ['type' => 'number', 'label' => 'Basic pay from (Tk)', 'col' => 6],
                'basic_max' => ['type' => 'number', 'label' => 'Basic pay to (Tk)', 'col' => 6],
                'pay_text' => ['type' => 'text', 'label' => 'Pay as text', 'help' => 'Used when there is no fixed scale, for example private hospitals.'],
                'scale_reference' => ['type' => 'text', 'label' => 'Pay scale reference', 'default' => 'National Pay Scale 2015'],
                'notes' => ['type' => 'textarea', 'label' => 'Notes', 'rows' => 2],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'abroad-guides' => [
            'model' => Models\AbroadGuide::class, 'perm' => 'pages',
            'title' => 'Abroad guides', 'singular' => 'Country guide', 'icon' => 'plane', 'view_url' => 'abroad.show',
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'flag' => ['type' => 'image'],
                'country' => ['label' => 'Country'],
                'title' => ['label' => 'Title'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'country' => ['type' => 'text', 'label' => 'Country', 'rules' => 'required|max:80', 'col' => 6],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'country'],
                'flag' => ['type' => 'image', 'label' => 'Flag (optional)', 'col' => 6],
                'title' => ['type' => 'text', 'label' => 'Page title', 'rules' => 'required|max:200'],
                'summary' => ['type' => 'textarea', 'label' => 'Summary', 'rows' => 3],
                'body' => ['type' => 'richtext', 'label' => 'Full guide'],
                'requirements' => ['type' => 'list', 'label' => 'Requirements', 'rows' => 5, 'help' => 'One per line.'],
                'exams' => ['type' => 'list', 'label' => 'Exams and tests', 'rows' => 3, 'help' => 'One per line, for example: IELTS Academic 7.0'],
                'steps' => ['type' => 'list', 'label' => 'Process steps in order', 'rows' => 6, 'help' => 'One step per line.'],
                'salary_text' => ['type' => 'text', 'label' => 'Salary guide (text)', 'rules' => 'nullable|max:500'],
                'links' => ['type' => 'keyvalue', 'label' => 'Official links', 'key_label' => 'Name', 'value_label' => 'https:// link'],
                'courses' => ['type' => 'multiselect', 'label' => 'Related courses', 'model' => Models\Course::class, 'display' => 'title', 'order_by' => 'title', 'relation' => 'courses'],
                'sort_order' => $order,
                'is_active' => $active,
            ] + $seo,
        ],
    ],
];
