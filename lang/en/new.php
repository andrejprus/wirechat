<?php

return [

    // new-chat component
    'chat' => [
        'labels' => [
            'heading' => ' New Chat',
            'you' => 'You',

        ],

        'inputs' => [
            'search' => [
                'label' => 'Search Conversations',
                'placeholder' => 'Search',
            ],
        ],

        'tabs' => [
            'label' => 'Search results',
            'groups' => 'Groups',
        ],

        'groups' => [
            'hint' => 'Type a name to find a group.',
            'none_found' => 'No groups found',
            'public' => 'Public',
            'full' => 'This group is full.',
            'unavailable' => 'This group is no longer available.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'New group',
            ],

        ],
    ],

    // new-group component
    'group' => [
        'labels' => [
            'heading' => ' New Chat',
            'add_members' => ' Add Members',

        ],

        'inputs' => [
            'name' => [
                'label' => 'Group Name',
                'placeholder' => 'Enter Name',
            ],
            'description' => [
                'label' => 'Description',
                'placeholder' => 'Optional',
            ],
            'search' => [
                'label' => 'Search',
                'placeholder' => 'Search',
            ],
            'photo' => [
                'label' => 'Photo',
            ],
        ],

        'actions' => [
            'cancel' => [
                'label' => 'Cancel',
            ],
            'next' => [
                'label' => 'Next',
            ],
            'create' => [
                'label' => 'Create',
            ],

        ],

        'messages' => [
            'members_limit_error' => 'Members cannot exceed  :count',
        ],
    ],

];
