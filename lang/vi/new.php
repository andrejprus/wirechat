<?php

return [
    'chat' => [
        'labels' => [
            'heading' => 'Cuộc trò chuyện mới',
            'you' => 'Bạn',
        ],
        'inputs' => [
            'search' => [
                'label' => 'Tìm cuộc trò chuyện',
                'placeholder' => 'Tìm kiếm',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => 'Nhóm mới',
            ],
        ],
        'messages' => [
            'empty_search_result' => 'Không tìm thấy người dùng phù hợp với tìm kiếm của bạn.',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => 'Cuộc trò chuyện mới',
            'add_members' => 'Thêm thành viên',
        ],
        'inputs' => [
            'name' => [
                'label' => 'Tên nhóm',
                'placeholder' => 'Nhập tên',
            ],
            'description' => [
                'label' => 'Mô tả',
                'placeholder' => 'Không bắt buộc',
            ],
            'search' => [
                'label' => 'Tìm kiếm',
                'placeholder' => 'Tìm kiếm',
            ],
            'photo' => [
                'label' => 'Ảnh',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => 'Hủy',
            ],
            'next' => [
                'label' => 'Tiếp theo',
            ],
            'create' => [
                'label' => 'Tạo',
            ],
        ],
        'messages' => [
            'members_limit_error' => 'Nhóm chỉ được có tối đa :count thành viên.',
            'empty_search_result' => 'Không tìm thấy người dùng phù hợp với tìm kiếm của bạn.',
        ],
    ],
];
