<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Nuevo chat',
            'you' => 'Tú',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Buscar conversaciones',
                'placeholder' => 'Buscar',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Nuevo grupo',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'No se han encontrado usuarios que coincidan con tu búsqueda.',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Nuevo grupo',
            'add_members' => 'Añadir miembros',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Nombre del grupo',
                'placeholder' => 'Introduce un nombre',
            ],
            'description' => [
                'label' => 'Descripción',
                'placeholder' => 'Opcional',
            ],
            'search' => [
                'label' => 'Buscar',
                'placeholder' => 'Buscar',
            ],
            'photo' => [
                'label' => 'Foto',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Cancelar',
            ],
            'next' => [
                'label' => 'Siguiente',
            ],
            'create' => [
                'label' => 'Crear',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Número máximo de miembros: :count',
            'empty_search_result' => 'No se han encontrado usuarios que coincidan con tu búsqueda.',
        ],
    ],
];
