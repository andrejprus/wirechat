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
        'tabs' => [
            'label' => '検索結果',
            'groups' => 'グループ',
        ],

        'groups' => [
            'hint' => '名前を入力してグループを探します。',
            'none_found' => 'グループが見つかりません',
            'public' => '公開',
            'full' => 'このグループは満員です。',
            'unavailable' => 'このグループは利用できなくなりました。',
        ],

        'actions' => [
            'new_group' => [
                'label' => '新しいグループ',
            ],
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
        ],
    ],
];
