<?php

return [

    /**-------------------------
     * Chats
     *------------------------*/
    'labels' => [
        'draft' => 'Draft',
        'heading' => 'Chats',
        'no_conversations_yet' => 'No conversations yet. Start a new chat when you are ready.',
        'no_conversations_found' => 'No conversations found.',
        'you' => 'You',
        'attachment' => 'Attachment',
        'now' => 'Now',
        'load_more' => 'Load more',

    ],

    'inputs' => [
        'search' => [
            'label' => 'Search Conversations',
            'placeholder' => 'Search',
        ],
    ],

    'requests' => [
        'heading' => 'Message Requests',
        'actions' => [
            'open' => [
                'label' => 'Requests',
            ],
            'close' => [
                'label' => 'Close requests',
            ],
        ],
        'labels' => [
            'description' => 'Review incoming requests and keep track of requests you sent.',
            'incoming' => 'Incoming',
            'outgoing' => 'Sent',
            'pending' => 'Pending',
            'no_message' => 'No message yet',
            'empty_state' => 'You have no active message requests right now.',
            'incoming_empty_state' => 'You have no incoming message requests right now.',
            'outgoing_empty_state' => 'You have not sent any active message requests right now.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Search settings',
            'empty' => 'No settings found',
            'clear' => 'Clear search',
        ],
        'edit_profile' => 'Edit profile',
        'appearance' => [
            'heading' => 'Appearance',
            'system' => 'System',
            'light' => 'Light',
            'dark' => 'Dark',
        ],
        'heading' => 'Settings',
        'actions' => [
            'open' => [
                'label' => 'Settings',
            ],
            'close' => [
                'label' => 'Close settings',
            ],
            'back' => [
                'label' => 'Back',
            ],
        ],
        'labels' => [
            'profile' => 'Profile',
        ],
        'general' => [
            'heading' => 'General',
            'profile' => [
                'description' => 'Your profile in :app.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Chat list',
                'description' => 'Unanswered chats, automatic archive',
            ],
            'notifications' => [
                'label' => 'Notifications',
                'description' => 'Messages, groups, previews, sound',
            ],
            'security_privacy' => [
                'label' => 'Security & Privacy',
                'description' => 'Groups, read receipts',
            ],
        ],
        'chat_list' => [
            'heading' => 'Chat list',
            'waiting' => [
                'label' => 'Return unanswered chats to the top',
                'description' => 'A chat comes back to the top when the last message is not yours and you have not replied for this long. Groups only when you are mentioned, quoted or asked.',
                'off' => 'Off',
                '1h' => 'After 1 hour',
                '4h' => 'After 4 hours',
                '24h' => 'After 24 hours',
                '3d' => 'After 3 days',
            ],
            'archive' => [
                'label' => 'Archive inactive chats',
                'description' => 'Chats without new messages move to the archive. Unread and unanswered chats, drafts and chats with saved messages stay.',
                'off' => 'Off',
                '7d' => 'After 7 days',
                '30d' => 'After 30 days',
                '3m' => 'After 3 months',
                '6m' => 'After 6 months',
            ],
        ],
        'notifications' => [
            'heading' => 'Notifications',
            'description' => 'Choose how :app should notify you about new activity.',
            'options' => [
                'enabled' => [
                    'label' => 'Allow notifications',
                    'description' => 'Show notifications for new messages.',
                ],
                'messages' => [
                    'label' => 'Messages',
                    'description' => 'Notify when new direct messages arrive.',
                ],
                'groups' => [
                    'label' => 'Groups',
                    'description' => 'Notify when groups have new activity.',
                ],
                'sound' => [
                    'label' => 'Sound',
                    'description' => 'Play sound and vibrate for new notifications.',
                ],
            ],
            'allow_browser' => 'Allow notifications in this browser',
            'blocked_browser' => 'Notifications are blocked. Allow them for this site in your browser\'s settings.',
            'install_to_notify' => 'To get notifications, add this app to your Home Screen and open it from there.',
            'content' => [
                'label' => 'What notifications show',
                'description' => 'Applies on the locked screen too.',
                'name_text' => 'Name and message',
                'name' => 'Name only',
                'count' => 'Number of messages only',
                'generic' => 'Only "New message"',
                'hidden' => 'Hide on the locked screen',
                'hidden_hint' => 'The Android app keeps them off the locked screen; a phone browser shows none.',
                'new_messages' => 'New messages: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'New message',
                'private_body' => ':sender sent you a message',
                'group_body' => ':sender sent a message',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Security & Privacy',
            'description' => 'Manage privacy controls for how other users can interact with you.',
            'options' => [
                'groups' => [
                    'label' => 'Groups',
                    'description' => 'Control who can add you to groups.',
                ],
            ],
            'groups' => [
                'heading' => 'Groups',
                'options' => [
                    'add_me' => [
                        'label' => 'Allow others to add me to groups',
                        'description' => 'When this is off, people cannot find you in group add searches or add you to groups in :app.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Read receipts',
                'options' => [
                    'share' => [
                        'label' => 'Share my last-read time',
                        'description' => 'When this is off, the time you last read a chat is left out of the data sent to other people in :app. Your own unread counts are not affected.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Typing indicator',
                'options' => [
                    'share' => [
                        'label' => 'Show when I’m typing',
                        'description' => 'When this is off, others do not see that you are typing, recording or uploading. You still see it when they do.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'New Group',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Needs reply',
        'mark' => 'Ask for a reply',
        'unmark' => 'Remove reply mark',
        'owed' => 'Waiting for your reply',
    ],

    'waiting' => [
        'marker' => 'Waiting for your reply',
    ],
];
