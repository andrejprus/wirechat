<?php

return [
    'login' => [
        'title' => 'Iniciar sessão',
        'submit' => 'Iniciar sessão',
        'remember' => 'Manter a sessão iniciada',
        'forgot' => 'Esqueceste-te da palavra-passe?',
        'no_account' => 'Ainda não tens conta?',
    ],
    'register' => [
        'title' => 'Criar conta',
        'submit' => 'Criar conta',
        'have_account' => 'Já tens conta?',
    ],
    'forgot' => [
        'title' => 'Esqueceste-te da palavra-passe?',
        'intro' => 'Introduz o teu endereço de email e enviamos-te uma ligação para definires uma nova palavra-passe.',
        'submit' => 'Enviar ligação de reposição',
        'sent' => 'Se houver uma conta associada a este endereço, enviámos-te uma ligação para repores a palavra-passe.',
    ],
    'reset' => [
        'title' => 'Definir uma nova palavra-passe',
        'submit' => 'Guardar palavra-passe',
        'done' => 'A tua palavra-passe foi alterada. Já podes iniciar sessão.',
        'again' => 'Pedir uma nova ligação',
    ],
    'verify' => [
        'title' => 'Confirma o teu email',
        'intro' => 'Precisamos de confirmar que o endereço :email é teu. Abre a ligação que te enviámos por email para acederes às tuas conversas.',
        'resend' => 'Reenviar ligação',
        'sent' => 'Enviámos-te uma ligação de confirmação por email.',
        'mail' => [
            'subject' => 'Confirma o teu endereço de email',
            'intro' => 'Clica no botão para confirmares o teu endereço de email e começares a conversar.',
            'action' => 'Confirmar email',
            'expires' => 'Esta ligação expira dentro de :count minutos.',
            'ignore' => 'Se não criaste uma conta, podes ignorar este email.',
        ],
    ],
    'language' => 'Idioma',
    'back' => 'Voltar ao início de sessão',
    'show_password' => 'Mostrar palavra-passe',
    'logout' => 'Terminar sessão',
    'fields' => [
        'name' => 'Nome',
        'email' => 'Email',
        'password' => 'Palavra-passe',
        'new_password' => 'Nova palavra-passe',
        'password_confirmation' => 'Confirmar palavra-passe',
    ],
    'errors' => [
        'failed' => 'O email ou a palavra-passe estão incorretos.',
        'throttle' => 'Demasiadas tentativas. Volta a tentar dentro de :seconds segundos.',
        'reset' => 'A ligação para repor a palavra-passe é inválida ou já expirou.',
    ],
    'validation' => [
        'required' => 'Preenche o campo «:attribute».',
        'string' => 'O campo «:attribute» tem de conter texto.',
        'email' => 'Introduz um endereço de email válido.',
        'max' => [
            'string' => 'O campo «:attribute» pode ter, no máximo, :max caracteres.',
        ],
        'min' => [
            'string' => 'O campo «:attribute» tem de ter, pelo menos, :min caracteres.',
        ],
        'confirmed' => 'As palavras-passe não coincidem.',
        'unique' => 'O valor do campo «:attribute» já está registado.',
    ],
    'attributes' => [
        'name' => 'nome',
        'email' => 'endereço de email',
        'password' => 'palavra-passe',
        'token' => 'ligação de reposição',
    ],
    'mail' => [
        'subject' => 'Repõe a tua palavra-passe',
        'greeting' => 'Olá, :name!',
        'intro' => 'Recebeste este email porque foi pedida a reposição da palavra-passe da tua conta.',
        'action' => 'Repor palavra-passe',
        'expires' => 'Esta ligação expira dentro de :count minutos e só pode ser usada uma vez.',
        'ignore' => 'Se não pediste a reposição da palavra-passe, podes ignorar este email.',
    ],
];
