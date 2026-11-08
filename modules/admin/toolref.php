<?php

use App\Models;
use App\Models\ReferenceEntry as R;

/*
| Study tools: reference charts, drugs, OSCE checklists and Bangla patient
| leaflets. Each reference chart is the same reference_entries table filtered
| by "kind", with labels that fit that chart.
*/

$active = ['type' => 'toggle', 'label' => 'Active', 'default' => true, 'group' => 'Publishing'];
$order = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.', 'group' => 'Publishing'];

$chart = function (string $kind, string $singular, string $icon, array $fields, array $columns) use ($active, $order): array {
    return [
        'model' => Models\ReferenceEntry::class, 'perm' => 'pages',
        'title' => R::KINDS[$kind], 'singular' => $singular, 'icon' => $icon, 'label' => 'title',
        'where' => ['kind', $kind],
        'search' => ['title', 'title_bn', 'value', 'group'],
        'order' => ['sort_order', 'asc'],
        'export' => true,
        'columns' => $columns + ['is_active' => ['label' => 'Active', 'type' => 'toggle']],
        'fields' => $fields + [
            'kind' => ['type' => 'select', 'label' => 'Chart', 'options' => [$kind => R::KINDS[$kind]], 'default' => $kind, 'group' => 'Publishing'],
            'sort_order' => $order,
            'is_active' => $active,
        ],
    ];
};

return [
    'menu' => [
        'Study tools' => [
            'study-drugs', 'drug-interactions',
            'ref-lab-values', 'ref-vital-signs', 'ref-ecg', 'ref-abbreviations', 'ref-terms', 'ref-diagnoses',
            'ref-icd10', 'ref-antibiotics', 'ref-iv-compat', 'ref-vaccines',
            'osce-checklists', 'education-leaflets',
        ],
    ],

    'resources' => [
        'study-drugs' => [
            'model' => Models\Drug::class, 'perm' => 'pages',
            'title' => 'Drug reference', 'singular' => 'Drug', 'icon' => 'pill', 'label' => 'generic_name', 'view_url' => 'tools.reference.drug',
            'search' => ['generic_name', 'brand_examples', 'drug_class'],
            'order' => ['generic_name', 'asc'],
            'export' => true,
            'columns' => [
                'generic_name' => ['label' => 'Generic name'],
                'drug_class' => ['label' => 'Class'],
                'brand_examples' => ['label' => 'Brands in Bangladesh'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'generic_name' => ['type' => 'text', 'label' => 'Generic name', 'rules' => 'required|max:150', 'col' => 6],
                'drug_class' => ['type' => 'text', 'label' => 'Drug class', 'rules' => 'nullable|max:150', 'col' => 6],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'generic_name'],
                'brand_examples' => ['type' => 'text', 'label' => 'Brand examples in Bangladesh', 'rules' => 'nullable|max:255', 'help' => 'Comma separated. Examples only, not a recommendation.'],
                'uses' => ['type' => 'textarea', 'label' => 'Uses', 'rows' => 3],
                'adult_dose' => ['type' => 'textarea', 'label' => 'Usual adult dose', 'rows' => 3, 'help' => 'Conservative standard dose ending with "verify with prescriber". Leave empty if unsure.'],
                'side_effects' => ['type' => 'textarea', 'label' => 'Side effects', 'rows' => 3],
                'nursing_considerations' => ['type' => 'textarea', 'label' => 'Nursing considerations', 'rows' => 5, 'help' => 'One point per line.'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'drug-interactions' => [
            'model' => Models\DrugInteraction::class, 'perm' => 'pages',
            'title' => 'Drug interactions', 'singular' => 'Interaction', 'icon' => 'alert', 'label' => 'effect',
            'search' => ['drugA.generic_name', 'drugB.generic_name', 'effect'],
            'filters' => ['severity' => ['label' => 'Severity', 'options' => Models\DrugInteraction::SEVERITIES, 'chips' => true]],
            'columns' => [
                'drug_a' => ['label' => 'Drug A', 'type' => 'relation', 'relation' => 'drugA', 'attribute' => 'generic_name'],
                'drug_b' => ['label' => 'Drug B', 'type' => 'relation', 'relation' => 'drugB', 'attribute' => 'generic_name'],
                'severity' => ['label' => 'Severity', 'type' => 'badge', 'options' => Models\DrugInteraction::SEVERITIES],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'drug_a_id' => ['type' => 'belongs', 'label' => 'Drug A', 'model' => Models\Drug::class, 'display' => 'generic_name', 'order_by' => 'generic_name', 'rules' => 'required|exists:drugs,id', 'col' => 6],
                'drug_b_id' => ['type' => 'belongs', 'label' => 'Drug B', 'model' => Models\Drug::class, 'display' => 'generic_name', 'order_by' => 'generic_name', 'rules' => 'required|different:drug_a_id|exists:drugs,id', 'col' => 6],
                'severity' => ['type' => 'select', 'label' => 'Severity', 'options' => Models\DrugInteraction::SEVERITIES, 'default' => 'moderate'],
                'effect' => ['type' => 'textarea', 'label' => 'What happens', 'rules' => 'required|max:2000', 'rows' => 3],
                'nursing_action' => ['type' => 'textarea', 'label' => 'Nursing action', 'rows' => 3],
                'is_active' => $active,
            ],
        ],

        'ref-lab-values' => $chart('lab_value', 'Lab value', 'microscope', [
            'title' => ['type' => 'text', 'label' => 'Test', 'rules' => 'required|max:200', 'col' => 6],
            'title_bn' => ['type' => 'text', 'label' => 'Name in Bangla', 'col' => 6],
            'group' => ['type' => 'text', 'label' => 'Section', 'help' => 'For example: Blood count, Electrolytes, Kidney function.', 'col' => 6],
            'note' => ['type' => 'text', 'label' => 'Unit', 'col' => 6],
            'value' => ['type' => 'textarea', 'label' => 'Normal range (adult)', 'rules' => 'required', 'rows' => 2],
            'detail' => ['type' => 'textarea', 'label' => 'What a change means', 'rows' => 2],
            'detail_bn' => ['type' => 'textarea', 'label' => 'What a change means (Bangla)', 'rows' => 2],
        ], [
            'title' => ['label' => 'Test'], 'group' => ['label' => 'Section'], 'value' => ['label' => 'Normal range'], 'note' => ['label' => 'Unit'],
        ]),

        'ref-vital-signs' => $chart('vital_sign', 'Age band', 'heart-pulse', [
            'title' => ['type' => 'text', 'label' => 'Age band', 'rules' => 'required|max:200', 'col' => 6],
            'title_bn' => ['type' => 'text', 'label' => 'Age band in Bangla', 'col' => 6],
            'extra' => ['type' => 'keyvalue', 'label' => 'Normal values', 'key_label' => 'Sign', 'value_label' => 'Normal range', 'help' => 'Keep the same signs in the same order for every age band, they become the table columns.'],
            'detail' => ['type' => 'textarea', 'label' => 'Note', 'rows' => 2],
            'detail_bn' => ['type' => 'textarea', 'label' => 'Note (Bangla)', 'rows' => 2],
        ], [
            'title' => ['label' => 'Age band'], 'title_bn' => ['label' => 'Bangla'],
        ]),

        'ref-ecg' => $chart('ecg', 'ECG item', 'pulse', [
            'title' => ['type' => 'text', 'label' => 'Wave or interval', 'rules' => 'required|max:200', 'col' => 6],
            'title_bn' => ['type' => 'text', 'label' => 'Name in Bangla', 'col' => 6],
            'value' => ['type' => 'text', 'label' => 'Normal value', 'rules' => 'required|max:255'],
            'detail' => ['type' => 'textarea', 'label' => 'What it shows', 'rows' => 2],
            'detail_bn' => ['type' => 'textarea', 'label' => 'What it shows (Bangla)', 'rows' => 2],
            'note' => ['type' => 'textarea', 'label' => 'When it is abnormal', 'rows' => 2],
        ], [
            'title' => ['label' => 'Wave or interval'], 'value' => ['label' => 'Normal value'],
        ]),

        'ref-abbreviations' => $chart('abbreviation', 'Abbreviation', 'list', [
            'title' => ['type' => 'text', 'label' => 'Abbreviation', 'rules' => 'required|max:60', 'col' => 6],
            'group' => ['type' => 'text', 'label' => 'Category', 'help' => 'For example: Frequency, Route, Clinical, Units.', 'col' => 6],
            'value' => ['type' => 'text', 'label' => 'Meaning', 'rules' => 'required|max:255'],
            'detail_bn' => ['type' => 'text', 'label' => 'Meaning in Bangla'],
            'note' => ['type' => 'textarea', 'label' => 'Note', 'rows' => 2, 'help' => 'For example a safety warning about an abbreviation that is easily misread.'],
        ], [
            'title' => ['label' => 'Abbreviation'], 'value' => ['label' => 'Meaning'], 'group' => ['label' => 'Category'],
        ]),

        'ref-terms' => $chart('term', 'Term', 'book-open', [
            'title' => ['type' => 'text', 'label' => 'English term', 'rules' => 'required|max:200', 'col' => 6],
            'title_bn' => ['type' => 'text', 'label' => 'Bangla term', 'rules' => 'required|max:200', 'col' => 6],
            'group' => ['type' => 'text', 'label' => 'Body system or topic'],
            'detail' => ['type' => 'textarea', 'label' => 'Meaning (English)', 'rows' => 2],
            'detail_bn' => ['type' => 'textarea', 'label' => 'Meaning (Bangla)', 'rows' => 2],
        ], [
            'title' => ['label' => 'English'], 'title_bn' => ['label' => 'Bangla'], 'group' => ['label' => 'Topic'],
        ]),

        'ref-diagnoses' => $chart('diagnosis', 'Diagnosis', 'clipboard', [
            'title' => ['type' => 'text', 'label' => 'Diagnosis', 'rules' => 'required|max:200', 'col' => 6],
            'title_bn' => ['type' => 'text', 'label' => 'Diagnosis in Bangla', 'col' => 6],
            'group' => ['type' => 'text', 'label' => 'Area', 'help' => 'For example: Breathing, Circulation, Safety.'],
            'value' => ['type' => 'textarea', 'label' => 'Related to (common causes)', 'rows' => 2],
            'detail' => ['type' => 'textarea', 'label' => 'Defining characteristics', 'rows' => 4, 'help' => 'One per line.'],
            'note' => ['type' => 'textarea', 'label' => 'Expected outcome', 'rows' => 2],
            'extra' => ['type' => 'keyvalue', 'label' => 'Sample interventions', 'key_label' => 'Intervention', 'value_label' => 'Rationale'],
            'detail_bn' => ['type' => 'textarea', 'label' => 'Short explanation (Bangla)', 'rows' => 2],
        ], [
            'title' => ['label' => 'Diagnosis'], 'group' => ['label' => 'Area'],
        ]),

        'ref-icd10' => $chart('icd10', 'ICD-10 code', 'tag', [
            'title' => ['type' => 'text', 'label' => 'Code', 'rules' => 'required|max:12', 'col' => 4],
            'group' => ['type' => 'text', 'label' => 'Chapter', 'col' => 8],
            'value' => ['type' => 'text', 'label' => 'Description', 'rules' => 'required|max:255'],
            'detail_bn' => ['type' => 'text', 'label' => 'Description in Bangla'],
        ], [
            'title' => ['label' => 'Code', 'type' => 'code'], 'value' => ['label' => 'Description'], 'group' => ['label' => 'Chapter'],
        ]),

        'ref-antibiotics' => $chart('antibiotic', 'Antibiotic', 'pill', [
            'title' => ['type' => 'text', 'label' => 'Antibiotic', 'rules' => 'required|max:200', 'col' => 6],
            'group' => ['type' => 'text', 'label' => 'Class', 'rules' => 'required|max:120', 'col' => 6],
            'value' => ['type' => 'textarea', 'label' => 'Common uses', 'rows' => 2],
            'detail' => ['type' => 'textarea', 'label' => 'Main side effects', 'rows' => 2],
            'note' => ['type' => 'textarea', 'label' => 'Nursing points', 'rows' => 3],
            'detail_bn' => ['type' => 'textarea', 'label' => 'Nursing points (Bangla)', 'rows' => 2],
        ], [
            'title' => ['label' => 'Antibiotic'], 'group' => ['label' => 'Class'],
        ]),

        'ref-iv-compat' => $chart('iv_compat', 'IV compatibility row', 'droplet', [
            'title' => ['type' => 'text', 'label' => 'Drug', 'rules' => 'required|max:200', 'col' => 6],
            'value' => ['type' => 'text', 'label' => 'With (fluid or drug)', 'rules' => 'required|max:255', 'col' => 6],
            'group' => ['type' => 'select', 'label' => 'Compatibility', 'options' => R::IV_STATUSES, 'default' => 'compatible'],
            'detail' => ['type' => 'textarea', 'label' => 'Note', 'rows' => 2],
            'detail_bn' => ['type' => 'textarea', 'label' => 'Note (Bangla)', 'rows' => 2],
        ], [
            'title' => ['label' => 'Drug'], 'value' => ['label' => 'With'], 'group' => ['label' => 'Compatibility', 'type' => 'badge', 'options' => R::IV_STATUSES],
        ]),

        'ref-vaccines' => $chart('vaccine', 'Vaccine dose', 'shield-check', [
            'group' => ['type' => 'text', 'label' => 'Age', 'rules' => 'required|max:120', 'col' => 6, 'help' => 'Rows with the same age are shown together. Use sort order to keep ages in sequence.'],
            'title' => ['type' => 'text', 'label' => 'Vaccine and dose', 'rules' => 'required|max:200', 'col' => 6],
            'title_bn' => ['type' => 'text', 'label' => 'Vaccine in Bangla'],
            'value' => ['type' => 'text', 'label' => 'Dose, route and site'],
            'detail' => ['type' => 'text', 'label' => 'Protects against'],
            'detail_bn' => ['type' => 'text', 'label' => 'Protects against (Bangla)'],
        ], [
            'group' => ['label' => 'Age'], 'title' => ['label' => 'Vaccine'], 'value' => ['label' => 'Dose and route'],
        ]),

        'osce-checklists' => [
            'model' => Models\OsceChecklist::class, 'perm' => 'pages',
            'title' => 'OSCE checklists', 'singular' => 'Checklist', 'icon' => 'clipboard-check', 'view_url' => 'tools.clinical.osce',
            'search' => ['title', 'category'],
            'order' => ['sort_order', 'asc'],
            'filters' => ['station_type' => ['label' => 'Station type', 'options' => Models\OsceChecklist::TYPES, 'chips' => true]],
            'columns' => [
                'title' => ['label' => 'Skill'],
                'station_type' => ['label' => 'Station type', 'type' => 'badge', 'options' => Models\OsceChecklist::TYPES],
                'duration_minutes' => ['label' => 'Minutes'],
                'category' => ['label' => 'Category'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Skill', 'rules' => 'required|max:200', 'col' => 6],
                'category' => ['type' => 'text', 'label' => 'Category', 'col' => 6, 'help' => 'For example: Basic care, Medication, Maternal care.'],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'title'],
                'description' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 2, 'rules' => 'nullable|max:1000'],
                'candidate_instructions' => ['type' => 'textarea', 'label' => 'Task card for the candidate', 'rows' => 4, 'rules' => 'nullable|max:3000', 'help' => 'Shown during reading time and the station. Say who the patient is and what the candidate must do.'],
                'examiner_scenario' => ['type' => 'textarea', 'label' => 'Scenario for the examiner and patient', 'rows' => 4, 'rules' => 'nullable|max:3000', 'help' => 'Equipment, what the standardised patient says when asked, findings to give. Never shown to the candidate before the station ends.'],
                'items' => ['type' => 'keyvalue', 'label' => 'Checklist items with marks', 'key_label' => 'What the examiner checks', 'value_label' => 'Marks', 'help' => 'One item per row, in the order the examiner checks them. Done earns full marks, partly done half. When this is empty the steps below count one mark each.'],
                'steps' => ['type' => 'list', 'label' => 'Steps', 'help' => 'One step per line. Filled automatically from the checklist items above once they are set.'],
                'station_type' => ['type' => 'select', 'label' => 'Station type', 'options' => Models\OsceChecklist::TYPES, 'default' => 'procedure', 'group' => 'OSCE station'],
                'duration_minutes' => ['type' => 'number', 'label' => 'Station time (minutes)', 'default' => 10, 'rules' => 'required|min:1|max:60', 'group' => 'OSCE station'],
                'rating_max' => ['type' => 'number', 'label' => 'Global rating scale (1 to N)', 'default' => 5, 'rules' => 'required|min:0|max:10', 'help' => '0 turns the global rating off.', 'group' => 'OSCE station'],
                'pass_percent' => ['type' => 'number', 'label' => 'Pass mark (%)', 'default' => 60, 'rules' => 'required|min:0|max:100', 'group' => 'OSCE station'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'education-leaflets' => [
            'model' => Models\EducationLeaflet::class, 'perm' => 'pages',
            'title' => 'Patient leaflets', 'singular' => 'Leaflet', 'icon' => 'file-text', 'view_url' => 'tools.clinical.leaflet',
            'search' => ['title', 'title_en'],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'title' => ['label' => 'Title'],
                'title_en' => ['label' => 'English title'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title (Bangla)', 'rules' => 'required|max:200', 'col' => 6],
                'title_en' => ['type' => 'text', 'label' => 'English title', 'col' => 6, 'help' => 'Used for the web address and English listing.'],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'title_en'],
                'summary' => ['type' => 'textarea', 'label' => 'Summary', 'rows' => 2],
                'body' => ['type' => 'richtext', 'label' => 'Leaflet text (Bangla)'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],
    ],
];
