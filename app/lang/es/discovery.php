<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'No permitir que me encuentren por mi número de teléfono',
            'description' => 'Activado de forma predeterminada: aquí no se pueden verificar números porque no se envían SMS. Desactívalo para que te encuentren por tu número completo. Un número indicado en dos cuentas no encuentra ninguna.',
        ],
        'hide_email' => [
            'label' => 'No permitir que me encuentren por mi correo electrónico',
            'description' => 'Si está activado, buscar tu dirección completa no te encuentra. El nombre y el nombre de usuario siguen funcionando. El inicio de sesión y el restablecimiento de contraseña no cambian.',
        ],
    ],
    'phone' => [
        'label' => 'Número de teléfono',
        'hint' => 'Opcional. Empieza con + y el prefijo del país (:code). Nadie más lo ve. Guarda el campo vacío para eliminarlo.',
        'format' => 'Escribe el número completo, empezando con + y el prefijo del país.',
        'too_many' => 'Has cambiado de número demasiadas veces. Inténtalo mañana.',
        'save' => 'Guardar número',
        'saved' => 'Número de teléfono guardado.',
        'removed' => 'Número de teléfono eliminado.',
    ],
];
