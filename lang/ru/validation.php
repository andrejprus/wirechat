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
    'file' => 'Поле «:attribute» должно содержать файл.',
    'image' => 'Поле «:attribute» должно содержать изображение.',
    'required' => 'Поле «:attribute» обязательно для заполнения.',
    'max' => [
        'array' => 'Максимальное число элементов в поле «:attribute»: :max.',
        'file' => 'Размер файла в поле «:attribute» не должен превышать :max КБ.',
        'numeric' => 'Значение поля «:attribute» не должно превышать :max.',
        'string' => 'Максимальная длина поля «:attribute» (в символах): :max.',
    ],
    'string' => ':attribute: введите текст.',
    'integer' => ':attribute: введите целое число.',
    'between' => [
        'numeric' => ':attribute: должно быть от :min до :max.',
    ],
    'in' => ':attribute: выбранное значение недопустимо.',
    'enum' => ':attribute: выбранное значение недопустимо.',
    'email' => ':attribute: введите действительный адрес почты.',
    'date' => ':attribute: введите действительную дату.',
    'date_format' => ':attribute: используйте формат :format.',
    'regex' => ':attribute: неверный формат.',
    'after' => ':attribute: должно быть позже :date.',
    'after_or_equal' => ':attribute: должно быть :date или позже.',
    'exists' => ':attribute: такая запись не найдена.',
    'boolean' => ':attribute: должно быть «да» или «нет».',
    'array' => ':attribute: недопустимое значение.',
    'required_unless' => ':attribute: это поле обязательно.',
    'unique' => ':attribute: это значение уже занято.',
    'dimensions' => ':attribute: недопустимые размеры изображения.',
    'min' => [
        'numeric' => ':attribute: должно быть не меньше :min.',
        'string' => ':attribute: введите не менее :min символов.',
        'array' => ':attribute: выберите не менее :min.',
    ],
    'uploaded' => ':attribute: не удалось загрузить файл, попробуйте снова.',
    'prohibited' => ':attribute: это поле должно остаться пустым.',
    'mimes' => 'Поле «:attribute»: допустимые типы файлов — :values.',

    'password' => [
        'mixed' => ':attribute: нужны хотя бы одна заглавная и одна строчная буква.',
        'numbers' => ':attribute: нужна хотя бы одна цифра.',
        'symbols' => ':attribute: нужен хотя бы один специальный символ.',
    ],
    'timezone' => ':attribute: укажите существующий часовой пояс.',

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
