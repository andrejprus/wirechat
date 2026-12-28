<?php

return [
    'hint' => 'Para cambiar el correo o restablecer la verificación en dos pasos se necesita su propia contraseña.',
    'email_changed' => [
        'subject' => 'Se ha cambiado el correo de su cuenta',
        'line' => 'Un administrador cambió la dirección de correo de su cuenta y cerró todas sus sesiones. Si no lo esperaba, contacte con soporte.',
    ],
    'two_factor_reset' => [
        'subject' => 'Se ha restablecido la verificación en dos pasos',
        'line' => 'Un administrador restableció la verificación en dos pasos de su cuenta y cerró todas sus sesiones. Si no lo esperaba, cambie su contraseña y contacte con soporte.',
    ],
    'two_factor_attempts' => [
        'subject' => 'Códigos de verificación erróneos repetidos',
        'line' => 'Se introdujo su contraseña y después muchos códigos de verificación erróneos. Si no fue usted, cambie su contraseña ahora.',
    ],
    'sign_in_locked' => [
        'subject' => 'El acceso a tu cuenta está bloqueado temporalmente',
        'line' => 'Se han introducido muchas contraseñas incorrectas para tu cuenta desde distintos lugares, así que el acceso desde dispositivos nuevos se ha pausado unos minutos. Los dispositivos que ya usaste no se ven afectados. Si no fuiste tú, cambia tu contraseña.',
    ],
    'password_changed' => [
        'subject' => 'Se ha cambiado tu contraseña',
        'line' => 'Se ha cambiado la contraseña de tu cuenta. Si no fuiste tú, crea una nueva ahora y contacta con el soporte.',
    ],
    'two_factor_enabled' => [
        'subject' => 'Se ha activado la verificación en dos pasos',
        'line' => 'La verificación en dos pasos ya está activada en tu cuenta. Si no fuiste tú, contacta con el soporte.',
    ],
    'two_factor_disabled' => [
        'subject' => 'Se ha desactivado la verificación en dos pasos',
        'line' => 'La verificación en dos pasos ya está desactivada en tu cuenta. Si no fuiste tú, cambia tu contraseña y contacta con el soporte.',
    ],
];
