<?php

/*
| Site settings, grouped into admin tabs. Field types match config/admin.php.
| Every public heading and text block is editable here, no code needed.
*/

$show = ['type' => 'toggle', 'label' => 'Show this section', 'default' => true];

$groups = [

    'general' => [
        'title' => 'General', 'icon' => 'settings',
        'fields' => [
            'site_name' => ['type' => 'text', 'label' => 'Academy name', 'default' => 'Smart Vision Academy'],
            'site_short_name' => ['type' => 'text', 'label' => 'Short name', 'default' => 'Smart Vision'],
            'site_tagline' => ['type' => 'text', 'label' => 'Tagline'],
            'site_name_bn' => ['type' => 'text', 'label' => 'Name in Bangla'],
            'logo' => ['type' => 'image', 'label' => 'Logo', 'help' => 'Full logo with the name, on a transparent background (PNG, about 900 x 260 px). Shown in the header, footer and panels.'],
            'logo_icon' => ['type' => 'image', 'label' => 'Logo icon (square)', 'help' => 'Square version of the logo, at least 512 x 512 px. Used as the browser favicon, phone home-screen icon and in small spaces.'],
            'logo_light' => ['type' => 'image', 'label' => 'Logo for dark backgrounds', 'help' => 'Used in the footer.'],
            'phone' => ['type' => 'text', 'label' => 'Main phone', 'help' => 'Coaching admission.'],
            'phone_2' => ['type' => 'text', 'label' => 'Second phone', 'help' => 'Book orders (Smart Vision Prokashoni).'],
            'whatsapp' => ['type' => 'text', 'label' => 'WhatsApp number', 'help' => 'International format without plus, for example 8801XXXXXXXXX'],
            'email' => ['type' => 'email', 'label' => 'Public email', 'default' => 'info@smartvisionacademy.com'],
            'address' => ['type' => 'textarea', 'label' => 'Office address', 'rows' => 2],
            'office_hours' => ['type' => 'text', 'label' => 'Office hours'],
            'map_embed' => ['type' => 'url', 'label' => 'Google Maps embed link', 'help' => 'In Google Maps: Share, Embed a map, copy only the src link.'],
            'facebook' => ['type' => 'url', 'label' => 'Facebook page'],
            'youtube' => ['type' => 'url', 'label' => 'YouTube channel'],
            'facebook_group' => ['type' => 'url', 'label' => 'Facebook group'],
            'facebook_coaching' => ['type' => 'url', 'label' => 'Facebook page: coaching'],
            'facebook_publications' => ['type' => 'url', 'label' => 'Facebook page: publications'],
            'whatsapp_coaching_link' => ['type' => 'url', 'label' => 'WhatsApp link: coaching', 'help' => 'The wa.me link from the WhatsApp Business QR code.'],
            'whatsapp_publications_link' => ['type' => 'url', 'label' => 'WhatsApp link: publications'],
            'whatsapp_admin_link' => ['type' => 'url', 'label' => 'WhatsApp link: admin'],
            'publications_logo' => ['type' => 'image', 'label' => 'Publications logo', 'help' => 'Smart Vision Publication mark, shown on the shop page.'],
            'linkedin' => ['type' => 'url', 'label' => 'LinkedIn'],
            'footer_text' => ['type' => 'textarea', 'label' => 'Footer about text', 'rows' => 3],
            'footer_pay_banner' => ['type' => 'image', 'label' => 'Footer payment banner', 'help' => 'Optional wide image of payment logos (for example the official banner from your payment gateway). Leave empty to show the logos of the active payment methods.'],
            'currency_symbol' => ['type' => 'text', 'label' => 'Currency symbol', 'default' => 'Tk'],
        ],
    ],

    'home' => [
        'title' => 'Home page', 'icon' => 'home',
        'sections' => [
            'hero' => ['label' => 'Hero', 'fields' => [
                'hero_kicker' => ['type' => 'text', 'label' => 'Small line above the title'],
                'hero_title' => ['type' => 'textarea', 'label' => 'Title', 'rows' => 2, 'help' => 'Wrap words in *stars* to colour them.'],
                'hero_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 3],
                'hero_primary_text' => ['type' => 'text', 'label' => 'Main button text'],
                'hero_primary_url' => ['type' => 'text', 'label' => 'Main button link'],
                'hero_secondary_text' => ['type' => 'text', 'label' => 'Second button text'],
                'hero_secondary_url' => ['type' => 'text', 'label' => 'Second button link'],
                'hero_image' => ['type' => 'image', 'label' => 'Hero photo', 'help' => 'Portrait photo of students on a light background, about 1000 x 1300 px.'],
                'hero_image_2' => ['type' => 'image', 'label' => 'Hero small photo', 'help' => 'Landscape class photo shown in the corner of the hero, about 600 x 400 px.'],
                'hero_photo_caption_2' => ['type' => 'text', 'label' => 'Small photo caption', 'default' => 'Practical class'],
                'hero_chip_title' => ['type' => 'text', 'label' => 'Floating card title', 'help' => 'For example: 1,250+ licensing pass'],
                'hero_chip_text' => ['type' => 'text', 'label' => 'Floating card text'],
                'hero_search_show' => ['type' => 'toggle', 'label' => 'Show course search box', 'default' => true],
            ]],
            'categories' => ['label' => 'Coaching categories', 'fields' => [
                'home_categories_show' => $show,
                'home_categories_kicker' => ['type' => 'text', 'label' => 'Small heading'],
                'home_categories_title' => ['type' => 'text', 'label' => 'Heading'],
            ]],
            'courses' => ['label' => 'Featured courses', 'fields' => [
                'home_courses_show' => $show,
                'home_courses_kicker' => ['type' => 'text', 'label' => 'Small heading'],
                'home_courses_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_courses_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'tests' => ['label' => 'Free model tests band', 'fields' => [
                'home_tests_show' => $show,
                'home_tests_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_tests_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'books' => ['label' => 'Publications', 'fields' => [
                'home_books_show' => $show,
                'home_books_kicker' => ['type' => 'text', 'label' => 'Small heading'],
                'home_books_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_books_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'qr' => ['label' => 'QR resources explainer', 'fields' => [
                'home_qr_show' => $show,
                'home_qr_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_qr_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'why' => ['label' => 'Why choose us', 'fields' => [
                'home_why_show' => $show,
                'home_why_kicker' => ['type' => 'text', 'label' => 'Small heading'],
                'home_why_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_why_points' => ['type' => 'textarea', 'label' => 'Points', 'rows' => 6, 'help' => 'One per line: Title | short text'],
            ]],
            'faculty' => ['label' => 'Faculty', 'fields' => [
                'home_faculty_show' => $show,
                'home_faculty_title' => ['type' => 'text', 'label' => 'Heading'],
            ]],
            'stories' => ['label' => 'Success stories', 'fields' => [
                'home_stories_show' => $show,
                'home_stories_title' => ['type' => 'text', 'label' => 'Heading'],
            ]],
            'notices' => ['label' => 'Notice board', 'fields' => [
                'home_notices_show' => $show,
                'home_notices_title' => ['type' => 'text', 'label' => 'Heading'],
            ]],
            'app' => ['label' => 'Mobile app band', 'fields' => [
                'home_app_show' => ['type' => 'toggle', 'label' => 'Show this section', 'default' => true],
                'home_app_title' => ['type' => 'text', 'label' => 'Heading'],
                'home_app_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
                'app_android_url' => ['type' => 'url', 'label' => 'Google Play link', 'help' => 'Leave empty until the Android app is live. The band then shows "coming soon".'],
                'app_ios_url' => ['type' => 'url', 'label' => 'App Store link'],
            ]],
            'cta' => ['label' => 'Bottom call to action', 'fields' => [
                'cta_title' => ['type' => 'text', 'label' => 'Heading'],
                'cta_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
        ],
    ],

    'pages' => [
        'title' => 'Page headers', 'icon' => 'file-text',
        'sections' => [
            'about' => ['label' => 'About', 'fields' => [
                'about_title' => ['type' => 'text', 'label' => 'Heading'],
                'about_intro' => ['type' => 'textarea', 'label' => 'Intro', 'rows' => 3],
                'about_body' => ['type' => 'richtext', 'label' => 'Main text'],
                'about_image' => ['type' => 'image', 'label' => 'Image'],
                'about_banner' => ['type' => 'image', 'label' => 'Wide banner', 'help' => 'Shown across the page under the heading. About 1600 x 900 px.'],
                'about_mission' => ['type' => 'textarea', 'label' => 'Mission', 'rows' => 3],
                'about_vision' => ['type' => 'textarea', 'label' => 'Vision', 'rows' => 3],
                'chairman_name' => ['type' => 'text', 'label' => 'Chairman name'],
                'chairman_message' => ['type' => 'textarea', 'label' => 'Chairman message', 'rows' => 5],
                'chairman_photo' => ['type' => 'image', 'label' => 'Chairman photo'],
            ]],
            'coaching' => ['label' => 'Coaching', 'fields' => [
                'coaching_title' => ['type' => 'text', 'label' => 'Heading'],
                'coaching_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
                'coaching_banner' => ['type' => 'image', 'label' => 'Wide banner', 'help' => 'Shown at the top of All courses. About 1600 x 900 px.'],
            ]],
            'publications' => ['label' => 'Publications', 'fields' => [
                'publications_title' => ['type' => 'text', 'label' => 'Heading'],
                'publications_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
                'publications_banner' => ['type' => 'image', 'label' => 'Wide banner', 'help' => 'Shown at the top of the shop. About 1600 x 600 px.'],
            ]],
            'tests' => ['label' => 'Tests', 'fields' => [
                'tests_title' => ['type' => 'text', 'label' => 'Heading'],
                'tests_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'resources' => ['label' => 'Free resources', 'fields' => [
                'resources_title' => ['type' => 'text', 'label' => 'Heading'],
                'resources_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'career' => ['label' => 'Career and higher education', 'fields' => [
                'career_title' => ['type' => 'text', 'label' => 'Heading'],
                'career_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'training' => ['label' => 'Training', 'fields' => [
                'training_title' => ['type' => 'text', 'label' => 'Heading'],
                'training_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'research' => ['label' => 'Research and consultancy', 'fields' => [
                'research_title' => ['type' => 'text', 'label' => 'Heading'],
                'research_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 3],
            ]],
            'notices' => ['label' => 'Notices', 'fields' => [
                'notices_title' => ['type' => 'text', 'label' => 'Heading'],
                'notices_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
            'contact' => ['label' => 'Contact', 'fields' => [
                'contact_title' => ['type' => 'text', 'label' => 'Heading'],
                'contact_text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 2],
            ]],
        ],
    ],

    'email' => [
        'title' => 'Email routing', 'icon' => 'mail',
        'fields' => [
            'email_chairman' => ['type' => 'email', 'label' => 'Chairman (ownership and recovery)', 'default' => 'smartvisionacademy2020@gmail.com'],
            'email_info' => ['type' => 'email', 'label' => 'General inquiries', 'default' => 'info@smartvisionacademy.com', 'help' => 'Contact form and research inquiries.'],
            'email_coaching' => ['type' => 'email', 'label' => 'Admission, courses and students', 'default' => 'coaching@smartvisionacademy.com', 'help' => 'New enrollments, career counselling and training registrations.'],
            'email_publications' => ['type' => 'email', 'label' => 'Books, orders and publications', 'default' => 'publications@smartvisionacademy.com', 'help' => 'New book orders.'],
            'email_support' => ['type' => 'email', 'label' => 'Customer and student support', 'default' => 'support@smartvisionacademy.com'],
            'email_training' => ['type' => 'email', 'label' => 'Professional training', 'default' => 'training@smartvisionacademy.com', 'help' => 'Training registrations and institutional training requests.'],
            'email_career' => ['type' => 'email', 'label' => 'Career and higher education', 'default' => 'career@smartvisionacademy.com'],
            'email_research' => ['type' => 'email', 'label' => 'Research and consultancy', 'default' => 'research@smartvisionacademy.com'],
            'email_accounts' => ['type' => 'email', 'label' => 'Accounts (payment verification, invoices)', 'default' => 'accounts@smartvisionacademy.com', 'help' => 'Private finance mailbox.'],
            'email_admin' => ['type' => 'email', 'label' => 'Technical administration (not public)', 'default' => 'admin@smartvisionacademy.com', 'help' => 'Backup and security alerts.'],
            'mail_student_updates' => ['type' => 'toggle', 'label' => 'Email students about enrollment, result and order updates', 'default' => true],
        ],
    ],

    'commerce' => [
        'title' => 'Books and delivery', 'icon' => 'truck',
        'fields' => [
            'delivery_inside' => ['type' => 'number', 'label' => 'Delivery charge inside Dhaka (Tk)', 'default' => 70],
            'delivery_outside' => ['type' => 'number', 'label' => 'Delivery charge outside Dhaka (Tk)', 'default' => 130],
            'inside_dhaka_districts' => ['type' => 'text', 'label' => 'Inside-Dhaka districts', 'default' => 'Dhaka', 'help' => 'Comma-separated. These districts are charged the inside-Dhaka rate; all others are outside.'],
            'free_delivery_over' => ['type' => 'number', 'label' => 'Free delivery for orders over (Tk)', 'help' => 'Leave empty for no free delivery.'],
            'cod_enabled' => ['type' => 'toggle', 'label' => 'Allow cash on delivery', 'default' => true],
            'cod_outside_dhaka' => ['type' => 'toggle', 'label' => 'Allow cash on delivery outside Dhaka', 'default' => true],
            'low_stock_threshold' => ['type' => 'number', 'label' => 'Default low stock warning', 'default' => 10],
            'checkout_note' => ['type' => 'textarea', 'label' => 'Note shown at checkout', 'rows' => 2],
            'delivery_time_text' => ['type' => 'text', 'label' => 'Delivery time text', 'default' => 'Inside Dhaka 1 to 2 days, outside Dhaka 2 to 4 days'],
        ],
    ],

    'lms' => [
        'title' => 'LMS and exams', 'icon' => 'graduation',
        'fields' => [
            'enrollment_note' => ['type' => 'textarea', 'label' => 'Note on the admission form', 'rows' => 3],
            'discussion_enabled' => ['type' => 'toggle', 'label' => 'Course discussion board', 'default' => true],
            'discussion_requires_approval' => ['type' => 'toggle', 'label' => 'New posts wait for approval', 'default' => false],
            'max_devices' => ['type' => 'number', 'label' => 'Devices one student can stay logged in on', 'default' => 2, 'help' => 'Stops one paid account being shared. Logging in on a new device signs out the oldest. 0 = no limit.'],
            'lms_watermark' => ['type' => 'toggle', 'label' => 'Show student name and mobile as a watermark on videos and PDFs', 'default' => true],
            'lms_block_copy' => ['type' => 'toggle', 'label' => 'Block right-click and text copy inside lessons', 'default' => true],
            'exam_guest_phone_required' => ['type' => 'toggle', 'label' => 'Guests must give a mobile number for free tests', 'default' => true],
        ],
    ],

    'payments' => [
        'title' => 'Online payment (SSLCommerz)', 'icon' => 'wallet',
        'fields' => [
            'sslcommerz_enabled' => ['type' => 'toggle', 'label' => 'Accept online payment through SSLCommerz', 'default' => false, 'help' => 'bKash, Nagad, Rocket, Upay, cards and net banking on one secure page.'],
            'sslcommerz_sandbox' => ['type' => 'toggle', 'label' => 'Sandbox (test) mode', 'default' => true, 'help' => 'Turn off only after SSLCommerz gives you the live store ID.'],
            'sslcommerz_store_id' => ['type' => 'text', 'label' => 'Store ID'],
            'sslcommerz_store_password' => ['type' => 'text', 'label' => 'Store password'],
            'sslcommerz_auto_approve' => ['type' => 'toggle', 'label' => 'Open classes automatically after a successful online payment', 'default' => true],
        ],
    ],

    'sms' => [
        'title' => 'SMS and login codes', 'icon' => 'message',
        'fields' => [
            'sms_driver' => ['type' => 'select', 'label' => 'SMS gateway', 'options' => ['' => 'Off (password login only)', 'bulksmsbd' => 'BulkSMSBD', 'http' => 'Other gateway (URL template)'], 'default' => ''],
            'sms_api_key' => ['type' => 'text', 'label' => 'API key', 'help' => 'From the SMS gateway dashboard.'],
            'sms_sender_id' => ['type' => 'text', 'label' => 'Sender ID'],
            'sms_url_template' => ['type' => 'text', 'label' => 'URL template (other gateway)', 'help' => 'Use {to} and {message}. For example https://api.example.com/send?to={to}&msg={message}&key=YOURKEY'],
            'sms_enrollment' => ['type' => 'toggle', 'label' => 'SMS students when an enrollment is approved', 'default' => true],
            'sms_order' => ['type' => 'toggle', 'label' => 'SMS customers when an order ships', 'default' => true],
        ],
    ],

    'seo' => [
        'title' => 'SEO and analytics', 'icon' => 'search',
        'fields' => [
            'seo_title' => ['type' => 'text', 'label' => 'Home page SEO title'],
            'seo_description' => ['type' => 'textarea', 'label' => 'Default meta description', 'rows' => 3],
            'seo_keywords' => ['type' => 'text', 'label' => 'Keywords'],
            'og_image' => ['type' => 'image', 'label' => 'Default share image', 'help' => '1200 x 630 px. Shown when links are shared on Facebook or WhatsApp.'],
            'ga_id' => ['type' => 'text', 'label' => 'Google Analytics ID', 'help' => 'For example G-XXXXXXX'],
            'gsc_verification' => ['type' => 'text', 'label' => 'Google Search Console verification code', 'help' => 'Only the content value of the meta tag.'],
            'fb_pixel_id' => ['type' => 'text', 'label' => 'Facebook Pixel ID'],
            'robots_extra' => ['type' => 'textarea', 'label' => 'Extra robots.txt rules', 'rows' => 3],
        ],
    ],

    'backups' => [
        'title' => 'Backups', 'icon' => 'database',
        'fields' => [
            'backup_keep_daily' => ['type' => 'number', 'label' => 'Automatic backups to keep', 'default' => 7],
            'backup_weekly_full' => ['type' => 'toggle', 'label' => 'Weekly full backup with uploaded files', 'default' => true],
        ],
    ],
];

// Feature modules add their own tabs or fields from modules/settings/*.php.
foreach (glob(dirname(__DIR__).'/modules/settings/*.php') ?: [] as $moduleFile) {
    foreach (require $moduleFile as $key => $group) {
        if (! isset($groups[$key])) {
            $groups[$key] = $group;
        } elseif (isset($groups[$key]['sections'])) {
            $groups[$key]['sections'] += $group['sections'] ?? [];
        } else {
            $groups[$key]['fields'] = ($groups[$key]['fields'] ?? []) + ($group['fields'] ?? []);
        }
    }
}

return $groups;
