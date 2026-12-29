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
        'tabs' => [
            'label' => 'Resultados de la búsqueda',
            'groups' => 'Grupos',
        ],

        'groups' => [
            'hint' => 'Escribe un nombre para encontrar un grupo.',
            'none_found' => 'No se encontraron grupos',
            'public' => 'Público',
            'full' => 'Este grupo está completo.',
            'unavailable' => 'Este grupo ya no está disponible.',
        ],

        'actions' => [
            'new_group' => [
                'label' => 'Nuevo grupo',
            ],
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
        ],
    ],
];
