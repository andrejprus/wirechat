<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Conversație nouă',
            'you' => 'Tu',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Caută în conversații',
                'placeholder' => 'Caută',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Grup nou',
            ],
        ],
    ],
    'group' => [
        'labels' => [
            'heading' => 'Grup nou',
            'add_members' => 'Adaugă membri',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Numele grupului',
                'placeholder' => 'Introdu numele',
            ],
            'description' => [
                'label' => 'Descriere',
                'placeholder' => 'Opțional',
            ],
            'search' => [
                'label' => 'Caută',
                'placeholder' => 'Caută',
            ],
            'photo' => [
                'label' => 'Fotografie',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Anulează',
            ],
            'next' => [
                'label' => 'Înainte',
            ],
            'create' => [
                'label' => 'Creează',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Numărul maxim de membri este :count.',
        ],
    ],
];
