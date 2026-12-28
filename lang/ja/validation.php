<?php

return [
    'file' => ':attributeにはファイルを指定してください。',
    'image' => ':attributeには画像を指定してください。',
    'required' => ':attributeは必須です。',
    'max' => [
        'array' => ':attributeは:max件以内にしてください。',
        'file' => ':attributeは:maxキロバイト以下にしてください。',
        'numeric' => ':attributeは:max以下にしてください。',
        'string' => ':attributeは:max文字以内で入力してください。',
    ],
    'string' => ':attribute: テキストを入力してください。',
    'integer' => ':attribute: 整数を入力してください。',
    'between' => [
        'numeric' => ':attribute: :minから:maxの間にしてください。',
    ],
    'in' => ':attribute: 選択した値は使用できません。',
    'email' => ':attribute: 有効なメールアドレスを入力してください。',
    'date' => ':attribute: 有効な日付を入力してください。',
    'date_format' => ':attribute: :format の形式で入力してください。',
    'regex' => ':attribute: 形式が正しくありません。',
    'after' => ':attribute: :date より後にしてください。',
    'after_or_equal' => ':attribute: :date 以降にしてください。',
    'exists' => ':attribute: 該当するレコードがありません。',
    'boolean' => ':attribute: はいかいいえで指定してください。',
    'array' => ':attribute: 値が正しくありません。',
    'required_unless' => ':attribute: この項目は必須です。',
    'unique' => ':attribute: この値はすでに使用されています。',
    'dimensions' => ':attribute: 画像の寸法が許可されていません。',
    'min' => [
        'numeric' => ':attribute: :min以上にしてください。',
        'string' => ':attribute: :min文字以上入力してください。',
        'array' => ':attribute: :min件以上選択してください。',
    ],
    'mimes' => ':attributeには次の形式のファイルを指定してください（:values）。',
    'custom' => [],
];
