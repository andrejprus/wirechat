<?php

return [
    'labels' => [
        'draft' => 'ड्राफ़्ट',
        'heading' => 'चैट',
        'no_conversations_yet' => 'अभी कोई चैट नहीं है। जब चाहें, नई चैट शुरू करें।',
        'no_conversations_found' => 'कोई चैट नहीं मिली।',
        'you' => 'आप',
        'attachment' => 'अटैचमेंट',
        'now' => 'अभी',
        'load_more' => 'और दिखाएँ',
    ],

    'inputs' => [
        'search' => [
            'label' => 'चैट खोजें',
            'placeholder' => 'खोजें',
        ],
    ],

    'requests' => [
        'heading' => 'संदेश के अनुरोध',
        'actions' => [
            'open' => [
                'label' => 'अनुरोध',
            ],
            'close' => [
                'label' => 'अनुरोध बंद करें',
            ],
        ],
        'labels' => [
            'description' => 'मिले हुए अनुरोध देखें और भेजे गए अनुरोधों की स्थिति पर नज़र रखें।',
            'incoming' => 'प्राप्त',
            'outgoing' => 'भेजे गए',
            'pending' => 'लंबित',
            'no_message' => 'अभी कोई संदेश नहीं है',
            'empty_state' => 'अभी संदेश का कोई अनुरोध लंबित नहीं है।',
            'incoming_empty_state' => 'अभी आपको संदेश का कोई अनुरोध नहीं मिला है।',
            'outgoing_empty_state' => 'आपका भेजा हुआ कोई संदेश अनुरोध अभी लंबित नहीं है।',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'सेटिंग्स खोजें',
            'empty' => 'कोई सेटिंग नहीं मिली',
            'clear' => 'खोज साफ़ करें',
        ],
        'edit_profile' => 'प्रोफ़ाइल संपादित करें',
        'appearance' => [
            'heading' => 'दिखावट',
            'system' => 'सिस्टम',
            'light' => 'हल्का',
            'dark' => 'गहरा',
        ],
        'heading' => 'सेटिंग',
        'actions' => [
            'open' => [
                'label' => 'सेटिंग',
            ],
            'close' => [
                'label' => 'सेटिंग बंद करें',
            ],
            'back' => [
                'label' => 'वापस जाएँ',
            ],
        ],
        'labels' => [
            'profile' => 'प्रोफ़ाइल',
        ],
        'general' => [
            'heading' => 'सामान्य',
            'profile' => [
                'description' => ':app पर आपकी प्रोफ़ाइल।',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'सूचनाएँ',
                'description' => 'संदेश, ग्रुप, पूर्वावलोकन, आवाज़',
            ],
            'security_privacy' => [
                'label' => 'सुरक्षा और निजता',
                'description' => 'ग्रुप, पढ़ने की पुष्टि',
            ],
        ],
        'notifications' => [
            'heading' => 'सूचनाएँ',
            'description' => 'चुनें कि :app में किसी नई गतिविधि की सूचना आपको कैसे मिले।',
            'options' => [
                'enabled' => [
                    'label' => 'सूचनाओं की अनुमति दें',
                    'description' => 'नए संदेशों के लिए सूचनाएँ दिखाएँ।',
                ],
                'messages' => [
                    'label' => 'संदेश',
                    'description' => 'निजी चैट में नया संदेश आने पर सूचना दें।',
                ],
                'groups' => [
                    'label' => 'ग्रुप',
                    'description' => 'ग्रुप में नई गतिविधि होने पर सूचना दें।',
                ],
                'previews' => [
                    'label' => 'पूर्वावलोकन दिखाएँ',
                    'description' => 'सूचना में संदेश का टेक्स्ट दिखाएँ।',
                ],
                'sound' => [
                    'label' => 'आवाज़',
                    'description' => 'नई सूचना आने पर ध्वनि बजाएँ और डिवाइस को वाइब्रेट करें।',
                ],
            ],
            'allow_browser' => 'इस ब्राउज़र में सूचनाओं की अनुमति दें',
            'preview_disabled' => [
                'private_title' => 'नया संदेश',
                'private_body' => ':sender ने आपको संदेश भेजा',
                'group_body' => ':sender ने संदेश भेजा',
            ],
        ],
        'security_privacy' => [
            'heading' => 'सुरक्षा और निजता',
            'description' => 'निजता सेटिंग से तय करें कि दूसरे लोग आपसे कैसे जुड़ सकते हैं।',
            'options' => [
                'groups' => [
                    'label' => 'ग्रुप',
                    'description' => 'तय करें कि आपको ग्रुप में कौन जोड़ सकता है।',
                ],
            ],
            'groups' => [
                'heading' => 'ग्रुप',
                'options' => [
                    'add_me' => [
                        'label' => 'दूसरों को मुझे ग्रुप में जोड़ने दें',
                        'description' => 'इसे बंद करने पर :app में ग्रुप के लिए सदस्य खोजते समय दूसरे लोगों को आपका नाम नहीं दिखेगा और वे आपको ग्रुप में नहीं जोड़ सकेंगे।',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'पढ़ने की पुष्टि',
                'options' => [
                    'share' => [
                        'label' => 'आखिरी बार पढ़ने का समय साझा करें',
                        'description' => 'इसे बंद करने पर :app में आपने आखिरी बार चैट कब पढ़ी, इसकी जानकारी दूसरों को नहीं भेजी जाएगी। आपके अपठित संदेशों की गिनती पर कोई असर नहीं पड़ेगा।',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'नया ग्रुप',
        ],
    ],

    'reply_marks' => [
        'badge' => 'जवाब चाहिए',
        'mark' => 'जवाब माँगें',
        'unmark' => 'जवाब का निशान हटाएँ',
        'owed' => 'आपके जवाब की प्रतीक्षा है',
    ],
];
