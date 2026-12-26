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
        'actions' => [
            'new_group' => [
                'label' => 'नया ग्रुप',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'आपकी खोज से मेल खाता कोई उपयोगकर्ता नहीं मिला।',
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
            'empty_search_result' => 'आपकी खोज से मेल खाता कोई उपयोगकर्ता नहीं मिला।',
        ],
    ],
];
