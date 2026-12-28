<?php

return [
    'file' => ':attribute必须是文件。',
    'image' => ':attribute必须是图片。',
    'required' => ':attribute为必填项。',
    'max' => [
        'array' => ':attribute最多可包含 :max 项。',
        'file' => ':attribute不能超过 :max KB。',
        'numeric' => ':attribute不能大于 :max。',
        'string' => ':attribute不能超过 :max 个字符。',
    ],
    'string' => ':attribute: 请输入文本。',
    'integer' => ':attribute: 请输入整数。',
    'between' => [
        'numeric' => ':attribute: 必须在 :min 到 :max 之间。',
    ],
    'in' => ':attribute: 所选的值不允许使用。',
    'email' => ':attribute: 请输入有效的邮箱地址。',
    'date' => ':attribute: 请输入有效的日期。',
    'date_format' => ':attribute: 请使用 :format 格式。',
    'regex' => ':attribute: 格式无效。',
    'after' => ':attribute: 必须晚于 :date。',
    'after_or_equal' => ':attribute: 必须是 :date 或更晚。',
    'exists' => ':attribute: 未找到该记录。',
    'boolean' => ':attribute: 必须为是或否。',
    'array' => ':attribute: 值无效。',
    'required_unless' => ':attribute: 此项为必填项。',
    'unique' => ':attribute: 该值已被使用。',
    'dimensions' => ':attribute: 不允许的图片尺寸。',
    'min' => [
        'numeric' => ':attribute: 不能小于 :min。',
        'string' => ':attribute: 请至少输入 :min 个字符。',
        'array' => ':attribute: 请至少选择 :min 项。',
    ],
    'mimes' => ':attribute必须是以下格式的文件：:values。',
    'custom' => [],
];
