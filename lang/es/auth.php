<?php

return [
    'login' => [
        'title' => 'Iniciar sesión',
        'submit' => 'Iniciar sesión',
        'remember' => 'Mantener la sesión iniciada',
        'forgot' => '¿Has olvidado tu contraseña?',
        'no_account' => '¿Aún no tienes cuenta?',
    ],
    'register' => [
        'title' => 'Crear cuenta',
        'submit' => 'Crear cuenta',
        'have_account' => '¿Ya tienes cuenta?',
    ],
    'forgot' => [
        'title' => '¿Has olvidado tu contraseña?',
        'intro' => 'Introduce tu correo electrónico y te enviaremos un enlace para crear una nueva contraseña.',
        'submit' => 'Enviar enlace de restablecimiento',
        'sent' => 'Si hay una cuenta asociada a esta dirección, te hemos enviado un enlace para restablecer la contraseña.',
    ],
    'reset' => [
        'title' => 'Crear una nueva contraseña',
        'submit' => 'Guardar contraseña',
        'done' => 'Se ha cambiado tu contraseña. Ya puedes iniciar sesión.',
        'again' => 'Solicitar otro enlace',
    ],
    'verify' => [
        'title' => 'Verifica tu correo electrónico',
        'intro' => 'Necesitamos comprobar que :email es tu dirección. Abre el enlace que te hemos enviado por correo para acceder a tus chats.',
        'resend' => 'Volver a enviar el enlace',
        'sent' => 'Te hemos enviado un enlace de verificación por correo electrónico.',
        'mail' => [
            'subject' => 'Verifica tu dirección de correo electrónico',
            'intro' => 'Pulsa el botón para confirmar tu dirección de correo y empezar a chatear.',
            'action' => 'Verificar correo',
            'expires' => 'Este enlace caduca en :count minutos.',
            'ignore' => 'Si no has creado ninguna cuenta, puedes ignorar este correo.',
        ],
    ],
    'language' => 'Idioma',
    'back' => 'Volver al inicio de sesión',
    'show_password' => 'Mostrar contraseña',
    'logout' => 'Cerrar sesión',
    'fields' => [
        'name' => 'Nombre',
        'email' => 'Correo electrónico',
        'password' => 'Contraseña',
        'new_password' => 'Nueva contraseña',
        'password_confirmation' => 'Confirmar contraseña',
    ],
    'errors' => [
        'failed' => 'El correo electrónico o la contraseña son incorrectos.',
        'throttle' => 'Demasiados intentos. Vuelve a intentarlo en :seconds segundos.',
        'reset' => 'El enlace para restablecer la contraseña no es válido o ha caducado.',
    ],
    'validation' => [
        'required' => 'Rellena el campo «:attribute».',
        'string' => 'El campo «:attribute» debe contener texto.',
        'email' => 'Introduce una dirección de correo válida.',
        'max' => [
            'string' => 'El campo «:attribute» no puede superar los :max caracteres.',
        ],
        'min' => [
            'string' => 'El campo «:attribute» debe tener al menos :min caracteres.',
        ],
        'confirmed' => 'Las contraseñas no coinciden.',
        'unique' => 'El valor del campo «:attribute» ya está registrado.',
    ],
    'attributes' => [
        'name' => 'nombre',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'token' => 'enlace de restablecimiento',
    ],
    'mail' => [
        'subject' => 'Restablece tu contraseña',
        'greeting' => 'Hola, :name:',
        'intro' => 'Has recibido este correo porque se ha solicitado restablecer la contraseña de tu cuenta.',
        'action' => 'Restablecer contraseña',
        'expires' => 'Este enlace caduca en :count minutos y solo se puede usar una vez.',
        'ignore' => 'Si no has solicitado restablecer la contraseña, puedes ignorar este correo.',
    ],
];
