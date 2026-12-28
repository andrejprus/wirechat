<?php

return [
    'nav' => [
        'appeals' => 'Contestações',
        'journal' => 'Registo',
        'signins' => 'Inícios de sessão',
    ],
    'filters' => [
        'all' => 'Todos',
        'from' => 'De',
        'to' => 'Até',
        'export' => 'Exportar CSV',
        'journal_search' => 'Pesquisar por pessoa, objeto ou IP',
        'signins_search' => 'Pesquisar por e-mail ou IP',
    ],
    'columns' => [
        'number' => 'Número',
        'time' => 'Hora',
        'actor' => 'Quem',
        'action' => 'Ação',
        'subject' => 'Objeto',
        'number_of_subject' => 'Número do objeto',
        'reason' => 'Motivo',
        'before' => 'Antes',
        'after' => 'Depois',
        'ip' => 'Endereço IP',
        'device' => 'Dispositivo',
        'result' => 'Resultado',
    ],
    'actions' => [
        'user_edited' => 'Conta editada',
        'user_verified' => 'Email confirmado por um administrador',
        'reset_sent' => 'Ligação de reposição enviada',
        'verification_sent' => 'Email de confirmação enviado',
        'user_restricted' => 'Utilizador restringido',
        'user_unrestricted' => 'Restrição do utilizador levantada',
        'group_blocked' => 'Grupo restringido',
        'group_unblocked' => 'Restrição do grupo levantada',
        'appeal_decided' => 'Contestação decidida',
        'user_blocked' => 'Utilizador bloqueado',
        'user_unblocked' => 'Utilizador desbloqueado',
        'group_deleted' => 'Grupo eliminado',
    ],
    'signins' => [
        'success' => 'Sessão iniciada',
        'failed' => 'Tentativa falhada',
    ],
];
