<?php

return [
    'chat' => [
        'labels' => [
            'heading' => '新建聊天',
            'you' => '你',
        ],
        'inputs' => [
            'search' => [
                'label' => '搜索聊天',
                'placeholder' => '搜索',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => '新建群聊',
            ],
        ],
        'messages' => [
            'empty_search_result' => '未找到匹配的用户。',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => '新建聊天',
            'add_members' => '添加成员',
        ],
        'inputs' => [
            'name' => [
                'label' => '群名称',
                'placeholder' => '输入名称',
            ],
            'description' => [
                'label' => '简介',
                'placeholder' => '选填',
            ],
            'search' => [
                'label' => '搜索',
                'placeholder' => '搜索',
            ],
            'photo' => [
                'label' => '照片',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => '取消',
            ],
            'next' => [
                'label' => '下一步',
            ],
            'create' => [
                'label' => '创建',
            ],
        ],
        'messages' => [
            'members_limit_error' => '群成员不能超过 :count 人。',
            'empty_search_result' => '未找到匹配的用户。',
        ],
    ],
];
