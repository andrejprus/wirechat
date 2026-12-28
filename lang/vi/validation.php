<?php

return [
    'file' => ':attribute phải là một tệp.',
    'image' => ':attribute phải là hình ảnh.',
    'required' => 'Trường :attribute là bắt buộc.',
    'max' => [
        'array' => ':attribute không được có quá :max mục.',
        'file' => 'Kích thước :attribute không được vượt quá :max kilobyte.',
        'numeric' => 'Giá trị :attribute không được lớn hơn :max.',
        'string' => ':attribute không được dài quá :max ký tự.',
    ],
    'string' => ':attribute: hãy nhập văn bản.',
    'integer' => ':attribute: hãy nhập số nguyên.',
    'between' => [
        'numeric' => ':attribute: phải từ :min đến :max.',
    ],
    'in' => ':attribute: giá trị đã chọn không được phép.',
    'email' => ':attribute: hãy nhập địa chỉ email hợp lệ.',
    'date' => ':attribute: hãy nhập ngày hợp lệ.',
    'date_format' => ':attribute: hãy dùng định dạng :format.',
    'regex' => ':attribute: định dạng không hợp lệ.',
    'after' => ':attribute: phải sau :date.',
    'after_or_equal' => ':attribute: phải là :date hoặc sau đó.',
    'exists' => ':attribute: không tìm thấy bản ghi này.',
    'boolean' => ':attribute: phải là có hoặc không.',
    'array' => ':attribute: giá trị không hợp lệ.',
    'required_unless' => ':attribute: trường này là bắt buộc.',
    'unique' => ':attribute: giá trị này đã được dùng.',
    'dimensions' => ':attribute: kích thước ảnh không được phép.',
    'min' => [
        'numeric' => ':attribute: phải ít nhất là :min.',
        'string' => ':attribute: hãy nhập ít nhất :min ký tự.',
        'array' => ':attribute: hãy chọn ít nhất :min.',
    ],
    'mimes' => ':attribute phải là tệp thuộc một trong các định dạng sau: :values.',
    'custom' => [],
];
