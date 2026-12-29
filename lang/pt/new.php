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
        'tabs' => [
            'label' => 'Resultados da pesquisa',
            'groups' => 'Grupos',
        ],

        'groups' => [
            'hint' => 'Digite um nome para encontrar um grupo.',
            'none_found' => 'Nenhum grupo encontrado',
            'public' => 'Público',
            'full' => 'Este grupo está cheio.',
            'unavailable' => 'Este grupo já não está disponível.',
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
