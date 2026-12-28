<?php

return [
    'file' => 'El campo «:attribute» debe contener un archivo.',
    'image' => 'El campo «:attribute» debe contener una imagen.',
    'required' => 'El campo «:attribute» es obligatorio.',
    'max' => [
        'array' => 'Número máximo de elementos en «:attribute»: :max.',
        'file' => 'Tamaño máximo del archivo en «:attribute»: :max kB.',
        'numeric' => 'El valor del campo «:attribute» no puede ser mayor que :max.',
        'string' => 'Número máximo de caracteres en «:attribute»: :max.',
    ],
    'string' => ':attribute: introduzca texto.',
    'integer' => ':attribute: introduzca un número entero.',
    'between' => [
        'numeric' => ':attribute: debe estar entre :min y :max.',
    ],
    'in' => ':attribute: el valor elegido no está permitido.',
    'email' => ':attribute: introduzca un correo válido.',
    'date' => ':attribute: introduzca una fecha válida.',
    'date_format' => ':attribute: use el formato :format.',
    'regex' => ':attribute: el formato no es válido.',
    'after' => ':attribute: debe ser posterior a :date.',
    'after_or_equal' => ':attribute: debe ser :date o posterior.',
    'exists' => ':attribute: no se encontró ese registro.',
    'boolean' => ':attribute: debe ser sí o no.',
    'array' => ':attribute: el valor no es válido.',
    'required_unless' => ':attribute: este campo es obligatorio.',
    'unique' => ':attribute: este valor ya está en uso.',
    'dimensions' => ':attribute: las dimensiones de la imagen no están permitidas.',
    'min' => [
        'numeric' => ':attribute: debe ser como mínimo :min.',
        'string' => ':attribute: introduzca al menos :min caracteres.',
        'array' => ':attribute: elija al menos :min.',
    ],
    'mimes' => 'Tipos de archivo permitidos en el campo «:attribute»: :values.',
    'custom' => [],
];
