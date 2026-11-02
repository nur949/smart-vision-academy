<?php

use App\Models;

// Study tools (/tools/study). Helper variables ($active, $order, $subject) come from config/admin.php.
return [
    'menu' => [
        'Study tools' => ['flashcard-decks', 'flashcard-cards', 'mnemonics', 'study-notes', 'anatomy-models'],
    ],

    'resources' => [
        'flashcard-decks' => [
            'model' => Models\FlashcardDeck::class, 'perm' => 'pages',
            'title' => 'Flashcard decks', 'singular' => 'Deck', 'icon' => 'layers', 'view_url' => 'tools.study.deck',
            'search' => ['title', 'title_bn', 'description'],
            'order' => ['sort_order', 'asc'],
            'row_links' => [['Cards', 'admin.resource.index', 'list', ['flashcard-cards'], 'f_deck_id']],
            'columns' => [
                'title' => ['label' => 'Deck'],
                'subject' => ['label' => 'Subject', 'type' => 'relation', 'relation' => 'subject', 'attribute' => 'name'],
                'cards' => ['label' => 'Cards', 'type' => 'count', 'relation' => 'cards'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Deck title (English)', 'rules' => 'required|max:200', 'col' => 6],
                'title_bn' => ['type' => 'text', 'label' => 'Deck title (Bangla)', 'rules' => 'nullable|max:200', 'col' => 6],
                'slug' => ['type' => 'slug', 'label' => 'URL', 'source' => 'title'],
                'subject_id' => $subject + ['col' => 6],
                'description' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 2, 'rules' => 'nullable|max:500'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'flashcard-cards' => [
            'model' => Models\FlashcardCard::class, 'perm' => 'pages',
            'title' => 'Flashcards', 'singular' => 'Card', 'icon' => 'file-text', 'label' => 'front',
            'search' => ['front', 'back', 'front_bn', 'back_bn'],
            'filters' => ['deck_id' => ['label' => 'Deck', 'model' => Models\FlashcardDeck::class, 'display' => 'title', 'order_by' => 'sort_order']],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'front' => ['label' => 'Front'],
                'back' => ['label' => 'Back'],
                'deck' => ['label' => 'Deck', 'type' => 'relation', 'relation' => 'deck', 'attribute' => 'title'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'deck_id' => ['type' => 'belongs', 'label' => 'Deck', 'model' => Models\FlashcardDeck::class, 'display' => 'title', 'order_by' => 'sort_order', 'rules' => 'required|exists:flashcard_decks,id'],
                'front' => ['type' => 'textarea', 'label' => 'Front (question or term)', 'rows' => 2, 'rules' => 'required|max:500', 'col' => 6],
                'back' => ['type' => 'textarea', 'label' => 'Back (answer)', 'rows' => 2, 'rules' => 'required|max:1000', 'col' => 6],
                'front_bn' => ['type' => 'textarea', 'label' => 'Front in Bangla (optional)', 'rows' => 2, 'rules' => 'nullable|max:500', 'col' => 6],
                'back_bn' => ['type' => 'textarea', 'label' => 'Back in Bangla (optional)', 'rows' => 2, 'rules' => 'nullable|max:1000', 'col' => 6],
                'image' => ['type' => 'image', 'label' => 'Image (optional)', 'help' => 'Shown on the back of the card.'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'mnemonics' => [
            'model' => Models\Mnemonic::class, 'perm' => 'pages',
            'title' => 'Mnemonics', 'singular' => 'Mnemonic', 'icon' => 'lightbulb',
            'search' => ['title', 'mnemonic', 'expansion', 'tags'],
            'filters' => ['subject_id' => ['label' => 'Subject', 'model' => Models\Subject::class, 'display' => 'name', 'order_by' => 'name']],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'mnemonic' => ['label' => 'Mnemonic', 'type' => 'code'],
                'title' => ['label' => 'Topic'],
                'subject' => ['label' => 'Subject', 'type' => 'relation', 'relation' => 'subject', 'attribute' => 'name'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Topic', 'rules' => 'required|max:200', 'col' => 8, 'help' => 'For example: Signs of hypoglycaemia'],
                'mnemonic' => ['type' => 'text', 'label' => 'Mnemonic', 'rules' => 'required|max:120', 'col' => 4, 'help' => 'For example: TIRED'],
                'expansion' => ['type' => 'textarea', 'label' => 'What each letter stands for', 'rows' => 7, 'rules' => 'required|max:3000', 'help' => 'One line per letter, for example: T - Tachycardia'],
                'subject_id' => $subject + ['col' => 6],
                'tags' => ['type' => 'text', 'label' => 'Tags', 'rules' => 'nullable|max:200', 'col' => 6, 'help' => 'Comma separated, used by search.'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'study-notes' => [
            'model' => Models\StudyNote::class, 'perm' => 'pages',
            'title' => 'Reference charts', 'singular' => 'Reference note', 'icon' => 'clipboard',
            'search' => ['title', 'title_bn', 'category', 'summary'],
            'filters' => ['kind' => ['label' => 'Chart', 'options' => Models\StudyNote::KINDS, 'chips' => true]],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'title' => ['label' => 'Title'],
                'kind' => ['label' => 'Chart', 'type' => 'badge', 'options' => Models\StudyNote::KINDS],
                'category' => ['label' => 'Group'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'kind' => ['type' => 'select', 'label' => 'Chart', 'options' => Models\StudyNote::KINDS, 'default' => 'pharmacology', 'col' => 6],
                'category' => ['type' => 'text', 'label' => 'Group', 'rules' => 'nullable|max:60', 'col' => 6, 'help' => 'Used as a filter. For example: Cardiovascular, Gram-negative, Obstetric.'],
                'title' => ['type' => 'text', 'label' => 'Title (English)', 'rules' => 'required|max:200', 'col' => 6, 'help' => 'Drug class, organism or condition.'],
                'title_bn' => ['type' => 'text', 'label' => 'Title (Bangla)', 'rules' => 'nullable|max:200', 'col' => 6],
                'summary' => ['type' => 'textarea', 'label' => 'One-line summary', 'rows' => 2, 'rules' => 'nullable|max:500'],
                'body' => ['type' => 'keyvalue', 'label' => 'Details (heading / text)', 'key_label' => 'Heading', 'value_label' => 'Text', 'help' => 'Pharmacology: Mechanism, Examples, Side effects, Nursing points. Microbiology: Gram stain and shape, Diseases, Drug of choice.'],
                'steps' => ['type' => 'list', 'label' => 'Flowchart steps', 'help' => 'Pathophysiology only. One step per line, top to bottom.'],
                'subject_id' => $subject + ['col' => 6],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],

        'anatomy-models' => [
            'model' => Models\AnatomyModel::class, 'perm' => 'pages',
            'title' => '3D anatomy models', 'singular' => '3D model', 'icon' => 'scan',
            'search' => ['title', 'title_bn'],
            'filters' => ['system' => ['label' => 'Body system', 'options' => Models\AnatomyModel::SYSTEMS, 'chips' => true]],
            'order' => ['sort_order', 'asc'],
            'columns' => [
                'thumbnail' => ['type' => 'image'],
                'title' => ['label' => 'Model'],
                'system' => ['label' => 'System', 'type' => 'badge', 'options' => Models\AnatomyModel::SYSTEMS],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title (English)', 'rules' => 'required|max:200', 'col' => 6],
                'title_bn' => ['type' => 'text', 'label' => 'Title (Bangla)', 'rules' => 'nullable|max:200', 'col' => 6],
                'embed_url' => ['type' => 'url', 'label' => 'Sketchfab embed link', 'rules' => 'required|max:300|regex:'.Models\AnatomyModel::EMBED_PATTERN, 'help' => 'On Sketchfab open the model, choose Embed and copy the link from src, for example https://sketchfab.com/models/<id>/embed'],
                'system' => ['type' => 'select', 'label' => 'Body system', 'options' => Models\AnatomyModel::SYSTEMS, 'default' => 'skeletal', 'col' => 6],
                'thumbnail' => ['type' => 'image', 'label' => 'Preview image', 'help' => 'Optional. 800 x 500 px works best.'],
                'sort_order' => $order,
                'is_active' => $active,
            ],
        ],
    ],
];
