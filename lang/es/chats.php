<?php

return [
    'labels' => [
        'draft' => 'Borrador',
        'heading' => 'Chats',
        'no_conversations_yet' => 'Aún no tienes conversaciones. Inicia un chat cuando quieras.',
        'no_conversations_found' => 'No se han encontrado conversaciones.',
        'you' => 'Tú',
        'attachment' => 'Archivo adjunto',
        'now' => 'Ahora',
        'load_more' => 'Cargar más',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Buscar conversaciones',
            'placeholder' => 'Buscar',
        ],
    ],

    'requests' => [
        'heading' => 'Solicitudes de mensajes',
        'actions' => [
            'open' => [
                'label' => 'Solicitudes',
            ],
            'close' => [
                'label' => 'Cerrar solicitudes',
            ],
        ],
        'labels' => [
            'description' => 'Revisa las solicitudes recibidas y consulta el estado de las que has enviado.',
            'incoming' => 'Recibidas',
            'outgoing' => 'Enviadas',
            'pending' => 'Pendiente',
            'no_message' => 'Aún no hay mensajes',
            'empty_state' => 'No tienes solicitudes de mensajes activas.',
            'incoming_empty_state' => 'No tienes solicitudes de mensajes por responder.',
            'outgoing_empty_state' => 'No tienes solicitudes enviadas pendientes de respuesta.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Buscar en ajustes',
            'empty' => 'No se encontraron ajustes',
            'clear' => 'Borrar búsqueda',
        ],
        'edit_profile' => 'Editar perfil',
        'appearance' => [
            'heading' => 'Apariencia',
            'system' => 'Sistema',
            'light' => 'Claro',
            'dark' => 'Oscuro',
        ],
        'heading' => 'Ajustes',
        'actions' => [
            'open' => [
                'label' => 'Ajustes',
            ],
            'close' => [
                'label' => 'Cerrar ajustes',
            ],
            'back' => [
                'label' => 'Atrás',
            ],
        ],
        'labels' => [
            'profile' => 'Perfil',
        ],
        'general' => [
            'heading' => 'General',
            'profile' => [
                'description' => 'Tu perfil en :app.',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => 'Notificaciones',
                'description' => 'Mensajes, grupos, vistas previas y sonido',
            ],
            'security_privacy' => [
                'label' => 'Seguridad y privacidad',
                'description' => 'Grupos y confirmaciones de lectura',
            ],
        ],
        'notifications' => [
            'heading' => 'Notificaciones',
            'description' => 'Elige cómo quieres que :app te avise de las novedades.',
            'options' => [
                'enabled' => [
                    'label' => 'Permitir notificaciones',
                    'description' => 'Mostrar notificaciones de mensajes nuevos.',
                ],
                'messages' => [
                    'label' => 'Mensajes',
                    'description' => 'Avisar cuando lleguen mensajes directos.',
                ],
                'groups' => [
                    'label' => 'Grupos',
                    'description' => 'Avisar cuando haya actividad en los grupos.',
                ],
                'sound' => [
                    'label' => 'Sonido',
                    'description' => 'Reproducir un sonido y vibrar al recibir notificaciones.',
                ],
            ],
            'allow_browser' => 'Permitir notificaciones en este navegador',
            'blocked_browser' => 'Las notificaciones están bloqueadas. Permítelas para este sitio en los ajustes del navegador.',
            'install_to_notify' => 'Para recibir notificaciones, añade la aplicación a la pantalla de inicio y ábrela desde allí.',
            'content' => [
                'label' => 'Qué muestran las notificaciones',
                'description' => 'También en la pantalla bloqueada.',
                'name_text' => 'Nombre y mensaje',
                'name' => 'Solo el nombre',
                'count' => 'Solo la cantidad de mensajes',
                'generic' => 'Solo «Mensaje nuevo»',
                'hidden' => 'Ocultar en la pantalla bloqueada',
                'hidden_hint' => 'La app de Android no las muestra en la pantalla bloqueada; el navegador del teléfono no muestra ninguna.',
                'new_messages' => 'Mensajes nuevos: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Nuevo mensaje',
                'private_body' => ':sender te ha enviado un mensaje',
                'group_body' => ':sender ha enviado un mensaje',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Seguridad y privacidad',
            'description' => 'Ajusta tu privacidad para decidir cómo pueden interactuar contigo otras personas.',
            'options' => [
                'groups' => [
                    'label' => 'Grupos',
                    'description' => 'Decide quién puede añadirte a grupos.',
                ],
            ],
            'groups' => [
                'heading' => 'Grupos',
                'options' => [
                    'add_me' => [
                        'label' => 'Permitir que otras personas me añadan a grupos',
                        'description' => 'Si desactivas esta opción, nadie podrá encontrarte al buscar miembros para un grupo ni añadirte a grupos en :app.',
                    ],
                ],
            ],
            'photos' => [
                'heading' => 'Fotos',
                'refused' => 'No se pudo quitar la ubicación de esta foto, así que no se envió.',
                'options' => [
                    'location' => [
                        'label' => 'Quitar la ubicación de las fotos',
                        'description' => 'Si está activado, antes de enviar una foto se quitan el lugar donde se tomó y los datos de la cámara. Si está desactivado, tus fotos se envían tal cual, sin reducirse y con el lugar donde se tomaron.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Confirmaciones de lectura',
                'options' => [
                    'share' => [
                        'label' => 'Compartir la hora de mi última lectura',
                        'description' => 'Si desactivas esta opción, :app no enviará a otras personas la hora a la que leíste un chat por última vez. Tu recuento de mensajes sin leer no cambiará.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Nuevo grupo',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Requiere respuesta',
        'mark' => 'Pedir respuesta',
        'unmark' => 'Quitar marca de respuesta',
        'owed' => 'Espera tu respuesta',
    ],
];
