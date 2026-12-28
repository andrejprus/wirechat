<?php

return [
    'labels' => [
        'draft' => 'Bản nháp',
        'heading' => 'Trò chuyện',
        'no_conversations_yet' => 'Chưa có cuộc trò chuyện nào. Hãy bắt đầu trò chuyện khi bạn sẵn sàng.',
        'no_conversations_found' => 'Không tìm thấy cuộc trò chuyện nào.',
        'you' => 'Bạn',
        'attachment' => 'Tệp đính kèm',
        'now' => 'Vừa xong',
        'load_more' => 'Xem thêm',
    ],

    'inputs' => [
        'search' => [
            'label' => 'Tìm cuộc trò chuyện',
            'placeholder' => 'Tìm kiếm',
        ],
    ],

    'requests' => [
        'heading' => 'Yêu cầu nhắn tin',
        'actions' => [
            'open' => [
                'label' => 'Yêu cầu',
            ],
            'close' => [
                'label' => 'Đóng yêu cầu',
            ],
        ],
        'labels' => [
            'description' => 'Xem các yêu cầu đã nhận và theo dõi các yêu cầu bạn đã gửi.',
            'incoming' => 'Đã nhận',
            'outgoing' => 'Đã gửi',
            'pending' => 'Đang chờ',
            'no_message' => 'Chưa có tin nhắn',
            'empty_state' => 'Hiện bạn không có yêu cầu nhắn tin nào đang chờ xử lý.',
            'incoming_empty_state' => 'Hiện bạn không có yêu cầu nhắn tin nào gửi đến.',
            'outgoing_empty_state' => 'Bạn không có yêu cầu nhắn tin đã gửi nào đang chờ phản hồi.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => 'Tìm trong cài đặt',
            'empty' => 'Không tìm thấy cài đặt nào',
            'clear' => 'Xóa tìm kiếm',
        ],
        'edit_profile' => 'Chỉnh sửa hồ sơ',
        'appearance' => [
            'heading' => 'Giao diện',
            'system' => 'Hệ thống',
            'light' => 'Sáng',
            'dark' => 'Tối',
        ],
        'heading' => 'Cài đặt',
        'actions' => [
            'open' => [
                'label' => 'Cài đặt',
            ],
            'close' => [
                'label' => 'Đóng cài đặt',
            ],
            'back' => [
                'label' => 'Quay lại',
            ],
        ],
        'labels' => [
            'profile' => 'Hồ sơ',
        ],
        'general' => [
            'heading' => 'Chung',
            'profile' => [
                'description' => 'Hồ sơ của bạn trên :app.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => 'Danh sách trò chuyện',
                'description' => 'Cuộc trò chuyện chưa trả lời, tự động lưu trữ',
            ],
            'notifications' => [
                'label' => 'Thông báo',
                'description' => 'Tin nhắn, nhóm, bản xem trước, âm thanh',
            ],
            'security_privacy' => [
                'label' => 'Bảo mật và quyền riêng tư',
                'description' => 'Nhóm, xác nhận đã đọc',
            ],
        ],
        'chat_list' => [
            'heading' => 'Danh sách trò chuyện',
            'waiting' => [
                'label' => 'Đưa cuộc trò chuyện chưa trả lời lên đầu',
                'description' => 'Cuộc trò chuyện trở lại đầu danh sách khi tin nhắn cuối không phải của bạn và bạn chưa trả lời trong thời gian này. Nhóm chỉ khi bạn được nhắc đến, trích dẫn hoặc yêu cầu trả lời.',
                'off' => 'Tắt',
                '1h' => 'Sau 1 giờ',
                '4h' => 'Sau 4 giờ',
                '24h' => 'Sau 24 giờ',
                '3d' => 'Sau 3 ngày',
            ],
            'archive' => [
                'label' => 'Lưu trữ cuộc trò chuyện không hoạt động',
                'description' => 'Cuộc trò chuyện không có tin nhắn mới được chuyển vào kho lưu trữ. Tin chưa đọc, chưa trả lời, bản nháp và cuộc trò chuyện có tin đã lưu vẫn ở lại.',
                'off' => 'Tắt',
                '7d' => 'Sau 7 ngày',
                '30d' => 'Sau 30 ngày',
                '3m' => 'Sau 3 tháng',
                '6m' => 'Sau 6 tháng',
            ],
        ],
        'notifications' => [
            'heading' => 'Thông báo',
            'description' => 'Chọn cách :app thông báo cho bạn về hoạt động mới.',
            'options' => [
                'enabled' => [
                    'label' => 'Cho phép thông báo',
                    'description' => 'Hiển thị thông báo khi có tin nhắn mới.',
                ],
                'messages' => [
                    'label' => 'Tin nhắn',
                    'description' => 'Thông báo khi nhận được tin nhắn riêng mới.',
                ],
                'groups' => [
                    'label' => 'Nhóm',
                    'description' => 'Thông báo khi có hoạt động mới trong nhóm.',
                ],
                'sound' => [
                    'label' => 'Âm thanh',
                    'description' => 'Phát âm thanh và rung khi có thông báo mới.',
                ],
            ],
            'allow_browser' => 'Cho phép thông báo trong trình duyệt này',
            'blocked_browser' => 'Thông báo đang bị chặn. Hãy cho phép thông báo cho trang này trong cài đặt trình duyệt.',
            'install_to_notify' => 'Để nhận thông báo, hãy thêm ứng dụng này vào Màn hình chính rồi mở từ đó.',
            'content' => [
                'label' => 'Nội dung thông báo',
                'description' => 'Áp dụng cả trên màn hình khóa.',
                'name_text' => 'Tên và tin nhắn',
                'name' => 'Chỉ tên',
                'count' => 'Chỉ số tin nhắn',
                'generic' => 'Chỉ “Tin nhắn mới”',
                'hidden' => 'Ẩn trên màn hình khóa',
                'hidden_hint' => 'Ứng dụng Android không hiện chúng trên màn hình khóa; trình duyệt điện thoại không hiện thông báo nào.',
                'new_messages' => 'Tin nhắn mới: :count',
            ],
            'preview_disabled' => [
                'private_title' => 'Tin nhắn mới',
                'private_body' => ':sender đã gửi tin nhắn cho bạn',
                'group_body' => ':sender đã gửi một tin nhắn',
            ],
        ],
        'security_privacy' => [
            'heading' => 'Bảo mật và quyền riêng tư',
            'description' => 'Quản lý cài đặt quyền riêng tư khi người khác tương tác với bạn.',
            'options' => [
                'groups' => [
                    'label' => 'Nhóm',
                    'description' => 'Chọn người có thể thêm bạn vào nhóm.',
                ],
            ],
            'groups' => [
                'heading' => 'Nhóm',
                'options' => [
                    'add_me' => [
                        'label' => 'Cho phép người khác thêm tôi vào nhóm',
                        'description' => 'Khi tắt tùy chọn này, bạn sẽ không xuất hiện trong kết quả tìm kiếm khi thêm thành viên. Người khác cũng không thể thêm bạn vào nhóm trên :app.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => 'Xác nhận đã đọc',
                'options' => [
                    'share' => [
                        'label' => 'Chia sẻ thời điểm tôi đọc lần cuối',
                        'description' => 'Khi tắt tùy chọn này, :app sẽ không gửi cho người khác thời điểm bạn đọc cuộc trò chuyện lần cuối. Số tin nhắn chưa đọc của bạn không bị ảnh hưởng.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => 'Chỉ báo đang nhập',
                'options' => [
                    'share' => [
                        'label' => 'Hiển thị khi tôi đang nhập',
                        'description' => 'Khi tắt, người khác không thấy bạn đang nhập, ghi âm, quay video hoặc tải lên. Bạn vẫn thấy khi họ làm vậy.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => 'Nhóm mới',
        ],
    ],

    'reply_marks' => [
        'badge' => 'Cần trả lời',
        'mark' => 'Yêu cầu trả lời',
        'unmark' => 'Bỏ đánh dấu trả lời',
        'owed' => 'Đang chờ bạn trả lời',
    ],

    'waiting' => [
        'marker' => 'Đang chờ bạn trả lời',
    ],
];
