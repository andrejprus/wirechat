<?php

return [
    'file' => 'O campo «:attribute» tem de conter um ficheiro.',
    'image' => 'O campo «:attribute» tem de conter uma imagem.',
    'required' => 'O campo «:attribute» é obrigatório.',
    'max' => [
        'array' => 'Número máximo de elementos em «:attribute»: :max.',
        'file' => 'O ficheiro do campo «:attribute» não pode exceder :max kB.',
        'numeric' => 'O valor do campo «:attribute» não pode ser superior a :max.',
        'string' => 'Número máximo de caracteres em «:attribute»: :max.',
    ],
    'string' => ':attribute: introduza texto.',
    'integer' => ':attribute: introduza um número inteiro.',
    'between' => [
        'numeric' => ':attribute: tem de estar entre :min e :max.',
    ],
    'in' => ':attribute: o valor escolhido não é permitido.',
    'email' => ':attribute: introduza um endereço de e-mail válido.',
    'date' => ':attribute: introduza uma data válida.',
    'date_format' => ':attribute: use o formato :format.',
    'regex' => ':attribute: o formato não é válido.',
    'after' => ':attribute: tem de ser posterior a :date.',
    'after_or_equal' => ':attribute: tem de ser :date ou posterior.',
    'exists' => ':attribute: não foi encontrado esse registo.',
    'boolean' => ':attribute: tem de ser sim ou não.',
    'array' => ':attribute: o valor não é válido.',
    'required_unless' => ':attribute: este campo é obrigatório.',
    'unique' => ':attribute: este valor já está em uso.',
    'dimensions' => ':attribute: as dimensões da imagem não são permitidas.',
    'min' => [
        'numeric' => ':attribute: tem de ser pelo menos :min.',
        'string' => ':attribute: introduza pelo menos :min caracteres.',
        'array' => ':attribute: escolha pelo menos :min.',
    ],
    'mimes' => 'Tipos de ficheiro permitidos no campo «:attribute»: :values.',
    'custom' => [],
];
