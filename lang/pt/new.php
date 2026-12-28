<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Nova conversa',
            'you' => 'Tu',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Pesquisar conversas',
                'placeholder' => 'Pesquisar',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Novo grupo',
            ],
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Novo grupo',
            'add_members' => 'Adicionar membros',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Nome do grupo',
                'placeholder' => 'Introduz um nome',
            ],
            'description' => [
                'label' => 'Descrição',
                'placeholder' => 'Opcional',
            ],
            'search' => [
                'label' => 'Pesquisar',
                'placeholder' => 'Pesquisar',
            ],
            'photo' => [
                'label' => 'Fotografia',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Cancelar',
            ],
            'next' => [
                'label' => 'Seguinte',
            ],
            'create' => [
                'label' => 'Criar',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Número máximo de membros: :count',
        ],
    ],
];
