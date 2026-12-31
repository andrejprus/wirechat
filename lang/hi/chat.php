<?php

return [

    'labels' => [
        'tampered' => 'यह संदेश नहीं दिखाया जा सकता: यह सुरक्षा जाँच में विफल रहा।',
        'self_read_only' => 'सहेजे गए संदेश केवल भंडार है: रखने के लिए संदेश यहाँ अग्रेषित करें।',
        'writing_unavailable' => 'इस दृश्य में अभी लिखा नहीं जा सकता।',
        'only_admins_can_send' => 'सिर्फ़ एडमिन संदेश भेज सकते हैं',
        'video_unsupported' => 'आपका ब्राउज़र HTML5 वीडियो का समर्थन नहीं करता',
        'validation_error' => 'जाँच में त्रुटि: :error',
        'upload_failed' => 'फ़ाइल अपलोड नहीं हो सकी।',
        'this_app' => 'इस ऐप',
        'edited' => 'संपादित',
        'message_actions' => 'संदेश के विकल्प',
        'you_replied_to_yourself' => 'आपने अपने ही संदेश का जवाब दिया',
        'participant_replied_to_you' => ':sender ने आपको जवाब दिया',
        'participant_replied_to_themself' => ':sender ने अपने ही संदेश का जवाब दिया',
        'participant_replied_other_participant' => ':sender ने :receiver को जवाब दिया',
        'you' => 'आप',
        'user' => 'उपयोगकर्ता',
        'replying_to' => ':participant को जवाब दे रहे हैं',
        'replying_to_yourself' => 'अपने ही संदेश का जवाब दे रहे हैं',
        'attachment' => 'अटैचमेंट',
    ],

    'inputs' => [
        'message' => [
            'label' => 'संदेश',
            'placeholder' => 'संदेश लिखें',
        ],
        'media' => [
            'label' => 'मीडिया',
            'placeholder' => 'मीडिया',
        ],
        'files' => [
            'label' => 'फ़ाइलें',
            'placeholder' => 'फ़ाइलें',
        ],
    ],

    'message_groups' => [
        'today' => 'आज',
        'yesterday' => 'कल',
    ],

    'date_formats' => [
        'date' => 'd/m/Y',
        'date_time' => 'j F Y, A g:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'श्रेणियाँ',
        'emojiUnsupportedMessage' => 'आपका ब्राउज़र रंगीन इमोजी का समर्थन नहीं करता।',
        'favoritesLabel' => 'पसंदीदा',
        'loadingMessage' => 'लोड हो रहा है…',
        'networkErrorMessage' => 'इमोजी लोड नहीं हो सके।',
        'regionLabel' => 'इमोजी चुनें',
        'searchDescription' => 'खोज के नतीजे दिखने पर ऊपर या नीचे के तीर से इमोजी चुनें और पुष्टि के लिए Enter दबाएँ।',
        'searchLabel' => 'खोजें',
        'searchResultsLabel' => 'खोज के नतीजे',
        'skinToneDescription' => 'सूची खुलने पर ऊपर या नीचे के तीर से चुनें और पुष्टि के लिए Enter दबाएँ।',
        'skinToneLabel' => 'त्वचा का रंग चुनें (फ़िलहाल {skinTone})',
        'skinTonesLabel' => 'त्वचा के रंग',
        'skinTones' => [
            'डिफ़ॉल्ट',
            'हल्का',
            'मध्यम हल्का',
            'मध्यम',
            'मध्यम गहरा',
            'गहरा',
        ],
        'categories' => [
            'custom' => 'कस्टम',
            'smileys-emotion' => 'स्माइली और भाव',
            'people-body' => 'लोग और शरीर',
            'animals-nature' => 'जानवर और प्रकृति',
            'food-drink' => 'खान-पान',
            'travel-places' => 'यात्रा और स्थान',
            'activities' => 'गतिविधियाँ',
            'objects' => 'वस्तुएँ',
            'symbols' => 'प्रतीक',
            'flags' => 'झंडे',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'कॉपी करें',
            'success_message' => 'संदेश कॉपी किया गया',
            'prompt' => 'संदेश कॉपी करें',
        ],
        'download_attachment' => [
            'label' => 'डाउनलोड करें',
        ],
        'edit_message' => [
            'label' => 'संपादित करें',
            'heading' => 'संदेश संपादित करें',
            'save' => 'सहेजें',
            'cancel' => 'रद्द करें',
        ],
        'react' => [
            'label' => ':emoji से प्रतिक्रिया दें',
        ],
        'open_group_info' => [
            'label' => 'ग्रुप की जानकारी',
        ],
        'open_chat_info' => [
            'label' => 'चैट की जानकारी',
        ],
        'close_chat' => [
            'label' => 'चैट बंद करें',
        ],
        'clear_chat' => [
            'label' => 'चैट का इतिहास साफ़ करें',
            'confirmation_message' => 'क्या आप चैट का इतिहास साफ़ करना चाहते हैं? इससे सिर्फ़ आपके लिए पुराने संदेश मिटेंगे। बाकी लोगों के पास वे बने रहेंगे।',
        ],
        'delete_chat' => [
            'label' => 'चैट मिटाएँ',
            'confirmation_message' => 'क्या आप यह चैट मिटाना चाहते हैं? यह सिर्फ़ आपकी सूची से हटेगी। बाकी लोगों के पास चैट बनी रहेगी।',
        ],
        'delete_for_everyone' => [
            'label' => 'सभी के लिए मिटाएँ',
            'confirmation_message' => 'क्या आप वाकई ऐसा करना चाहते हैं?',
        ],
        'delete_for_me' => [
            'label' => 'सिर्फ़ मेरे लिए मिटाएँ',
            'confirmation_message' => 'क्या आप वाकई ऐसा करना चाहते हैं?',
        ],
        'delete_message' => [
            'label' => 'हटाएँ',
            'heading' => 'संदेश हटाएँ?',
            'heading_many' => 'चुने गए संदेश हटाएँ?',
            'also_for' => ':name के लिए भी हटाएँ',
            'cancel' => 'रद्द करें',
            'confirm' => 'हटाएँ',
            'deleted_quote' => 'संदेश हटा दिया गया',
        ],
        'forward' => [
            'label' => 'आगे भेजें',
            'select' => 'चुनें',
            'from' => 'यहाँ से आगे भेजा गया',
            'heading' => 'संदेश आगे भेजें (:count)',
            'search' => 'चैट और लोग खोजें',
            'saved' => 'सहेजे गए संदेश',
            'hide_name' => 'भेजने वाले का नाम छिपाएँ',
            'hide_captions' => 'कैप्शन छिपाएँ',
            'comment' => 'टिप्पणी जोड़ें',
            'send' => 'भेजें',
            'sent' => 'आगे भेजा गया। चैट: :count',
            'file_failed' => 'आगे नहीं भेजा गया: यह सर्वर किसी एक फ़ाइल को प्रोसेस नहीं कर सका।',
            'cancel' => 'रद्द करें',
            'selected' => 'चुने गए:',
        ],
        'quote' => [
            'label' => 'उद्धृत करें',
            'heading' => 'उद्धृत करने वाला भाग चुनें',
            'confirm' => 'चयन उद्धृत करें',
            'cancel' => 'रद्द करें',
            'jump' => 'उद्धृत संदेश दिखाएँ',
        ],
        'reply' => [
            'label' => 'जवाब दें',
        ],
        'exit_group' => [
            'label' => 'ग्रुप छोड़ें',
            'confirmation_message' => 'क्या आप यह ग्रुप छोड़ना चाहते हैं?',
        ],
        'upload_file' => [
            'label' => 'फ़ाइल',
        ],
        'upload_media' => [
            'label' => 'फ़ोटो और वीडियो',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'आप खुद के साथ चैट या निजी चैट नहीं छोड़ सकते।',
        'owner_cannot_exit_conversation' => 'ग्रुप के मालिक चैट नहीं छोड़ सकते।',
        'rate_limit' => 'बहुत बार कोशिश की गई है। कुछ देर बाद फिर से कोशिश करें।',
        'conversation_not_found' => 'चैट नहीं मिली।',
        'conversation_id_required' => 'चैट आईडी ज़रूरी है।',
        'invalid_conversation_input' => 'चैट की जानकारी अमान्य है।',
        'replies_unavailable' => 'इस चैट में संदेश नहीं भेजे जा सकते।',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'अनुरोध स्वीकार करने तक अटैचमेंट छिपा रहेगा।',
            'heading' => 'संदेश का अनुरोध',
            'description' => 'जवाब देने के लिए पहले चैट खोलकर अनुरोध स्वीकार करें।',
            'outgoing_notice' => 'यह अनुरोध अभी लंबित है। सामने वाला व्यक्ति शामिल होने से पहले चैट पढ़ सकता है।',
        ],
        'actions' => [
            'accept' => [
                'label' => 'स्वीकार करें',
            ],
            'dismiss' => [
                'label' => 'अस्वीकार करें',
            ],
        ],
        'messages' => [
            'accepted' => 'संदेश का अनुरोध स्वीकार कर लिया गया है।',
            'dismissed' => 'संदेश का अनुरोध अस्वीकार कर दिया गया है।',
            'accept_required' => 'संदेश भेजने से पहले यह अनुरोध स्वीकार करें।',
            'unavailable' => 'अभी आप इस व्यक्ति को संदेश का अनुरोध नहीं भेज सकते।',
            'pending_limit' => 'अनुरोध स्वीकार होने से पहले आप ज़्यादा से ज़्यादा :limit संदेश भेज सकते हैं। अभी :remaining संदेश और भेज सकते हैं।',
            'some_not_sent' => 'अभी संदेश का अनुरोध नहीं भेजा जा सकता। जिन लोगों को संदेश नहीं भेजा जा सका, उनकी संख्या: :count।',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'चैट की जानकारी',
        ],
        'actions' => [
            'message' => ['label' => 'संदेश'],
            'search' => ['label' => 'खोजें'],
            'more' => ['label' => 'और'],
            'delete_chat' => [
                'label' => 'चैट मिटाएँ',
                'confirmation_message' => 'क्या आप यह चैट मिटाना चाहते हैं? यह सिर्फ़ आपकी सूची से हटेगी। बाकी लोगों के पास चैट बनी रहेगी।',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'यह सुविधा सिर्फ़ निजी चैट और खुद के साथ चैट में उपलब्ध है।',
        ],
    ],

    'group' => [
        'verified' => 'सत्यापित समूह',
        'announcement' => 'घोषणा',
        'invite_message' => [
            'labels' => [
                'type' => 'ग्रुप चैट का निमंत्रण',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'ग्रुप देखें',
                ],
            ],
        ],

        'info' => [
            'heading' => [
                'label' => 'ग्रुप की जानकारी',
            ],
            'labels' => [
                'members' => 'सदस्य',
                'add_description' => 'ग्रुप का विवरण जोड़ें',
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
                'photo' => [
                    'label' => 'फ़ोटो',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'क्या आप यह फ़ोटो मिटाना चाहते हैं?',
                ],
                'delete_group' => [
                    'label' => 'ग्रुप मिटाएँ',
                    'confirmation_message' => 'क्या आप यह ग्रुप मिटाना चाहते हैं?',
                    'helper_text' => 'ग्रुप मिटाने से पहले सभी सदस्यों को हटा दें।',
                ],
                'add_members' => [
                    'label' => 'सदस्य जोड़ें',
                ],
                'group_permissions' => [
                    'label' => 'ग्रुप की अनुमतियाँ',
                ],
                'invite_via_link' => [
                    'label' => 'ग्रुप लिंक से आमंत्रित करें',
                ],
                'exit_group' => [
                    'label' => 'ग्रुप छोड़ें',
                    'confirmation_message' => 'क्या आप यह ग्रुप छोड़ना चाहते हैं?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'आपको इस ग्रुप में बदलाव करने की अनुमति नहीं है।',
                'invalid_conversation_type_error' => 'यह सुविधा सिर्फ़ ग्रुप चैट में उपलब्ध है।',
            ],
        ],

        'members' => [
            'heading' => [
                'label' => 'सदस्य',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'खोजें',
                    'placeholder' => 'सदस्य खोजें',
                ],
            ],
            'labels' => [
                'members' => 'सदस्य',
                'owner' => 'मालिक',
                'admin' => 'एडमिन',
                'no_members_found' => 'कोई सदस्य नहीं मिला',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'खुद को संदेश भेजें',
                ],
                'send_message_to_member' => [
                    'label' => ':member को संदेश भेजें',
                ],
                'dismiss_admin' => [
                    'label' => 'एडमिन के पद से हटाएँ',
                    'confirmation_message' => 'क्या आप :member को एडमिन के पद से हटाना चाहते हैं?',
                ],
                'make_admin' => [
                    'label' => 'एडमिन बनाएँ',
                    'confirmation_message' => 'क्या आप :member को एडमिन बनाना चाहते हैं?',
                ],
                'remove_from_group' => [
                    'label' => 'हटाएँ',
                    'confirmation_message' => 'क्या आप :member को इस ग्रुप से हटाना चाहते हैं?',
                ],
                'block_member' => [
                    'label' => 'सदस्य पर प्रतिबंध लगाएँ',
                    'confirmation_message' => 'क्या आप :member को इस ग्रुप से हटाकर उनके दोबारा शामिल होने पर प्रतिबंध लगाना चाहते हैं?',
                ],
                'ban_member' => [
                    'label' => 'सदस्य पर प्रतिबंध लगाएँ',
                    'confirmation_message' => 'क्या आप :member को इस ग्रुप से हटाकर उनके दोबारा शामिल होने पर प्रतिबंध लगाना चाहते हैं?',
                ],
                'past_members' => [
                    'label' => 'पूर्व सदस्य',
                ],
                'blocked_members' => [
                    'label' => 'प्रतिबंधित सदस्य',
                ],
                'banned_members' => [
                    'label' => 'प्रतिबंधित सदस्य',
                ],
                'load_more' => [
                    'label' => 'और दिखाएँ',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'यह सुविधा सिर्फ़ ग्रुप चैट में उपलब्ध है।',
            ],
        ],

        'add_members' => [
            'heading' => [
                'label' => 'सदस्य जोड़ें',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'खोजें',
                    'placeholder' => 'खोजें',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'सहेजें',
                ],
                'invite_via_link' => [
                    'label' => 'लिंक से ग्रुप में आमंत्रित करें',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'यह सुविधा सिर्फ़ ग्रुप चैट में उपलब्ध है।',
                'members_limit_error' => 'ग्रुप में ज़्यादा से ज़्यादा :count सदस्य हो सकते हैं।',
                'member_already_exists' => 'पहले से ग्रुप में हैं',
                'member_blocked' => 'इस ग्रुप में प्रतिबंधित हैं',
                'group_add_privacy_denied' => ':member ने खुद को ग्रुप में जोड़े जाने की अनुमति नहीं दी है।',
                'group_add_contacts_only' => 'आपने अभी तक :member से चैट नहीं की है, इसलिए आप उन्हें नहीं जोड़ सकते।',
                'group_add_contacts_only_invite' => 'आपने अभी तक :member से चैट नहीं की है, इसलिए आप उन्हें नहीं जोड़ सकते। उन्हें ग्रुप का निमंत्रण लिंक भेजें।',
                'contacts_only_hint' => 'आप सिर्फ़ उन लोगों को जोड़ सकते हैं जिनसे आपने पहले चैट की है।',
                'contacts_only_hint_invite' => 'आप सिर्फ़ उन लोगों को जोड़ सकते हैं जिनसे आपने पहले चैट की है। बाकी लोग निमंत्रण लिंक से जुड़ सकते हैं।',
                'contacts_only_hint_after_create' => 'आप सिर्फ़ उन लोगों को जोड़ सकते हैं जिनसे आपने पहले चैट की है। ग्रुप बनाने के बाद बाकी लोगों के साथ निमंत्रण लिंक साझा करें।',
                'contacts_only_label' => 'अभी तक चैट नहीं की है',
            ],
        ],

        'permissions' => [
            'heading' => [
                'label' => 'अनुमतियाँ',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'खोजें',
                    'placeholder' => 'खोजें',
                ],
            ],
            'labels' => [
                'members_can' => 'सदस्य ये काम कर सकते हैं',
                'admins_can' => 'एडमिन ये काम कर सकते हैं',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'ग्रुप की जानकारी बदलें',
                    'helper_text' => 'इसमें नाम, आइकन और विवरण शामिल हैं',
                ],
                'send_messages' => [
                    'label' => 'संदेश भेजें',
                ],
                'add_other_members' => [
                    'label' => 'दूसरे सदस्य जोड़ें',
                ],
                'invite_others_via_link' => [
                    'label' => 'लिंक से दूसरों को आमंत्रित करें',
                    'helper_text' => 'सदस्यों को ग्रुप का मुख्य निमंत्रण लिंक कॉपी करने और भेजने दें',
                ],
                'admin_approval' => [
                    'label' => 'नए सदस्यों को मंज़ूरी दें',
                    'helper_text' => 'निमंत्रण लिंक से जुड़ने के लिए एडमिन की मंज़ूरी अनिवार्य करें',
                ],
            ],
            'messages' => [],
        ],

        'invite_link' => [
            'heading' => [
                'label' => 'निमंत्रण लिंक',
            ],
            'labels' => [
                'description' => 'जिसके पास खाता है, वह इनमें से कोई भी लिंक खोलकर आपकी सेटिंग के अनुसार ग्रुप में शामिल हो सकता है।',
                'primary_link' => 'मुख्य लिंक',
                'admin_approval_enabled' => 'इस ग्रुप में शामिल होने के लिए एडमिन की मंज़ूरी ज़रूरी है।',
                'admin_approval_disabled' => 'इस ग्रुप में शामिल होने के लिए एडमिन की मंज़ूरी ज़रूरी नहीं है।',
                'primary_link_usage_empty' => 'अभी कोई शामिल नहीं हुआ है',
                'primary_link_usage_limited' => ':limit में से :usages बार इस्तेमाल हुआ',
                'primary_link_usage_total' => 'अब तक शामिल हुए: :usages',
                'group_access' => 'ग्रुप में शामिल होने के नियम',
                'group_access_requires_approval' => 'इन लिंक से शामिल होने के लिए एडमिन की मंज़ूरी ज़रूरी है।',
                'group_access_open' => 'इन लिंक को खोलकर लोग तुरंत शामिल हो सकते हैं।',
                'join_requests' => 'शामिल होने के अनुरोध',
                'join_requests_helper' => 'देखें कि किसने इस ग्रुप में शामिल होने का अनुरोध भेजा है।',
                'additional_links' => 'अतिरिक्त लिंक',
                'additional_links_helper' => 'अलग-अलग समय सीमा और इस्तेमाल की सीमा वाले अतिरिक्त निमंत्रण लिंक बनाएँ।',
                'additional_link_usage_limited' => ':limit में से :usages बार इस्तेमाल हुआ',
                'additional_link_usage_total' => ':usages बार इस्तेमाल हुआ',
                'additional_link_expires' => 'समाप्ति: :time',
                'additional_link_never_expires' => 'कोई समय सीमा नहीं',
                'additional_links_empty' => 'अभी कोई अतिरिक्त लिंक नहीं है। सीमित अवधि के अभियान, अस्थायी निमंत्रण या चुनिंदा लोगों को जोड़ने के लिए लिंक बनाएँ।',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'ग्रुप की अनुमतियाँ',
                ],
                'send_via_chat' => [
                    'label' => 'चैट में लिंक भेजें',
                ],
                'copy_link' => [
                    'label' => 'लिंक कॉपी करें',
                ],
                'reset_link' => [
                    'label' => 'लिंक रीसेट करें',
                ],
                'create_new_link' => [
                    'label' => 'नया लिंक बनाएँ',
                ],
                'load_more' => [
                    'label' => 'और दिखाएँ',
                ],
            ],
            'messages' => [
                'copied_success' => 'निमंत्रण लिंक कॉपी कर लिया गया है।',
                'copy_prompt' => 'यह लिंक कॉपी करें',
                'reset_success' => 'ग्रुप का निमंत्रण लिंक रीसेट कर दिया गया है।',
            ],
            'create' => [
                'heading' => [
                    'label' => 'नया निमंत्रण लिंक',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'लिंक का नाम (वैकल्पिक)',
                        'helper_text' => 'सिर्फ़ एडमिन यह नाम देख सकते हैं।',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'लिंक की समय सीमा',
                    ],
                    'usage' => [
                        'label' => 'जुड़ने वालों की अधिकतम संख्या',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 घंटा',
                        '1_day' => '1 दिन',
                        '1_week' => '1 हफ़्ता',
                        'never' => 'कभी नहीं',
                    ],
                    'usage' => [
                        'unlimited' => 'असीमित',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'मंज़ूरी के लिए ग्रुप की मौजूदा सेटिंग लागू होगी। सार्वजनिक ग्रुप में लोग तुरंत जुड़ सकते हैं। निजी या मंज़ूरी वाले ग्रुप में शामिल होने का अनुरोध भेजा जाएगा।',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'लिंक बनाएँ',
                    ],
                ],
                'messages' => [
                    'created_success' => 'निमंत्रण लिंक बन गया है।',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'निमंत्रण लिंक',
                ],
                'labels' => [
                    'link' => 'लिंक',
                    'created_by' => 'लिंक बनाने वाले',
                    'unknown' => 'अज्ञात',
                    'uses' => 'इस्तेमाल की संख्या',
                    'limit' => 'सीमा',
                    'unlimited' => 'असीमित',
                    'expires' => 'समाप्ति',
                    'never' => 'कभी नहीं',
                    'keep_current' => 'मौजूदा रखें: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'लिंक बदलें',
                    ],
                    'save' => [
                        'label' => 'बदलाव सहेजें',
                    ],
                    'copy_link' => [
                        'label' => 'लिंक कॉपी करें',
                    ],
                    'share_link' => [
                        'label' => 'लिंक साझा करें',
                    ],
                    'revoke' => [
                        'label' => 'लिंक रद्द करें',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'आमंत्रण लिंक अपडेट किया गया।',
                    'limit_too_low' => 'अब तक के उपयोगों (:count) से बड़ी सीमा चुनें।',
                    'copied_success' => 'निमंत्रण लिंक कॉपी कर लिया गया है।',
                    'copy_prompt' => 'यह लिंक कॉपी करें',
                    'revoke_confirmation' => 'क्या आप यह निमंत्रण लिंक रद्द करना चाहते हैं?',
                    'revoked_success' => 'निमंत्रण लिंक रद्द कर दिया गया है।',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'निमंत्रण लिंक भेजें',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'उपयोगकर्ता खोजें',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'भेजें',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'इस निमंत्रण लिंक से :group में शामिल हों: :url',
                    'unavailable_left' => ':member ने यह ग्रुप छोड़ दिया था। दोबारा शामिल होने के लिए उन्हें खुद निमंत्रण लिंक खोलना होगा।',
                    'unavailable_removed' => ':member को इस ग्रुप से हटा दिया गया था, इसलिए उन्हें ग्रुप का निमंत्रण लिंक नहीं भेजा जा सकता।',
                    'unavailable_blocked' => 'इस ग्रुप में :member पर प्रतिबंध है, इसलिए उन्हें ग्रुप का निमंत्रण लिंक नहीं भेजा जा सकता।',
                    'sent_success' => 'निमंत्रण लिंक :count चैट में भेज दिया गया है।',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'आपको ग्रुप में शामिल होने का निमंत्रण मिला है',
                    'group_fallback' => 'ग्रुप',
                    'invite_title' => 'ग्रुप चैट का निमंत्रण',
                    'members_count' => ':count सदस्य',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'रद्द करें',
                    ],
                    'continue' => [
                        'label' => 'आगे बढ़ें',
                    ],
                    'join_group' => [
                        'label' => 'ग्रुप में शामिल हों',
                    ],
                    'request_to_join' => [
                        'label' => 'शामिल होने का अनुरोध करें',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'आपको :app पर इस ग्रुप में शामिल होने का निमंत्रण मिला है।',
                    'join_directly' => 'आप इस निमंत्रण लिंक से तुरंत ग्रुप में शामिल हो सकते हैं।',
                    'request_required' => 'इस ग्रुप में शामिल होने के लिए नए सदस्यों को एडमिन की मंज़ूरी चाहिए।',
                    'request_pending' => 'आपका अनुरोध एडमिन की मंज़ूरी के लिए लंबित है।',
                    'request_submitted' => 'आपका अनुरोध ग्रुप के एडमिन को भेज दिया गया है।',
                    'join_blocked' => 'आप अभी इस निमंत्रण लिंक से ग्रुप में शामिल नहीं हो सकते।',
                ],
            ],
        ],

        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'शामिल होने के अनुरोध',
                ],
                'labels' => [
                    'description' => 'निमंत्रण लिंक से इस ग्रुप में शामिल होने के लिए आए सभी अनुरोध देखें और उन पर फ़ैसला करें।',
                    'review' => 'समीक्षा करें',
                    'summary' => 'सदस्यता अनुरोध|सदस्यता अनुरोध',
                    'unknown_user' => 'अज्ञात उपयोगकर्ता',
                    'requested_at' => 'अनुरोध भेजा गया: :time',
                    'via_invite_link' => 'निमंत्रण लिंक से',
                    'empty_state' => 'अभी कोई अनुरोध लंबित नहीं है।',
                    'count' => 'शामिल होने का :count अनुरोध|शामिल होने के :count अनुरोध',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'ग्रुप में जोड़ें',
                    ],
                    'approve_all' => [
                        'label' => 'सभी स्वीकार करें',
                        'confirmation_message' => 'क्या आप शामिल होने के सभी लंबित अनुरोध स्वीकार करना चाहते हैं?',
                    ],
                    'dismiss' => [
                        'label' => 'अस्वीकार करें',
                    ],
                    'dismiss_banner' => [
                        'label' => 'शामिल होने के अनुरोधों का बैनर बंद करें',
                    ],
                    'dismiss_all' => [
                        'label' => 'सभी अस्वीकार करें',
                        'confirmation_message' => 'क्या आप शामिल होने के सभी लंबित अनुरोध अस्वीकार करना चाहते हैं?',
                    ],
                    'load_more' => [
                        'label' => 'और दिखाएँ',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'मंज़ूर न हुए अनुरोध: :count। ग्रुप भर गया है या निमंत्रण लिंक अब मान्य नहीं है।',
                    'invite_inactive' => 'यह निमंत्रण लिंक अब मान्य नहीं है, इसलिए अनुरोध को मंज़ूरी नहीं दी जा सकती।',
                    'approved_success' => 'शामिल होने का अनुरोध मंज़ूर कर लिया गया है।',
                    'approved_all_success' => 'शामिल होने का :count अनुरोध मंज़ूर कर लिया गया है।|शामिल होने के :count अनुरोध मंज़ूर कर लिए गए हैं।',
                    'dismissed_success' => 'शामिल होने का अनुरोध अस्वीकार कर दिया गया है।',
                    'dismissed_all_success' => 'शामिल होने का :count अनुरोध अस्वीकार कर दिया गया है।|शामिल होने के :count अनुरोध अस्वीकार कर दिए गए हैं।',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'ग्रुप में शामिल हों',
                ],
                'labels' => [
                    'default_group_name' => 'ग्रुप',
                    'members_count' => ':count सदस्य|:count सदस्य',
                    'more_members' => ':count और सदस्य|:count और सदस्य',
                    'already_member' => 'आप पहले से इस ग्रुप के सदस्य हैं।',
                    'join_blocked' => 'आप अभी इस निमंत्रण से ग्रुप में शामिल नहीं हो सकते।',
                    'pending_review' => 'आपका अनुरोध पहले ही भेजा जा चुका है। एडमिन की समीक्षा का इंतज़ार है।',
                    'requires_approval' => 'इस ग्रुप में शामिल होने के लिए नए सदस्यों को एडमिन की मंज़ूरी चाहिए।',
                    'open_access' => 'आप तुरंत इस ग्रुप में शामिल हो सकते हैं।',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'रद्द करें',
                    ],
                    'open_group' => [
                        'label' => 'ग्रुप खोलें',
                    ],
                    'request_pending' => [
                        'label' => 'अनुरोध लंबित है',
                    ],
                    'request_to_join' => [
                        'label' => 'शामिल होने का अनुरोध करें',
                    ],
                    'join_group' => [
                        'label' => 'ग्रुप में शामिल हों',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'यह निमंत्रण लिंक अब मान्य नहीं है।',
                    'join_blocked' => 'आप अभी इस निमंत्रण से ग्रुप में शामिल नहीं हो सकते।',
                    'pending_request' => 'शामिल होने का आपका अनुरोध पहले से लंबित है।',
                    'request_sent' => 'शामिल होने का आपका अनुरोध एडमिन को भेज दिया गया है।',
                ],
            ],
        ],

        'past_members' => [
            'heading' => [
                'label' => 'पूर्व सदस्य',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'पूर्व सदस्य खोजें',
                ],
            ],
            'labels' => [
                'no_results' => 'कोई पूर्व सदस्य नहीं मिला',
                'reason_left' => 'ग्रुप छोड़ दिया',
                'reason_removed' => 'एडमिन ने हटा दिया',
                'reason_blocked' => 'एडमिन ने प्रतिबंध लगाया',
                'at' => ':time',
            ],
        ],

        'blocked_members' => [
            'heading' => [
                'label' => 'प्रतिबंधित सदस्य',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'प्रतिबंधित सदस्य खोजें',
                ],
            ],
            'labels' => [
                'no_results' => 'कोई प्रतिबंधित सदस्य नहीं मिला',
                'helper' => 'प्रतिबंध हटने तक ये सदस्य दोबारा शामिल नहीं हो सकते।',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'प्रतिबंध हटाएँ',
                    'confirmation_message' => 'क्या आप :member पर लगा प्रतिबंध हटाना चाहते हैं?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member अब ग्रुप के निमंत्रण लिंक से दोबारा शामिल हो सकते हैं।',
            ],
        ],

        'banned_members' => [
            'heading' => [
                'label' => 'प्रतिबंधित सदस्य',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'प्रतिबंधित सदस्य खोजें',
                ],
            ],
            'labels' => [
                'no_results' => 'कोई प्रतिबंधित सदस्य नहीं मिला',
                'helper' => 'प्रतिबंध हटने तक ये सदस्य दोबारा शामिल नहीं हो सकते।',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'प्रतिबंध हटाएँ',
                    'confirmation_message' => 'क्या आप :member पर लगा प्रतिबंध हटाना चाहते हैं?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member अब ग्रुप के निमंत्रण लिंक से दोबारा शामिल हो सकते हैं।',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'लोड हो रहा है…',
        'unread_count' => 'अपठित संदेशों की संख्या',
        'unread_dot' => 'अपठित संदेश का संकेत',
        'disappearing' => 'गायब होने वाले संदेश',
        'close' => 'बंद करें',
        'back' => 'वापस जाएँ',
        'message' => 'संदेश',
        'chat_options' => 'चैट के विकल्प',
        'more_options' => 'और विकल्प',
        'new_chat' => 'नई चैट',
        'home' => 'होम',
        'emoji' => 'इमोजी',
        'attach' => 'अटैच करें',
        'send' => 'भेजें',
        'send_like' => 'लाइक भेजें',
        'remove_upload' => ':file हटाएँ',
        'cancel_reply' => 'जवाब रद्द करें',
        'play' => 'चलाएँ',
        'pause' => 'रोकें',
        'mute' => 'म्यूट करें',
        'download' => ':file डाउनलोड करें',
        'add_media' => 'फ़ोटो और वीडियो जोड़ें',
        'add_files' => 'फ़ाइलें जोड़ें',
        'group_photo' => 'ग्रुप फ़ोटो',
        'delete_photo' => 'फ़ोटो मिटाएँ',
        'edit_group_name' => 'ग्रुप का नाम बदलें',
        'save_group_name' => 'ग्रुप का नाम सहेजें',
        'edit_description' => 'विवरण बदलें',
        'save_description' => 'विवरण सहेजें',
        'link_options' => 'लिंक के विकल्प',
        'link_name' => 'लिंक का नाम',
        'remove_member' => ':member का चयन हटाएँ',
        'member_actions' => ':member के लिए विकल्प',
        'search_conversations' => 'चैट खोजें',
    ],

    'recording' => [
        'delete_question' => 'यह रिकॉर्डिंग हटाएँ?',
        'keep' => 'रहने दें',
        'voice_message' => 'वॉइस संदेश',
        'video_message' => 'वीडियो संदेश',
        'record_voice' => 'वॉइस संदेश रिकॉर्ड करें',
        'record_video' => 'वीडियो संदेश रिकॉर्ड करें',
        'recorder' => 'रिकॉर्डर',
        'starting' => 'जारी रखने के लिए अनुमति दें…',
        'recording' => 'रिकॉर्डिंग जारी है',
        'paused' => 'रुका हुआ',
        'sending' => 'भेजा जा रहा है…',
        'start' => 'रिकॉर्डिंग शुरू करें',
        'pause' => 'रोकें',
        'resume' => 'फिर शुरू करें',
        'stop' => 'बंद करें',
        'retake' => 'दोबारा रिकॉर्ड करें',
        'delete' => 'हटाएँ',
        'send' => 'भेजें',
        'preview' => 'भेजने से पहले सुनें या देखें',
        'live_preview' => 'कैमरा पूर्वावलोकन',
        'camera_label' => 'कैमरा',
        'microphone_label' => 'माइक्रोफ़ोन',
        'camera' => 'कैमरा :number',
        'microphone' => 'माइक्रोफ़ोन :number',
        'seek' => 'आगे-पीछे करें',
        'fullscreen' => 'पूर्ण स्क्रीन',
        'audio_unsupported' => 'आपका ब्राउज़र यह ऑडियो नहीं चला सकता।',
        'denied' => 'कैमरा या माइक्रोफ़ोन की अनुमति नहीं दी गई। ब्राउज़र सेटिंग में अनुमति दें।',
        'no_device' => 'कोई कैमरा या माइक्रोफ़ोन उपलब्ध नहीं है।',
        'unsupported' => 'आपका ब्राउज़र रिकॉर्डिंग का समर्थन नहीं करता।',
        'insecure' => 'रिकॉर्डिंग के लिए सुरक्षित (HTTPS) कनेक्शन चाहिए।',
        'failed' => 'रिकॉर्डिंग नहीं भेजी जा सकी। फिर कोशिश करें।',
        'too_large' => 'वीडियो :size MB से बड़ा है।',
        'too_long' => 'वीडियो :seconds सेकंड से लंबा है।',
        'unavailable' => 'यह सर्वर वॉइस या वीडियो संदेश स्वीकार नहीं कर सकता।',
    ],

    'drop' => [
        'here' => 'संलग्न करने के लिए फ़ाइलें यहाँ छोड़ें',
        'busy' => 'मौजूदा अपलोड पूरा होने तक रुकें।',
        'unavailable' => 'आप यहाँ फ़ाइलें संलग्न नहीं कर सकते।',
    ],
    'important' => [
        'mark' => 'महत्वपूर्ण के रूप में चिह्नित करें',
        'unmark' => 'चिह्न हटाएँ',
        'badge' => 'महत्वपूर्ण',
        'title' => 'महत्वपूर्ण संदेश',
        'empty' => 'आप जिन संदेशों को महत्वपूर्ण चिह्नित करते हैं, वे यहाँ दिखते हैं। इन्हें केवल आप देख सकते हैं।',
        'more' => 'और दिखाएँ',
    ],

    'pins' => [
        'title' => 'पिन किया गया संदेश',
        'pin' => 'पिन करें',
        'unpin' => 'अनपिन करें',
        'all' => 'पिन किए गए संदेश',
        'close' => 'बंद करें',
        'unpin_all' => 'सभी अनपिन करें',
        'heading' => 'यह संदेश पिन करें?',
        'also_for' => ':name के लिए भी पिन करें',
        'cancel' => 'रद्द करें',
        'you_pinned' => 'आपने एक संदेश पिन किया',
        'pinned_by' => ':name ने एक संदेश पिन किया',
        'line' => 'एक संदेश पिन किया',
    ],

    'reactions' => [
        'more' => 'और प्रतिक्रियाएँ',
        'title' => 'प्रतिक्रियाएँ',
        'quick' => 'दो बार टैप करने की प्रतिक्रिया',
        'change' => 'बदलें',
        'choose' => 'दो बार टैप के लिए प्रतिक्रिया चुनें',
        'off' => 'बंद',
        'close' => 'बंद करें',
    ],

    'read_info' => [
        'today' => 'पढ़ा गया: आज :time',
        'yesterday' => 'पढ़ा गया: कल :time',
        'on' => 'पढ़ा गया: :date :time',
        'read' => 'पढ़ा गया',
        'seen_by' => 'देखने वाले: :count',
    ],

    'search' => [
        'title' => 'संदेश खोजें',
        'placeholder' => 'खोजें',
        'close' => 'बंद करें',
        'older' => 'पुराना परिणाम',
        'newer' => 'नया परिणाम',
        'counter' => ':total में से :current',
        'none' => 'कुछ नहीं मिला',
        'from' => 'भेजने वाला',
        'members' => 'सदस्य खोजें',
        'anyone' => 'सभी',
        'calendar' => 'तारीख पर जाएँ',
        'previous_month' => 'पिछला महीना',
        'next_month' => 'अगला महीना',
        'list' => 'सूची में दिखाएँ',
        'more' => 'और लोड करें',
        'all' => 'सभी',
        'media' => 'मीडिया',
        'files' => 'फ़ाइलें',
        'links' => 'लिंक',
        'music' => 'संगीत',
        'voice' => 'वॉइस',
        'shared' => 'साझा मीडिया',
        'date' => 'तारीख',
        'show_in_chat' => 'चैट में दिखाएँ',
        'download' => 'डाउनलोड',
        'file_name' => 'फ़ाइल नाम से खोजें',
        'hint' => 'अपने संदेश खोजने के लिए लिखें',
    ],

    'calendar' => [
        'choose_month' => 'महीना और वर्ष चुनें',
        'previous_year' => 'पिछला वर्ष',
        'next_year' => 'अगला वर्ष',
        'clear' => 'तारीख हटाएँ',
    ],

    'chat_menu' => [
        'no_reply' => 'जवाब की ज़रूरत नहीं',
        'open' => 'खोलें',
        'read' => 'पढ़ा हुआ चिह्नित करें',
        'unread' => 'अपठित के रूप में चिह्नित करें',
        'info' => 'जानकारी',
        'cancel' => 'रद्द करें',
    ],

    'mute' => [
        'mute' => 'सूचनाएँ म्यूट करें',
        'unmute' => 'सूचनाएँ चालू करें',
        'muted' => 'म्यूट किया गया',
        'mentions' => 'आपका उल्लेख होने पर सूचना फिर भी मिलेगी।',
        'hour' => '1 घंटे के लिए',
        'hours' => '8 घंटे के लिए',
        'week' => '1 सप्ताह के लिए',
        'forever' => 'जब तक मैं चालू न करूँ',
    ],

    'history' => [
        'unread' => 'अपठित संदेश',
        'first_unread' => 'पहला अपठित संदेश',
        'latest' => 'नवीनतम संदेशों पर जाएँ',
        'latest_new' => 'नवीनतम संदेशों पर जाएँ (:count नए)',
    ],

    'reorder' => [
        'earlier' => ':file को पहले ले जाएँ',
        'later' => ':file को बाद में ले जाएँ',
        'moved' => ':file अब :total में से स्थान :position पर है',
    ],

    'next_unread' => [
        'pull' => 'अगली अपठित चैट के लिए ऊपर खींचें',
        'release' => 'अगली चैट खोलने के लिए छोड़ें',
        'none' => 'कोई और अपठित चैट नहीं',
    ],

    'mentions' => [
        'label' => 'किसी सदस्य का उल्लेख करें',
    ],
];
