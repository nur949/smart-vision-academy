<?php

return [
    'growth' => [
        'title' => 'Growth and offers', 'icon' => 'gift',
        'fields' => [
            'grow_referral_enabled' => ['type' => 'toggle', 'label' => 'Accept referral codes at admission', 'default' => true],
            'grow_referral_discount_type' => ['type' => 'select', 'label' => 'Referral discount type', 'options' => ['fixed' => 'Fixed amount (Tk)', 'percent' => 'Percent of the fee'], 'default' => 'fixed'],
            'grow_referral_discount' => ['type' => 'number', 'label' => 'Referral discount for the new student', 'default' => 500],
            'grow_referral_reward' => ['type' => 'number', 'label' => 'Referrer reward credit (Tk)', 'default' => 500, 'help' => 'Added to the referrer\'s account credit when the new student\'s enrollment is approved.'],
            'grow_group_enabled' => ['type' => 'toggle', 'label' => 'Group discount', 'default' => true],
            'grow_group_min' => ['type' => 'number', 'label' => 'Students needed for a group', 'default' => 3],
            'grow_group_percent' => ['type' => 'number', 'label' => 'Group discount (%)', 'default' => 20, 'help' => 'Members who joined before the group was full get the same discount as account credit.'],
            'grow_credits_enabled' => ['type' => 'toggle', 'label' => 'Let students use account credit on course fees', 'default' => true],
            'grow_credit_cap_percent' => ['type' => 'number', 'label' => 'Credit can pay at most (% of a fee)', 'default' => 50],
            'grow_max_discount_percent' => ['type' => 'number', 'label' => 'All discounts together at most (% of a fee)', 'default' => 50],
            'grow_installment_gap_days' => ['type' => 'number', 'label' => 'Days between installments', 'default' => 30],
            'grow_installment_grace_days' => ['type' => 'number', 'label' => 'Pause class access when an installment is this many days overdue', 'default' => 7],
            'grow_proof_enabled' => ['type' => 'toggle', 'label' => 'Show recent enrollment counts', 'default' => true],
            'grow_proof_threshold' => ['type' => 'number', 'label' => 'Hide the count below', 'default' => 3, 'help' => 'Real numbers only. Below this the line is not shown at all.'],
            'grow_scholarship_enabled' => ['type' => 'toggle', 'label' => 'Show the scholarship test promo', 'default' => true],
            'grow_scholarship_heading' => ['type' => 'text', 'label' => 'Scholarship promo heading', 'default' => 'Sit the free scholarship test'],
            'grow_scholarship_text' => ['type' => 'text', 'label' => 'Scholarship promo text', 'default' => 'Score well and get a fee waiver on your next coaching course.'],
            'grow_wa_enabled' => ['type' => 'toggle', 'label' => 'WhatsApp admission prompt', 'default' => true],
            'grow_wa_heading' => ['type' => 'text', 'label' => 'Prompt heading', 'default' => 'Confused about admission?'],
            'grow_wa_text' => ['type' => 'text', 'label' => 'Prompt text', 'default' => 'Ask us on WhatsApp. We usually reply within an hour, 9 AM to 9 PM.'],
            'grow_wa_message' => ['type' => 'textarea', 'label' => 'Prefilled WhatsApp message', 'rows' => 2, 'default' => 'Hello, I have a question about admission. Course/page: :course (:page)', 'help' => ':course becomes the course or page title, :page the link.'],
            'grow_wa_delay' => ['type' => 'number', 'label' => 'Show the prompt after (seconds)', 'default' => 12],
            'grow_cart_reminder_hours' => ['type' => 'number', 'label' => 'Book cart reminder after (hours)', 'default' => 2],
            'grow_unpaid_reminder_hours' => ['type' => 'number', 'label' => 'Unpaid online admission reminder after (hours)', 'default' => 24],
        ],
    ],
];
