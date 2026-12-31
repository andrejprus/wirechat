<?php

return [

    'labels' => [
        'tampered' => 'No se puede mostrar este mensaje: no ha superado la comprobación de seguridad.',
        'self_read_only' => 'Mensajes guardados es un almacén: reenvía aquí los mensajes que quieras conservar.',
        'writing_unavailable' => 'Todavía no se puede escribir en esta vista.',
        'only_admins_can_send' => 'Solo los administradores pueden enviar mensajes',
        'video_unsupported' => 'Tu navegador no admite vídeos HTML5.',
        'validation_error' => 'Error de validación: :error',
        'upload_failed' => 'No se ha podido subir el archivo.',
        'this_app' => 'esta aplicación',
        'edited' => 'editado',
        'message_actions' => 'Acciones del mensaje',
        'you_replied_to_yourself' => 'Has respondido a tu propio mensaje',
        'participant_replied_to_you' => ':sender te ha respondido',
        'participant_replied_to_themself' => ':sender ha respondido a su propio mensaje',
        'participant_replied_other_participant' => ':sender ha respondido a :receiver',
        'you' => 'Tú',
        'user' => 'Usuario',
        'replying_to' => 'Respondiendo a :participant',
        'replying_to_yourself' => 'Respondiendo a tu propio mensaje',
        'attachment' => 'Archivo adjunto',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Mensaje',
            'placeholder' => 'Mensaje',
        ],
        'media' => [
            'label' => 'Multimedia',
            'placeholder' => 'Multimedia',
        ],
        'files' => [
            'label' => 'Archivos',
            'placeholder' => 'Archivos',
        ],
    ],

    'message_groups' => [
        'today' => 'Hoy',
        'yesterday' => 'Ayer',
    ],

    'date_formats' => [
        'date' => 'd/m/Y',
        'date_time' => 'd/m/Y H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Categorías',
        'emojiUnsupportedMessage' => 'Tu navegador no admite emojis en color.',
        'favoritesLabel' => 'Favoritos',
        'loadingMessage' => 'Cargando…',
        'networkErrorMessage' => 'No se han podido cargar los emojis.',
        'regionLabel' => 'Selector de emojis',
        'searchDescription' => 'Cuando aparezcan los resultados, usa las flechas arriba y abajo para desplazarte y pulsa Intro para elegir.',
        'searchLabel' => 'Buscar',
        'searchResultsLabel' => 'Resultados de búsqueda',
        'skinToneDescription' => 'Con el menú abierto, usa las flechas arriba y abajo para desplazarte y pulsa Intro para elegir.',
        'skinToneLabel' => 'Elegir tono de piel (actual: {skinTone})',
        'skinTonesLabel' => 'Tonos de piel',
        'skinTones' => [
            'Predeterminado',
            'Claro',
            'Medio claro',
            'Medio',
            'Medio oscuro',
            'Oscuro',
        ],
        'categories' => [
            'custom' => 'Personalizados',
            'smileys-emotion' => 'Caras y emoticonos',
            'people-body' => 'Personas y cuerpo',
            'animals-nature' => 'Animales y naturaleza',
            'food-drink' => 'Comida y bebida',
            'travel-places' => 'Viajes y lugares',
            'activities' => 'Actividades',
            'objects' => 'Objetos',
            'symbols' => 'Símbolos',
            'flags' => 'Banderas',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Copiar',
            'success_message' => 'Mensaje copiado',
            'prompt' => 'Copiar mensaje',
        ],
        'download_attachment' => [
            'label' => 'Descargar',
        ],
        'edit_message' => [
            'label' => 'Editar',
            'heading' => 'Editar mensaje',
            'save' => 'Guardar',
            'cancel' => 'Cancelar',
        ],
        'react' => [
            'label' => 'Reaccionar con :emoji',
        ],
        'open_group_info' => [
            'label' => 'Información del grupo',
        ],
        'open_chat_info' => [
            'label' => 'Información del chat',
        ],
        'close_chat' => [
            'label' => 'Cerrar chat',
        ],
        'clear_chat' => [
            'label' => 'Borrar historial del chat',
            'confirmation_message' => '¿Quieres borrar el historial del chat? Solo se borrará para ti. Los demás participantes seguirán viendo los mensajes.',
        ],
        'delete_chat' => [
            'label' => 'Eliminar chat',
            'confirmation_message' => '¿Quieres eliminar este chat? Solo se eliminará para ti. Los demás participantes seguirán viendo el chat.',
        ],
        'delete_for_everyone' => [
            'label' => 'Eliminar para todos',
            'confirmation_message' => '¿Quieres continuar?',
        ],
        'delete_for_me' => [
            'label' => 'Eliminar para mí',
            'confirmation_message' => '¿Quieres continuar?',
        ],
        'delete_message' => [
            'label' => 'Eliminar',
            'heading' => '¿Eliminar el mensaje?',
            'heading_many' => '¿Eliminar los mensajes seleccionados?',
            'also_for' => 'Eliminar también para :name',
            'cancel' => 'Cancelar',
            'confirm' => 'Eliminar',
            'deleted_quote' => 'Mensaje eliminado',
        ],
        'forward' => [
            'label' => 'Reenviar',
            'select' => 'Seleccionar',
            'from' => 'Reenviado de',
            'heading' => 'Reenviar mensajes (:count)',
            'search' => 'Buscar chats y personas',
            'saved' => 'Mensajes guardados',
            'hide_name' => 'Ocultar el nombre del remitente',
            'hide_captions' => 'Ocultar los pies de foto',
            'comment' => 'Añadir un comentario',
            'send' => 'Enviar',
            'sent' => 'Reenviado. Chats: :count',
            'file_failed' => 'No se ha reenviado: este servidor no ha podido procesar uno de los archivos.',
            'cancel' => 'Cancelar',
            'selected' => 'Seleccionados:',
        ],
        'quote' => [
            'label' => 'Citar',
            'heading' => 'Selecciona la parte que quieres citar',
            'confirm' => 'Citar selección',
            'cancel' => 'Cancelar',
            'jump' => 'Ver el mensaje citado',
        ],
        'reply' => [
            'label' => 'Responder',
        ],
        'exit_group' => [
            'label' => 'Salir del grupo',
            'confirmation_message' => '¿Quieres salir de este grupo?',
        ],
        'upload_file' => [
            'label' => 'Archivo',
        ],
        'upload_media' => [
            'label' => 'Fotos y vídeos',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'No puedes salir de un chat privado ni de un chat contigo mismo.',
        'owner_cannot_exit_conversation' => 'El propietario no puede salir de la conversación.',
        'rate_limit' => 'Demasiados intentos. Espera un momento antes de volver a intentarlo.',
        'conversation_not_found' => 'No se ha encontrado la conversación.',
        'conversation_id_required' => 'Se necesita el identificador de la conversación.',
        'invalid_conversation_input' => 'Los datos de la conversación no son válidos.',
        'replies_unavailable' => 'No se pueden enviar mensajes en esta conversación.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'El archivo adjunto permanecerá oculto hasta que aceptes la solicitud.',
            'heading' => 'Solicitud de mensaje',
            'description' => 'Abre la conversación y acepta la solicitud para poder responder.',
            'outgoing_notice' => 'Esta solicitud de mensaje sigue pendiente. El destinatario puede leer la conversación antes de unirse.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Aceptar',
            ],
            'dismiss' => [
                'label' => 'Rechazar',
            ],
        ],
        'messages' => [
            'accepted' => 'Solicitud de mensaje aceptada.',
            'dismissed' => 'Solicitud de mensaje rechazada.',
            'accept_required' => 'Acepta esta solicitud antes de enviar mensajes.',
            'unavailable' => 'Ahora mismo no puedes enviar una solicitud de mensaje a esta persona.',
            'pending_limit' => 'Límite de mensajes antes de que se acepte la solicitud: :limit. Mensajes disponibles: :remaining.',
            'some_not_sent' => 'Destinatarios sin contactar: :count. Ahora mismo no se les puede enviar una solicitud de mensaje.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Información del chat',
        ],
        'actions' => [
            'message' => ['label' => 'Mensaje'],
            'search' => ['label' => 'Buscar'],
            'more' => ['label' => 'Más'],
            'delete_chat' => [
                'label' => 'Eliminar chat',
                'confirmation_message' => '¿Quieres eliminar este chat? Solo se eliminará para ti. Los demás participantes seguirán viendo el chat.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Solo se admiten chats privados y chats contigo mismo.',
        ],
    ],

    'group' => [
        'verified' => 'Grupo verificado',
        'announcement' => 'Anuncio',
        'invite_message' => [
            'labels' => [
                'type' => 'Invitación al chat de grupo',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Ver grupo',
                ],
            ],
        ],
        'info' => [
            'heading' => [
                'label' => 'Información del grupo',
            ],
            'labels' => [
                'members' => 'Miembros',
                'add_description' => 'Añadir una descripción del grupo',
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
                'photo' => [
                    'label' => 'Foto',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => '¿Quieres eliminar la foto?',
                ],
                'delete_group' => [
                    'label' => 'Eliminar grupo',
                    'confirmation_message' => '¿Quieres eliminar este grupo?',
                    'helper_text' => 'Para eliminar el grupo, primero debes quitar a todos sus miembros.',
                ],
                'add_members' => [
                    'label' => 'Añadir miembros',
                ],
                'group_permissions' => [
                    'label' => 'Permisos del grupo',
                ],
                'invite_via_link' => [
                    'label' => 'Invitar con el enlace del grupo',
                ],
                'exit_group' => [
                    'label' => 'Salir del grupo',
                    'confirmation_message' => '¿Quieres salir de este grupo?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'No tienes permiso para editar este grupo.',
                'invalid_conversation_type_error' => 'Solo se admiten chats de grupo.',
            ],
        ],
        'members' => [
            'heading' => [
                'label' => 'Miembros',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Buscar',
                    'placeholder' => 'Buscar miembros',
                ],
            ],
            'labels' => [
                'members' => 'Miembros',
                'owner' => 'Propietario',
                'admin' => 'Administrador',
                'no_members_found' => 'No se han encontrado miembros',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Enviarte un mensaje',
                ],
                'send_message_to_member' => [
                    'label' => 'Enviar mensaje a :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Quitar permisos de administrador',
                    'confirmation_message' => '¿Quieres quitarle los permisos de administrador a :member?',
                ],
                'make_admin' => [
                    'label' => 'Nombrar administrador',
                    'confirmation_message' => '¿Quieres nombrar administrador a :member?',
                ],
                'remove_from_group' => [
                    'label' => 'Quitar',
                    'confirmation_message' => '¿Quieres quitar a :member de este grupo?',
                ],
                'block_member' => [
                    'label' => 'Bloquear miembro',
                    'confirmation_message' => '¿Quieres bloquear a :member en este grupo?',
                ],
                'ban_member' => [
                    'label' => 'Bloquear miembro',
                    'confirmation_message' => '¿Quieres bloquear a :member en este grupo?',
                ],
                'past_members' => [
                    'label' => 'Antiguos miembros',
                ],
                'blocked_members' => [
                    'label' => 'Miembros bloqueados',
                ],
                'banned_members' => [
                    'label' => 'Miembros bloqueados',
                ],
                'load_more' => [
                    'label' => 'Cargar más',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Solo se admiten chats de grupo.',
            ],
        ],
        'add_members' => [
            'heading' => [
                'label' => 'Añadir miembros',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Buscar',
                    'placeholder' => 'Buscar',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Guardar',
                ],
                'invite_via_link' => [
                    'label' => 'Invitar al grupo mediante un enlace',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Solo se admiten chats de grupo.',
                'members_limit_error' => 'Número máximo de miembros: :count',
                'member_already_exists' => 'Ya está en el grupo',
                'member_blocked' => 'Bloqueado en este grupo',
                'group_add_privacy_denied' => 'La configuración de privacidad de :member impide que otras personas le añadan a grupos.',
                'group_add_contacts_only' => 'No puedes añadir a :member porque aún no tenéis un chat.',
                'group_add_contacts_only_invite' => 'No puedes añadir a :member porque aún no tenéis un chat. Envíale el enlace de invitación del grupo.',
                'contacts_only_hint' => 'Solo puedes añadir a personas con las que ya chateas.',
                'contacts_only_hint_invite' => 'Solo puedes añadir a personas con las que ya chateas. Las demás pueden unirse con el enlace de invitación.',
                'contacts_only_hint_after_create' => 'Solo puedes añadir a personas con las que ya chateas. Crea el grupo y comparte el enlace de invitación con las demás.',
                'contacts_only_label' => 'Aún no está en tus chats',
            ],
        ],
        'permissions' => [
            'heading' => [
                'label' => 'Permisos',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Buscar',
                    'placeholder' => 'Buscar',
                ],
            ],
            'labels' => [
                'members_can' => 'Los miembros pueden',
                'admins_can' => 'Los administradores pueden',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Editar información del grupo',
                    'helper_text' => 'Incluye el nombre, el icono y la descripción.',
                ],
                'send_messages' => [
                    'label' => 'Enviar mensajes',
                ],
                'add_other_members' => [
                    'label' => 'Añadir a otros miembros',
                ],
                'invite_others_via_link' => [
                    'label' => 'Invitar a otras personas mediante un enlace',
                    'helper_text' => 'Permite a los miembros copiar y enviar el enlace de invitación principal del grupo.',
                ],
                'admin_approval' => [
                    'label' => 'Aprobar nuevos miembros',
                    'helper_text' => 'Exige la aprobación de un administrador para unirse mediante un enlace de invitación.',
                ],
            ],
            'messages' => [],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Enlaces de invitación',
            ],
            'labels' => [
                'description' => 'Cualquier persona con una cuenta podrá abrir uno de estos enlaces y unirse al grupo según tus ajustes de acceso.',
                'primary_link' => 'Enlace principal',
                'admin_approval_enabled' => 'Para unirse al grupo hace falta la aprobación de un administrador.',
                'admin_approval_disabled' => 'Para unirse al grupo no hace falta la aprobación de un administrador.',
                'primary_link_usage_empty' => 'Aún no se ha unido nadie',
                'primary_link_usage_limited' => 'Usos: :usages / :limit',
                'primary_link_usage_total' => 'Personas que se han unido: :usages',
                'group_access' => 'Acceso al grupo',
                'group_access_requires_approval' => 'Quienes abran estos enlaces necesitarán la aprobación de un administrador para unirse.',
                'group_access_open' => 'Quienes abran estos enlaces podrán unirse de inmediato.',
                'join_requests' => 'Solicitudes de acceso',
                'join_requests_helper' => 'Revisa quién ha solicitado unirse a este grupo.',
                'additional_links' => 'Enlaces adicionales',
                'additional_links_helper' => 'Crea enlaces de invitación adicionales con sus propias fechas de caducidad y límites de uso.',
                'additional_link_usage_limited' => 'Usos: :usages / :limit',
                'additional_link_usage_total' => 'Usos: :usages',
                'additional_link_expires' => 'Caduca :time',
                'additional_link_never_expires' => 'No caduca',
                'additional_links_empty' => 'Aún no hay enlaces adicionales. Crea uno para una campaña limitada, una invitación temporal o para dar acceso en privado a nuevos miembros.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Permisos del grupo',
                ],
                'send_via_chat' => [
                    'label' => 'Enviar enlace por chat',
                ],
                'copy_link' => [
                    'label' => 'Copiar enlace',
                ],
                'reset_link' => [
                    'label' => 'Restablecer enlace',
                ],
                'create_new_link' => [
                    'label' => 'Crear enlace nuevo',
                ],
                'load_more' => [
                    'label' => 'Cargar más',
                ],
            ],
            'messages' => [
                'copied_success' => 'Enlace de invitación copiado.',
                'copy_prompt' => 'Copia este enlace',
                'reset_success' => 'Se ha restablecido el enlace de invitación del grupo.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Nuevo enlace de invitación',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Nombre del enlace (opcional)',
                        'helper_text' => 'Solo los administradores pueden ver este nombre.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Validez del enlace',
                    ],
                    'usage' => [
                        'label' => 'Límite de incorporaciones',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 hora',
                        '1_day' => '1 día',
                        '1_week' => '1 semana',
                        'never' => 'Nunca',
                    ],
                    'usage' => [
                        'unlimited' => 'Sin límite',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Se siguen aplicando los ajustes de acceso del grupo. En los grupos públicos se puede entrar de inmediato. En los privados o en los que exigen aprobación se envía una solicitud de acceso.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Crear enlace',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Enlace de invitación creado.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Enlace de invitación',
                ],
                'labels' => [
                    'link' => 'Enlace',
                    'created_by' => 'Enlace creado por',
                    'unknown' => 'Desconocido',
                    'uses' => 'Usos',
                    'limit' => 'Límite',
                    'unlimited' => 'Sin límite',
                    'expires' => 'Caduca',
                    'never' => 'Nunca',
                    'keep_current' => 'Mantener el actual: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Editar enlace',
                    ],
                    'save' => [
                        'label' => 'Guardar cambios',
                    ],
                    'copy_link' => [
                        'label' => 'Copiar enlace',
                    ],
                    'share_link' => [
                        'label' => 'Compartir enlace',
                    ],
                    'revoke' => [
                        'label' => 'Revocar enlace',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Enlace de invitación actualizado.',
                    'limit_too_low' => 'Elige un límite mayor que los usos hasta ahora (:count).',
                    'copied_success' => 'Enlace de invitación copiado.',
                    'copy_prompt' => 'Copia este enlace',
                    'revoke_confirmation' => '¿Quieres revocar este enlace de invitación?',
                    'revoked_success' => 'Enlace de invitación revocado.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Enviar enlace de invitación',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Buscar usuarios',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Enviar',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Únete a :group con este enlace de invitación: :url',
                    'unavailable_left' => ':member salió del grupo y debe abrir personalmente el enlace de invitación para volver a unirse.',
                    'unavailable_removed' => 'Se ha quitado a :member del grupo, por lo que no puede recibir un enlace de invitación.',
                    'unavailable_blocked' => 'Se ha bloqueado a :member en el grupo, por lo que no puede recibir un enlace de invitación.',
                    'sent_success' => 'Chats a los que se ha enviado el enlace de invitación: :count.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Te han invitado a un grupo',
                    'group_fallback' => 'Grupo',
                    'invite_title' => 'Invitación al chat de grupo',
                    'members_count' => 'Miembros: :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Cancelar',
                    ],
                    'continue' => [
                        'label' => 'Continuar',
                    ],
                    'join_group' => [
                        'label' => 'Unirse al grupo',
                    ],
                    'request_to_join' => [
                        'label' => 'Solicitar acceso',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Te han invitado a unirte a este grupo en :app.',
                    'join_directly' => 'Puedes unirte al grupo de inmediato con este enlace de invitación.',
                    'request_required' => 'Los administradores deben aprobar a los nuevos miembros antes de que se unan a este grupo.',
                    'request_pending' => 'Tu solicitud de acceso está pendiente de aprobación por los administradores.',
                    'request_submitted' => 'Tu solicitud de acceso se ha enviado a los administradores del grupo.',
                    'join_blocked' => 'Ahora mismo no puedes unirte a este grupo con este enlace de invitación.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Solicitudes de acceso',
                ],
                'labels' => [
                    'description' => 'Revisa y gestiona las solicitudes de acceso al grupo recibidas mediante un enlace de invitación.',
                    'review' => 'Revisar',
                    'summary' => 'solicitud de acceso|solicitudes de acceso',
                    'unknown_user' => 'Usuario desconocido',
                    'requested_at' => 'Solicitud enviada :time',
                    'via_invite_link' => 'mediante enlace de invitación',
                    'empty_state' => 'No hay solicitudes de acceso pendientes.',
                    'count' => ':count solicitud de acceso|:count solicitudes de acceso',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Añadir al grupo',
                    ],
                    'approve_all' => [
                        'label' => 'Aceptar todas',
                        'confirmation_message' => '¿Quieres aceptar todas las solicitudes de acceso pendientes?',
                    ],
                    'dismiss' => [
                        'label' => 'Rechazar',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Cerrar aviso de solicitudes de acceso',
                    ],
                    'dismiss_all' => [
                        'label' => 'Rechazar todas',
                        'confirmation_message' => '¿Quieres rechazar todas las solicitudes de acceso pendientes?',
                    ],
                    'load_more' => [
                        'label' => 'Cargar más',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Solicitudes sin aprobar: :count. El grupo está lleno o el enlace de invitación ya no está activo.',
                    'invite_inactive' => 'El enlace de invitación ya no está activo, por lo que no se puede aprobar la solicitud.',
                    'approved_success' => 'Solicitud de acceso aprobada.',
                    'approved_all_success' => ':count solicitud de acceso aprobada.|:count solicitudes de acceso aprobadas.',
                    'dismissed_success' => 'Solicitud de acceso rechazada.',
                    'dismissed_all_success' => ':count solicitud de acceso rechazada.|:count solicitudes de acceso rechazadas.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Unirse al grupo',
                ],
                'labels' => [
                    'default_group_name' => 'Grupo',
                    'members_count' => ':count miembro|:count miembros',
                    'more_members' => ':count miembro más|:count miembros más',
                    'already_member' => 'Ya eres miembro de este grupo.',
                    'join_blocked' => 'Ahora mismo no puedes unirte a este grupo con esta invitación.',
                    'pending_review' => 'Tu solicitud de acceso ya está pendiente de revisión por los administradores.',
                    'requires_approval' => 'Los nuevos miembros necesitan la aprobación de un administrador para unirse al grupo.',
                    'open_access' => 'Puedes unirte al grupo de inmediato.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Cancelar',
                    ],
                    'open_group' => [
                        'label' => 'Abrir grupo',
                    ],
                    'request_pending' => [
                        'label' => 'Solicitud pendiente',
                    ],
                    'request_to_join' => [
                        'label' => 'Solicitar acceso',
                    ],
                    'join_group' => [
                        'label' => 'Unirse al grupo',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Este enlace de invitación ya no está activo.',
                    'join_blocked' => 'Ahora mismo no puedes unirte a este grupo con esta invitación.',
                    'pending_request' => 'Tu solicitud de acceso ya está pendiente.',
                    'request_sent' => 'Tu solicitud de acceso se ha enviado a los administradores.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Antiguos miembros',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Buscar antiguos miembros',
                ],
            ],
            'labels' => [
                'no_results' => 'No se han encontrado antiguos miembros',
                'reason_left' => 'Salió del grupo',
                'reason_removed' => 'Un administrador retiró a esta persona del grupo',
                'reason_blocked' => 'Un administrador bloqueó a esta persona',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Miembros bloqueados',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Buscar miembros bloqueados',
                ],
            ],
            'labels' => [
                'no_results' => 'No se han encontrado miembros bloqueados',
                'helper' => 'Los miembros bloqueados no pueden volver a unirse hasta que se les desbloquee.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Desbloquear',
                    'confirmation_message' => '¿Quieres desbloquear a :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member puede volver a unirse al grupo con un enlace de invitación.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Miembros bloqueados',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Buscar miembros bloqueados',
                ],
            ],
            'labels' => [
                'no_results' => 'No se han encontrado miembros bloqueados',
                'helper' => 'Los miembros bloqueados no pueden volver a unirse hasta que se les desbloquee.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Desbloquear',
                    'confirmation_message' => '¿Quieres desbloquear a :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member puede volver a unirse al grupo con un enlace de invitación.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'Cargando…',
        'unread_count' => 'Número de mensajes sin leer',
        'unread_dot' => 'Hay mensajes sin leer',
        'disappearing' => 'Mensajes temporales',
        'close' => 'Cerrar',
        'back' => 'Atrás',
        'message' => 'Mensaje',
        'chat_options' => 'Opciones del chat',
        'more_options' => 'Más opciones',
        'new_chat' => 'Nuevo chat',
        'home' => 'Inicio',
        'emoji' => 'Elegir emoji',
        'attach' => 'Adjuntar',
        'send' => 'Enviar',
        'send_like' => 'Enviar un «Me gusta»',
        'remove_upload' => 'Quitar :file',
        'cancel_reply' => 'Cancelar respuesta',
        'play' => 'Reproducir',
        'pause' => 'Pausar',
        'mute' => 'Silenciar',
        'download' => 'Descargar :file',
        'add_media' => 'Añadir fotos y vídeos',
        'add_files' => 'Añadir archivos',
        'group_photo' => 'Foto del grupo',
        'delete_photo' => 'Eliminar foto',
        'edit_group_name' => 'Editar nombre del grupo',
        'save_group_name' => 'Guardar nombre del grupo',
        'edit_description' => 'Editar descripción',
        'save_description' => 'Guardar descripción',
        'link_options' => 'Opciones del enlace',
        'link_name' => 'Nombre del enlace',
        'remove_member' => 'Quitar a :member',
        'member_actions' => 'Acciones para :member',
        'search_conversations' => 'Buscar conversaciones',
    ],

    'recording' => [
        'delete_question' => '¿Eliminar esta grabación?',
        'keep' => 'Conservar',
        'voice_message' => 'Mensaje de voz',
        'video_message' => 'Mensaje de video',
        'record_voice' => 'Grabar un mensaje de voz',
        'record_video' => 'Grabar un mensaje de video',
        'recorder' => 'Grabadora',
        'starting' => 'Permite el acceso para continuar…',
        'recording' => 'Grabando',
        'paused' => 'En pausa',
        'sending' => 'Enviando…',
        'start' => 'Empezar a grabar',
        'pause' => 'Pausar',
        'resume' => 'Reanudar',
        'stop' => 'Detener',
        'retake' => 'Grabar de nuevo',
        'delete' => 'Eliminar',
        'send' => 'Enviar',
        'preview' => 'Escucha o mira antes de enviar',
        'live_preview' => 'Vista previa de la cámara',
        'camera_label' => 'Cámara',
        'microphone_label' => 'Micrófono',
        'camera' => 'Cámara :number',
        'microphone' => 'Micrófono :number',
        'seek' => 'Buscar posición',
        'fullscreen' => 'Pantalla completa',
        'audio_unsupported' => 'Tu navegador no puede reproducir este audio.',
        'denied' => 'Se denegó el acceso a la cámara o al micrófono. Permítelo en los ajustes del navegador.',
        'no_device' => 'No hay cámara ni micrófono disponibles.',
        'unsupported' => 'Tu navegador no permite grabar.',
        'insecure' => 'Para grabar se necesita una conexión segura (HTTPS).',
        'failed' => 'No se pudo enviar la grabación. Inténtalo de nuevo.',
        'too_large' => 'El video supera los :size MB.',
        'too_long' => 'El video dura más de :seconds segundos.',
        'unavailable' => 'Este servidor no puede recibir mensajes de voz ni de video.',
    ],

    'drop' => [
        'here' => 'Suelta aquí los archivos para adjuntarlos',
        'busy' => 'Espera a que termine la subida actual.',
        'unavailable' => 'Aquí no puedes adjuntar archivos.',
    ],
    'important' => [
        'mark' => 'Marcar como importante',
        'unmark' => 'Quitar marca',
        'badge' => 'Importante',
        'title' => 'Mensajes importantes',
        'empty' => 'Aquí aparecen los mensajes que marques como importantes. Solo tú puedes verlos.',
        'more' => 'Mostrar más',
    ],

    'pins' => [
        'title' => 'Mensaje fijado',
        'pin' => 'Fijar',
        'unpin' => 'Desfijar',
        'all' => 'Mensajes fijados',
        'close' => 'Cerrar',
        'unpin_all' => 'Desfijar todos',
        'heading' => '¿Fijar este mensaje?',
        'also_for' => 'Fijar también para :name',
        'cancel' => 'Cancelar',
        'you_pinned' => 'Has fijado un mensaje',
        'pinned_by' => ':name ha fijado un mensaje',
        'line' => 'Mensaje fijado',
    ],

    'reactions' => [
        'more' => 'Más reacciones',
        'title' => 'Reacciones',
        'quick' => 'Reacción con doble toque',
        'change' => 'Cambiar',
        'choose' => 'Elige tu reacción de doble toque',
        'off' => 'Desactivada',
        'close' => 'Cerrar',
    ],

    'read_info' => [
        'today' => 'Leído: hoy a las :time',
        'yesterday' => 'Leído: ayer a las :time',
        'on' => 'Leído: :date a las :time',
        'read' => 'Leído',
        'seen_by' => 'Visto por: :count',
    ],

    'search' => [
        'title' => 'Buscar mensajes',
        'placeholder' => 'Buscar',
        'close' => 'Cerrar',
        'older' => 'Resultado anterior',
        'newer' => 'Resultado siguiente',
        'counter' => ':current de :total',
        'none' => 'No se encontró nada',
        'from' => 'De',
        'members' => 'Buscar miembros',
        'anyone' => 'Todos',
        'calendar' => 'Ir a la fecha',
        'previous_month' => 'Mes anterior',
        'next_month' => 'Mes siguiente',
        'list' => 'Ver como lista',
        'more' => 'Cargar más',
        'all' => 'Todo',
        'media' => 'Multimedia',
        'files' => 'Archivos',
        'links' => 'Enlaces',
        'music' => 'Música',
        'voice' => 'Voz',
        'shared' => 'Contenido compartido',
        'date' => 'Fecha',
        'show_in_chat' => 'Ver en el chat',
        'download' => 'Descargar',
        'file_name' => 'Buscar por nombre de archivo',
        'hint' => 'Escribe para buscar en tus mensajes',
    ],

    'calendar' => [
        'choose_month' => 'Elegir mes y año',
        'previous_year' => 'Año anterior',
        'next_year' => 'Año siguiente',
        'clear' => 'Borrar fecha',
    ],

    'chat_menu' => [
        'no_reply' => 'No hace falta responder',
        'open' => 'Abrir',
        'read' => 'Marcar como leído',
        'unread' => 'Marcar como no leído',
        'info' => 'Información',
        'cancel' => 'Cancelar',
    ],

    'mute' => [
        'mute' => 'Silenciar notificaciones',
        'unmute' => 'Activar notificaciones',
        'muted' => 'Silenciado',
        'mentions' => 'Las menciones a ti siguen avisando.',
        'hour' => 'Durante 1 hora',
        'hours' => 'Durante 8 horas',
        'week' => 'Durante 1 semana',
        'forever' => 'Hasta que las active',
    ],

    'history' => [
        'unread' => 'Mensajes no leídos',
        'first_unread' => 'Primer mensaje no leído',
        'latest' => 'Ir a los mensajes más recientes',
        'latest_new' => 'Ir a los mensajes más recientes (:count nuevos)',
    ],

    'reorder' => [
        'earlier' => 'Mover :file antes',
        'later' => 'Mover :file después',
        'moved' => ':file movido a la posición :position de :total',
    ],

    'next_unread' => [
        'pull' => 'Desliza hacia arriba para el siguiente chat sin leer',
        'release' => 'Suelta para abrir el siguiente chat',
        'none' => 'No hay más chats sin leer',
    ],

    'mentions' => [
        'label' => 'Mencionar a un miembro',
    ],
];
