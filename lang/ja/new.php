<?php

return [
    'chat' => [
        'labels' => [
            'heading' => '新しいチャット',
            'you' => '自分',
        ],
        'inputs' => [
            'search' => [
                'label' => 'チャットを検索',
                'placeholder' => '検索',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => '新しいグループ',
            ],
        ],
        'messages' => [
            'empty_search_result' => '検索条件に一致するユーザーが見つかりません。',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => '新しいチャット',
            'add_members' => 'メンバーを追加',
        ],
        'inputs' => [
            'name' => [
                'label' => 'グループ名',
                'placeholder' => '名前を入力',
            ],
            'description' => [
                'label' => '説明',
                'placeholder' => '任意',
            ],
            'search' => [
                'label' => '検索',
                'placeholder' => '検索',
            ],
            'photo' => [
                'label' => '写真',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'キャンセル',
            ],
            'next' => [
                'label' => '次へ',
            ],
            'create' => [
                'label' => '作成',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'グループのメンバーは:count人までです。',
            'empty_search_result' => '検索条件に一致するユーザーが見つかりません。',
        ],
    ],
];
