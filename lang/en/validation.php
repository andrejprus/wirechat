<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Laravel Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default  error messages used by
    | the Laravel validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */
    'file' => ':attribute: choose a file.',
    'image' => ':attribute: choose a picture.',
    'required' => 'The :attribute field is required.',
    'max' => [
        'array' => ':attribute: no more than :max at a time.',
        'file' => ':attribute: the file is too large. The limit is :max KB.',
        'numeric' => 'The :attribute field must not be greater than :max.',
        'string' => 'The :attribute field must not be greater than :max characters.',
    ],
    'string' => ':attribute: enter text.',
    'integer' => ':attribute: enter a whole number.',
    'between' => [
        'numeric' => ':attribute: must be between :min and :max.',
    ],
    'in' => ':attribute: the chosen value is not allowed.',
    'enum' => ':attribute: the chosen value is not allowed.',
    'email' => ':attribute: enter a valid email address.',
    'date' => ':attribute: enter a valid date.',
    'date_format' => ':attribute: use the format :format.',
    'regex' => ':attribute: the format is not valid.',
    'after' => ':attribute: must be later than :date.',
    'after_or_equal' => ':attribute: must be :date or later.',
    'exists' => ':attribute: no such record was found.',
    'boolean' => ':attribute: must be yes or no.',
    'array' => ':attribute: the value is not valid.',
    'required_unless' => ':attribute: this field is required.',
    'unique' => ':attribute: this value is already taken.',
    'dimensions' => ':attribute: the picture dimensions are not allowed.',
    'min' => [
        'numeric' => ':attribute: must be at least :min.',
        'string' => ':attribute: enter at least :min characters.',
        'array' => ':attribute: choose at least :min.',
    ],
    'uploaded' => ':attribute: upload failed, try again.',
    'prohibited' => ':attribute: this field must stay empty.',
    'mimes' => ':attribute: this file type is not allowed. Allowed types: :values.',

    'password' => [
        'mixed' => 'The :attribute field must contain at least one uppercase and one lowercase letter.',
        'numbers' => 'The :attribute field must contain at least one number.',
        'symbols' => 'The :attribute field must contain at least one symbol.',
    ],
    'timezone' => 'The :attribute field must be a valid time zone.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [],

];
