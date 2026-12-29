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
        'tabs' => [
            'label' => '搜索结果',
            'groups' => '群组',
        ],

        'groups' => [
            'hint' => '输入名称查找群组。',
            'none_found' => '未找到群组',
            'public' => '公开',
            'full' => '此群组已满。',
            'unavailable' => '此群组已不可用。',
        ],

        'actions' => [
            'new_group' => [
                'label' => '新建群聊',
            ],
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
        ],
    ],
];
