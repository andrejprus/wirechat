<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Não permitir que me encontrem pelo número de telefone',
            'description' => 'Ativado por predefinição: os números não podem ser verificados aqui, pois não são enviados SMS. Desative para ser encontrado pelo número completo. Um número indicado em duas contas não encontra nenhuma.',
        ],
        'hide_email' => [
            'label' => 'Não permitir que me encontrem pelo endereço de e-mail',
            'description' => 'Quando ativado, procurar o seu endereço completo não o encontra. O nome e o nome de utilizador continuam a funcionar. O início de sessão e a reposição da palavra-passe não mudam.',
        ],
    ],
    'phone' => [
        'label' => 'Número de telefone',
        'hint' => 'Opcional. Comece com + e o indicativo do país (:code). Os outros nunca o veem. Guarde o campo vazio para o remover.',
        'format' => 'Introduza o número completo, começando com + e o indicativo do país.',
        'too_many' => 'Mudou o número demasiadas vezes. Tente amanhã.',
        'save' => 'Guardar número',
        'saved' => 'Número de telefone guardado.',
        'removed' => 'Número de telefone removido.',
    ],
];
