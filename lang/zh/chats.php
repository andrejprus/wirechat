<?php

return [
    'labels' => [
        'draft' => '草稿',
        'heading' => '聊天',
        'no_conversations_yet' => '还没有聊天记录。随时可以开始新聊天。',
        'no_conversations_found' => '未找到聊天。',
        'you' => '你',
        'attachment' => '附件',
        'now' => '刚刚',
        'load_more' => '加载更多',
    ],

    'inputs' => [
        'search' => [
            'label' => '搜索聊天',
            'placeholder' => '搜索',
        ],
    ],

    'requests' => [
        'heading' => '消息请求',
        'actions' => [
            'open' => [
                'label' => '请求',
            ],
            'close' => [
                'label' => '关闭请求列表',
            ],
        ],
        'labels' => [
            'description' => '查看收到的请求，并跟进已发送的请求。',
            'incoming' => '收到的',
            'outgoing' => '已发送',
            'pending' => '待处理',
            'no_message' => '还没有消息',
            'empty_state' => '目前没有待处理的消息请求。',
            'incoming_empty_state' => '目前没有收到新的消息请求。',
            'outgoing_empty_state' => '目前没有等待对方处理的消息请求。',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => '搜索设置',
            'empty' => '未找到相关设置',
            'clear' => '清除搜索',
        ],
        'edit_profile' => '编辑个人资料',
        'appearance' => [
            'heading' => '外观',
            'system' => '跟随系统',
            'light' => '浅色',
            'dark' => '深色',
        ],
        'heading' => '设置',
        'actions' => [
            'open' => [
                'label' => '设置',
            ],
            'close' => [
                'label' => '关闭设置',
            ],
            'back' => [
                'label' => '返回',
            ],
        ],
        'labels' => [
            'profile' => '个人资料',
        ],
        'general' => [
            'heading' => '通用',
            'profile' => [
                'description' => '你在 :app 上的个人资料。',
            ],
        ],
        'options' => [
            'notifications' => [
                'label' => '通知',
                'description' => '消息、群聊、预览、声音',
            ],
            'security_privacy' => [
                'label' => '安全与隐私',
                'description' => '群聊、已读回执',
            ],
        ],
        'notifications' => [
            'heading' => '通知',
            'description' => '选择 :app 有新动态时的通知方式。',
            'options' => [
                'enabled' => [
                    'label' => '允许通知',
                    'description' => '显示新消息通知。',
                ],
                'messages' => [
                    'label' => '消息',
                    'description' => '收到新私信时通知我。',
                ],
                'groups' => [
                    'label' => '群聊',
                    'description' => '群聊有新动态时通知我。',
                ],
                'sound' => [
                    'label' => '声音',
                    'description' => '收到新通知时播放提示音并振动。',
                ],
            ],
            'allow_browser' => '允许在此浏览器中显示通知',
            'blocked_browser' => '通知已被屏蔽。请在浏览器设置中允许此网站发送通知。',
            'install_to_notify' => '要接收通知，请将此应用添加到主屏幕，并从那里打开。',
            'content' => [
                'label' => '通知显示内容',
                'description' => '锁屏时同样适用。',
                'name_text' => '姓名和消息',
                'name' => '仅姓名',
                'count' => '仅消息数量',
                'generic' => '仅“新消息”',
                'hidden' => '锁屏时隐藏',
                'hidden_hint' => 'Android 应用不会在锁屏上显示；手机浏览器不显示任何通知。',
                'new_messages' => '新消息：:count',
            ],
            'preview_disabled' => [
                'private_title' => '新消息',
                'private_body' => ':sender 给你发了一条消息',
                'group_body' => ':sender 发送了一条消息',
            ],
        ],
        'security_privacy' => [
            'heading' => '安全与隐私',
            'description' => '管理与其他用户互动时的隐私设置。',
            'options' => [
                'groups' => [
                    'label' => '群聊',
                    'description' => '设置谁可以将你添加到群聊。',
                ],
            ],
            'groups' => [
                'heading' => '群聊',
                'options' => [
                    'add_me' => [
                        'label' => '允许他人将我添加到群聊',
                        'description' => '关闭后，其他人在 :app 中添加群成员时将搜索不到你，也无法将你添加到群聊。',
                    ],
                ],
            ],
            'photos' => [
                'heading' => '照片',
                'refused' => '无法删除这张照片中的位置信息，因此未发送。',
                'options' => [
                    'location' => [
                        'label' => '删除照片中的位置信息',
                        'description' => '开启后，发送前会删除照片的拍摄地点和相机信息。关闭后，照片将原样发送，不压缩，并保留拍摄地点。',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => '已读回执',
                'options' => [
                    'share' => [
                        'label' => '分享上次阅读时间',
                        'description' => '关闭后，:app 不会向其他人发送你上次查看聊天的时间。你自己的未读消息数不受影响。',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => '新建群聊',
        ],
    ],

    'reply_marks' => [
        'badge' => '需要回复',
        'mark' => '请求回复',
        'unmark' => '取消回复标记',
        'owed' => '等待你回复',
    ],
];
