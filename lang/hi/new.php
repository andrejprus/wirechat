<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'नई चैट',
            'you' => 'आप',
        ],
        'inputs' => [
            'search' => [
                'label' => 'चैट खोजें',
                'placeholder' => 'खोजें',
            ],
        ],
        'tabs' => [
            'label' => 'खोज परिणाम',
            'groups' => 'समूह',
        ],

        'groups' => [
            'hint' => 'समूह खोजने के लिए कोई नाम लिखें।',
            'none_found' => 'कोई समूह नहीं मिला',
            'public' => 'सार्वजनिक',
            'full' => 'यह समूह भर चुका है।',
            'unavailable' => 'यह समूह अब उपलब्ध नहीं है।',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'नया ग्रुप',
            ],
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'नई चैट',
            'add_members' => 'सदस्य जोड़ें',
        ],
        'inputs' => [
            'name' => [
                'label' => 'ग्रुप का नाम',
                'placeholder' => 'नाम दर्ज करें',
            ],
            'description' => [
                'label' => 'विवरण',
                'placeholder' => 'वैकल्पिक',
            ],
            'search' => [
                'label' => 'खोजें',
                'placeholder' => 'खोजें',
            ],
            'photo' => [
                'label' => 'फ़ोटो',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'रद्द करें',
            ],
            'next' => [
                'label' => 'आगे',
            ],
            'create' => [
                'label' => 'बनाएँ',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'ग्रुप में ज़्यादा से ज़्यादा :count सदस्य हो सकते हैं।',
        ],
    ],
];
