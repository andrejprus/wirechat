<?php

return [
    'nav' => [
        'appeals' => 'Apelaciones',
        'journal' => 'Registro',
        'signins' => 'Accesos',
    ],
    'filters' => [
        'all' => 'Todos',
        'from' => 'Desde',
        'to' => 'Hasta',
        'export' => 'Exportar CSV',
        'journal_search' => 'Buscar por persona, objeto o IP',
        'signins_search' => 'Buscar por correo o IP',
    ],
    'columns' => [
        'number' => 'Número',
        'time' => 'Hora',
        'actor' => 'Quién',
        'action' => 'Acción',
        'subject' => 'Objeto',
        'number_of_subject' => 'Número del objeto',
        'reason' => 'Motivo',
        'before' => 'Antes',
        'after' => 'Después',
        'ip' => 'Dirección IP',
        'device' => 'Dispositivo',
        'result' => 'Resultado',
    ],
    'actions' => [
        'user_edited' => 'Cuenta editada',
        'user_verified' => 'Correo confirmado por un administrador',
        'reset_sent' => 'Enlace de restablecimiento enviado',
        'verification_sent' => 'Correo de confirmación enviado',
        'user_restricted' => 'Usuario restringido',
        'user_unrestricted' => 'Restricción del usuario levantada',
        'group_blocked' => 'Grupo restringido',
        'group_unblocked' => 'Restricción del grupo levantada',
        'appeal_decided' => 'Apelación resuelta',
        'user_blocked' => 'Usuario bloqueado',
        'user_unblocked' => 'Usuario desbloqueado',
        'group_deleted' => 'Grupo eliminado',
    ],
    'signins' => [
        'success' => 'Acceso correcto',
        'failed' => 'Intento fallido',
    ],
];
