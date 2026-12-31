<?php

return [

    'labels' => [
        'tampered' => 'Không thể hiển thị tin nhắn này: tin không vượt qua kiểm tra bảo mật.',
        'self_read_only' => 'Tin nhắn đã lưu chỉ để lưu trữ: chuyển tiếp tin nhắn vào đây để giữ lại.',
        'writing_unavailable' => 'Chưa thể soạn tin trong chế độ xem này.',
        'only_admins_can_send' => 'Chỉ quản trị viên mới có thể gửi tin nhắn',
        'video_unsupported' => 'Trình duyệt của bạn không hỗ trợ video HTML5',
        'validation_error' => 'Lỗi xác thực dữ liệu: :error',
        'upload_failed' => 'Không thể tải tệp lên.',
        'this_app' => 'ứng dụng này',
        'edited' => 'đã chỉnh sửa',
        'message_actions' => 'Thao tác với tin nhắn',
        'you_replied_to_yourself' => 'Bạn đã trả lời tin nhắn của mình',
        'participant_replied_to_you' => ':sender đã trả lời bạn',
        'participant_replied_to_themself' => ':sender đã trả lời tin nhắn của chính mình',
        'participant_replied_other_participant' => ':sender đã trả lời :receiver',
        'you' => 'Bạn',
        'user' => 'Người dùng',
        'replying_to' => 'Đang trả lời :participant',
        'replying_to_yourself' => 'Đang trả lời tin nhắn của mình',
        'attachment' => 'Tệp đính kèm',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Tin nhắn',
            'placeholder' => 'Nhập tin nhắn',
        ],
        'media' => [
            'label' => 'Tệp đa phương tiện',
            'placeholder' => 'Tệp đa phương tiện',
        ],
        'files' => [
            'label' => 'Tệp',
            'placeholder' => 'Tệp',
        ],
    ],

    'message_groups' => [
        'today' => 'Hôm nay',
        'yesterday' => 'Hôm qua',
    ],

    'date_formats' => [
        'date' => 'd/m/Y',
        'date_time' => 'H:i d/m/Y',
    ],

    'emoji_picker' => [
        'categoriesLabel' => 'Danh mục',
        'emojiUnsupportedMessage' => 'Trình duyệt của bạn không hỗ trợ biểu tượng cảm xúc có màu.',
        'favoritesLabel' => 'Yêu thích',
        'loadingMessage' => 'Đang tải…',
        'networkErrorMessage' => 'Không thể tải biểu tượng cảm xúc.',
        'regionLabel' => 'Chọn biểu tượng cảm xúc',
        'searchDescription' => 'Khi có kết quả tìm kiếm, dùng phím mũi tên lên hoặc xuống để chọn rồi nhấn Enter để xác nhận.',
        'searchLabel' => 'Tìm kiếm',
        'searchResultsLabel' => 'Kết quả tìm kiếm',
        'skinToneDescription' => 'Khi danh sách mở ra, dùng phím mũi tên lên hoặc xuống để chọn rồi nhấn Enter để xác nhận.',
        'skinToneLabel' => 'Chọn màu da (hiện tại là {skinTone})',
        'skinTonesLabel' => 'Màu da',
        'skinTones' => [
            'Mặc định',
            'Sáng',
            'Hơi sáng',
            'Trung bình',
            'Hơi sẫm',
            'Sẫm',
        ],
        'categories' => [
            'custom' => 'Tùy chỉnh',
            'smileys-emotion' => 'Mặt cười và cảm xúc',
            'people-body' => 'Con người và cơ thể',
            'animals-nature' => 'Động vật và thiên nhiên',
            'food-drink' => 'Đồ ăn và thức uống',
            'travel-places' => 'Du lịch và địa điểm',
            'activities' => 'Hoạt động',
            'objects' => 'Đồ vật',
            'symbols' => 'Ký hiệu',
            'flags' => 'Cờ',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Sao chép',
            'success_message' => 'Đã sao chép tin nhắn',
            'prompt' => 'Sao chép tin nhắn',
        ],
        'download_attachment' => [
            'label' => 'Tải xuống',
        ],
        'edit_message' => [
            'label' => 'Chỉnh sửa',
            'heading' => 'Chỉnh sửa tin nhắn',
            'save' => 'Lưu',
            'cancel' => 'Hủy',
        ],
        'react' => [
            'label' => 'Bày tỏ cảm xúc bằng :emoji',
        ],
        'open_group_info' => [
            'label' => 'Thông tin nhóm',
        ],
        'open_chat_info' => [
            'label' => 'Thông tin cuộc trò chuyện',
        ],
        'close_chat' => [
            'label' => 'Đóng cuộc trò chuyện',
        ],
        'clear_chat' => [
            'label' => 'Xóa lịch sử trò chuyện',
            'confirmation_message' => 'Bạn có chắc muốn xóa lịch sử trò chuyện không? Chỉ lịch sử của bạn bị xóa. Lịch sử của những người khác vẫn được giữ nguyên.',
        ],
        'delete_chat' => [
            'label' => 'Xóa cuộc trò chuyện',
            'confirmation_message' => 'Bạn có chắc muốn xóa cuộc trò chuyện này không? Cuộc trò chuyện chỉ bị xóa ở phía bạn và vẫn hiển thị với những người khác.',
        ],
        'delete_for_everyone' => [
            'label' => 'Xóa với tất cả mọi người',
            'confirmation_message' => 'Bạn có chắc không?',
        ],
        'delete_for_me' => [
            'label' => 'Chỉ xóa ở phía tôi',
            'confirmation_message' => 'Bạn có chắc không?',
        ],
        'delete_message' => [
            'label' => 'Xóa',
            'heading' => 'Xóa tin nhắn?',
            'heading_many' => 'Xóa các tin nhắn đã chọn?',
            'also_for' => 'Xóa cả ở phía :name',
            'cancel' => 'Hủy',
            'confirm' => 'Xóa',
            'deleted_quote' => 'Tin nhắn đã bị xóa',
        ],
        'forward' => [
            'label' => 'Chuyển tiếp',
            'select' => 'Chọn',
            'from' => 'Chuyển tiếp từ',
            'heading' => 'Chuyển tiếp tin nhắn (:count)',
            'search' => 'Tìm cuộc trò chuyện và mọi người',
            'saved' => 'Tin nhắn đã lưu',
            'hide_name' => 'Ẩn tên người gửi',
            'hide_captions' => 'Ẩn chú thích',
            'comment' => 'Thêm bình luận',
            'send' => 'Gửi',
            'sent' => 'Đã chuyển tiếp. Số cuộc trò chuyện: :count',
            'file_failed' => 'Chưa chuyển tiếp: máy chủ này không xử lý được một trong các tệp.',
            'cancel' => 'Hủy',
            'selected' => 'Đã chọn:',
        ],
        'quote' => [
            'label' => 'Trích dẫn',
            'heading' => 'Chọn phần cần trích dẫn',
            'confirm' => 'Trích dẫn phần đã chọn',
            'cancel' => 'Hủy',
            'jump' => 'Xem tin nhắn được trích dẫn',
        ],
        'reply' => [
            'label' => 'Trả lời',
        ],
        'exit_group' => [
            'label' => 'Rời nhóm',
            'confirmation_message' => 'Bạn có chắc muốn rời nhóm này không?',
        ],
        'upload_file' => [
            'label' => 'Tệp',
        ],
        'upload_media' => [
            'label' => 'Ảnh và video',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => 'Bạn không thể rời cuộc trò chuyện với chính mình hoặc cuộc trò chuyện riêng tư.',
        'owner_cannot_exit_conversation' => 'Chủ nhóm không thể rời cuộc trò chuyện.',
        'rate_limit' => 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau.',
        'conversation_not_found' => 'Không tìm thấy cuộc trò chuyện.',
        'conversation_id_required' => 'Cần có mã cuộc trò chuyện.',
        'invalid_conversation_input' => 'Thông tin cuộc trò chuyện không hợp lệ.',
        'replies_unavailable' => 'Bạn không thể gửi tin nhắn trong cuộc trò chuyện này.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Tệp đính kèm sẽ bị ẩn cho đến khi bạn chấp nhận yêu cầu này.',
            'heading' => 'Yêu cầu nhắn tin',
            'description' => 'Mở cuộc trò chuyện và chấp nhận yêu cầu trước khi trả lời.',
            'outgoing_notice' => 'Yêu cầu nhắn tin này vẫn đang chờ phản hồi. Người nhận có thể xem nội dung trò chuyện trước khi tham gia.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Chấp nhận',
            ],
            'dismiss' => [
                'label' => 'Từ chối',
            ],
        ],
        'messages' => [
            'accepted' => 'Đã chấp nhận yêu cầu nhắn tin.',
            'dismissed' => 'Đã từ chối yêu cầu nhắn tin.',
            'accept_required' => 'Hãy chấp nhận yêu cầu nhắn tin này trước khi gửi tin nhắn.',
            'unavailable' => 'Hiện bạn không thể gửi yêu cầu nhắn tin cho người này.',
            'pending_limit' => 'Bạn có thể gửi tối đa :limit tin nhắn trước khi yêu cầu được chấp nhận. Bạn còn gửi được :remaining tin nữa.',
            'some_not_sent' => 'Không gửi được cho :count người vì hiện không thể gửi yêu cầu nhắn tin.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => 'Thông tin cuộc trò chuyện',
        ],
        'actions' => [
            'message' => ['label' => 'Nhắn tin'],
            'search' => ['label' => 'Tìm kiếm'],
            'more' => ['label' => 'Thêm'],
            'delete_chat' => [
                'label' => 'Xóa cuộc trò chuyện',
                'confirmation_message' => 'Bạn có chắc muốn xóa cuộc trò chuyện này không? Cuộc trò chuyện chỉ bị xóa ở phía bạn và vẫn hiển thị với những người khác.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Chỉ áp dụng cho cuộc trò chuyện riêng tư và cuộc trò chuyện với chính mình.',
        ],
    ],

    'group' => [
        'verified' => 'Nhóm đã xác minh',
        'announcement' => 'Thông báo',
        'invite_message' => [
            'labels' => [
                'type' => 'Lời mời vào nhóm trò chuyện',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'Xem nhóm',
                ],
            ],
        ],

        'info' => [
            'heading' => [
                'label' => 'Thông tin nhóm',
            ],
            'labels' => [
                'members' => 'Thành viên',
                'add_description' => 'Thêm mô tả nhóm',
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
                'photo' => [
                    'label' => 'Ảnh',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Bạn có chắc muốn xóa ảnh này không?',
                ],
                'delete_group' => [
                    'label' => 'Xóa nhóm',
                    'confirmation_message' => 'Bạn có chắc muốn xóa nhóm này không?',
                    'helper_text' => 'Bạn cần xóa tất cả thành viên khỏi nhóm trước khi xóa nhóm.',
                ],
                'add_members' => [
                    'label' => 'Thêm thành viên',
                ],
                'group_permissions' => [
                    'label' => 'Quyền trong nhóm',
                ],
                'invite_via_link' => [
                    'label' => 'Mời qua liên kết nhóm',
                ],
                'exit_group' => [
                    'label' => 'Rời nhóm',
                    'confirmation_message' => 'Bạn có chắc muốn rời nhóm này không?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'Bạn không có quyền chỉnh sửa nhóm này.',
                'invalid_conversation_type_error' => 'Chỉ áp dụng cho cuộc trò chuyện nhóm.',
            ],
        ],

        'members' => [
            'heading' => [
                'label' => 'Thành viên',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Tìm kiếm',
                    'placeholder' => 'Tìm thành viên',
                ],
            ],
            'labels' => [
                'members' => 'Thành viên',
                'owner' => 'Chủ nhóm',
                'admin' => 'Quản trị viên',
                'no_members_found' => 'Không tìm thấy thành viên',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Nhắn tin cho chính mình',
                ],
                'send_message_to_member' => [
                    'label' => 'Nhắn tin cho :member',
                ],
                'dismiss_admin' => [
                    'label' => 'Gỡ quyền quản trị viên',
                    'confirmation_message' => 'Bạn có chắc muốn gỡ quyền quản trị viên của :member không?',
                ],
                'make_admin' => [
                    'label' => 'Chỉ định làm quản trị viên',
                    'confirmation_message' => 'Bạn có chắc muốn chỉ định :member làm quản trị viên không?',
                ],
                'remove_from_group' => [
                    'label' => 'Xóa khỏi nhóm',
                    'confirmation_message' => 'Bạn có chắc muốn xóa :member khỏi nhóm này không?',
                ],
                'block_member' => [
                    'label' => 'Cấm thành viên',
                    'confirmation_message' => 'Bạn có chắc muốn xóa :member khỏi nhóm và cấm người này tham gia lại không?',
                ],
                'ban_member' => [
                    'label' => 'Cấm thành viên',
                    'confirmation_message' => 'Bạn có chắc muốn xóa :member khỏi nhóm và cấm người này tham gia lại không?',
                ],
                'past_members' => [
                    'label' => 'Thành viên cũ',
                ],
                'blocked_members' => [
                    'label' => 'Thành viên bị cấm',
                ],
                'banned_members' => [
                    'label' => 'Thành viên bị cấm',
                ],
                'load_more' => [
                    'label' => 'Xem thêm',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Chỉ áp dụng cho cuộc trò chuyện nhóm.',
            ],
        ],

        'add_members' => [
            'heading' => [
                'label' => 'Thêm thành viên',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Tìm kiếm',
                    'placeholder' => 'Tìm kiếm',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => 'Lưu',
                ],
                'invite_via_link' => [
                    'label' => 'Mời vào nhóm qua liên kết',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Chỉ áp dụng cho cuộc trò chuyện nhóm.',
                'members_limit_error' => 'Nhóm chỉ được có tối đa :count thành viên.',
                'member_already_exists' => 'Đã được thêm vào nhóm',
                'member_blocked' => 'Đã bị cấm tham gia nhóm này',
                'group_add_privacy_denied' => ':member không cho phép người khác thêm mình vào nhóm.',
                'group_add_contacts_only' => 'Bạn chưa trò chuyện với :member nên không thể thêm người này vào nhóm.',
                'group_add_contacts_only_invite' => 'Bạn chưa trò chuyện với :member nên không thể thêm người này vào nhóm. Hãy gửi cho họ liên kết mời vào nhóm.',
                'contacts_only_hint' => 'Bạn chỉ có thể thêm những người từng trò chuyện với mình.',
                'contacts_only_hint_invite' => 'Bạn chỉ có thể thêm những người từng trò chuyện với mình. Những người khác có thể tham gia qua liên kết mời.',
                'contacts_only_hint_after_create' => 'Bạn chỉ có thể thêm những người từng trò chuyện với mình. Sau khi tạo nhóm, hãy chia sẻ liên kết mời với những người khác.',
                'contacts_only_label' => 'Chưa từng trò chuyện',
            ],
        ],

        'permissions' => [
            'heading' => [
                'label' => 'Quyền hạn',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Tìm kiếm',
                    'placeholder' => 'Tìm kiếm',
                ],
            ],
            'labels' => [
                'members_can' => 'Thành viên có thể',
                'admins_can' => 'Quản trị viên có thể',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Chỉnh sửa thông tin nhóm',
                    'helper_text' => 'Bao gồm tên, ảnh đại diện và mô tả nhóm',
                ],
                'send_messages' => [
                    'label' => 'Gửi tin nhắn',
                ],
                'add_other_members' => [
                    'label' => 'Thêm thành viên khác',
                ],
                'invite_others_via_link' => [
                    'label' => 'Mời người khác qua liên kết',
                    'helper_text' => 'Cho phép thành viên sao chép và gửi liên kết mời chính của nhóm',
                ],
                'admin_approval' => [
                    'label' => 'Duyệt thành viên mới',
                    'helper_text' => 'Yêu cầu quản trị viên phê duyệt người tham gia qua liên kết mời',
                ],
            ],
            'messages' => [],
        ],

        'invite_link' => [
            'heading' => [
                'label' => 'Liên kết mời',
            ],
            'labels' => [
                'description' => 'Bất kỳ ai có tài khoản đều có thể mở một trong các liên kết này và tham gia nhóm theo cài đặt truy cập của bạn.',
                'primary_link' => 'Liên kết chính',
                'admin_approval_enabled' => 'Bạn cần được quản trị viên phê duyệt để tham gia nhóm này.',
                'admin_approval_disabled' => 'Bạn có thể tham gia nhóm này mà không cần quản trị viên phê duyệt.',
                'primary_link_usage_empty' => 'Chưa có ai tham gia',
                'primary_link_usage_limited' => 'Đã dùng :usages / :limit lượt',
                'primary_link_usage_total' => 'Đã có :usages người tham gia',
                'group_access' => 'Quyền tham gia nhóm',
                'group_access_requires_approval' => 'Người mở các liên kết này cần được quản trị viên phê duyệt trước khi tham gia.',
                'group_access_open' => 'Người mở các liên kết này có thể tham gia ngay.',
                'join_requests' => 'Yêu cầu tham gia',
                'join_requests_helper' => 'Xem những người đã yêu cầu tham gia nhóm này.',
                'additional_links' => 'Liên kết bổ sung',
                'additional_links_helper' => 'Tạo thêm liên kết mời với thời hạn và giới hạn số lần sử dụng riêng.',
                'additional_link_usage_limited' => 'Đã dùng :usages / :limit lượt',
                'additional_link_usage_total' => 'Đã dùng :usages lượt',
                'additional_link_expires' => 'Hết hạn :time',
                'additional_link_never_expires' => 'Không hết hạn',
                'additional_links_empty' => 'Chưa có liên kết bổ sung nào. Bạn có thể tạo liên kết cho chiến dịch ngắn hạn, lời mời tạm thời hoặc để mời riêng thành viên mới.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Quyền trong nhóm',
                ],
                'send_via_chat' => [
                    'label' => 'Gửi liên kết qua tin nhắn',
                ],
                'copy_link' => [
                    'label' => 'Sao chép liên kết',
                ],
                'reset_link' => [
                    'label' => 'Đặt lại liên kết',
                ],
                'create_new_link' => [
                    'label' => 'Tạo liên kết mới',
                ],
                'load_more' => [
                    'label' => 'Xem thêm',
                ],
            ],
            'messages' => [
                'copied_success' => 'Đã sao chép liên kết mời.',
                'copy_prompt' => 'Sao chép liên kết này',
                'reset_success' => 'Đã đặt lại liên kết mời vào nhóm.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'Liên kết mời mới',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Tên liên kết (không bắt buộc)',
                        'helper_text' => 'Chỉ quản trị viên mới thấy tên này.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Thời hạn liên kết',
                    ],
                    'usage' => [
                        'label' => 'Giới hạn số người tham gia',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 giờ',
                        '1_day' => '1 ngày',
                        '1_week' => '1 tuần',
                        'never' => 'Không bao giờ',
                    ],
                    'usage' => [
                        'unlimited' => 'Không giới hạn',
                    ],
                ],
                'labels' => [
                    'approval_notice' => 'Việc phê duyệt vẫn tuân theo cài đặt của nhóm. Mọi người có thể vào nhóm công khai ngay. Với nhóm riêng tư hoặc nhóm cần phê duyệt, hệ thống sẽ gửi yêu cầu tham gia.',
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Tạo liên kết',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Đã tạo liên kết mời.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Liên kết mời',
                ],
                'labels' => [
                    'link' => 'Liên kết',
                    'created_by' => 'Người tạo liên kết',
                    'unknown' => 'Không rõ',
                    'uses' => 'Số lượt dùng',
                    'limit' => 'Giới hạn',
                    'unlimited' => 'Không giới hạn',
                    'expires' => 'Hết hạn',
                    'never' => 'Không bao giờ',
                    'keep_current' => 'Giữ hiện tại: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Sửa liên kết',
                    ],
                    'save' => [
                        'label' => 'Lưu thay đổi',
                    ],
                    'copy_link' => [
                        'label' => 'Sao chép liên kết',
                    ],
                    'share_link' => [
                        'label' => 'Chia sẻ liên kết',
                    ],
                    'revoke' => [
                        'label' => 'Thu hồi liên kết',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Đã cập nhật liên kết mời.',
                    'limit_too_low' => 'Chọn giới hạn lớn hơn số lượt đã dùng (:count).',
                    'copied_success' => 'Đã sao chép liên kết mời.',
                    'copy_prompt' => 'Sao chép liên kết này',
                    'revoke_confirmation' => 'Bạn có chắc muốn thu hồi liên kết mời này không?',
                    'revoked_success' => 'Đã thu hồi liên kết mời.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Gửi liên kết mời',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Tìm người dùng',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Gửi',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Tham gia “:group” qua liên kết mời này: :url',
                    'unavailable_left' => ':member đã rời nhóm này và cần tự mở liên kết mời để tham gia lại.',
                    'unavailable_removed' => ':member đã bị xóa khỏi nhóm này nên không thể nhận liên kết mời vào nhóm.',
                    'unavailable_blocked' => ':member đã bị cấm tham gia nhóm này nên không thể nhận liên kết mời vào nhóm.',
                    'sent_success' => 'Đã gửi liên kết mời đến :count cuộc trò chuyện.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'Bạn được mời tham gia một nhóm',
                    'group_fallback' => 'Nhóm',
                    'invite_title' => 'Lời mời vào nhóm trò chuyện',
                    'members_count' => ':count thành viên',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Hủy',
                    ],
                    'continue' => [
                        'label' => 'Tiếp tục',
                    ],
                    'join_group' => [
                        'label' => 'Tham gia nhóm',
                    ],
                    'request_to_join' => [
                        'label' => 'Yêu cầu tham gia',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => 'Bạn được mời tham gia nhóm này trên :app.',
                    'join_directly' => 'Bạn có thể tham gia nhóm này ngay qua liên kết mời.',
                    'request_required' => 'Thành viên mới cần được quản trị viên phê duyệt trước khi tham gia nhóm này.',
                    'request_pending' => 'Yêu cầu tham gia của bạn đang chờ quản trị viên phê duyệt.',
                    'request_submitted' => 'Đã gửi yêu cầu tham gia của bạn đến quản trị viên nhóm.',
                    'join_blocked' => 'Hiện bạn không thể dùng liên kết mời này để tham gia nhóm.',
                ],
            ],
        ],

        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Yêu cầu tham gia',
                ],
                'labels' => [
                    'description' => 'Xem và xử lý tất cả yêu cầu tham gia nhóm này qua liên kết mời.',
                    'review' => 'Xem xét',
                    'summary' => 'yêu cầu tham gia',
                    'unknown_user' => 'Người dùng không xác định',
                    'requested_at' => 'Đã yêu cầu :time',
                    'via_invite_link' => 'qua liên kết mời',
                    'empty_state' => 'Hiện không có yêu cầu tham gia nào đang chờ xử lý.',
                    'count' => ':count yêu cầu tham gia',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Thêm vào nhóm',
                    ],
                    'approve_all' => [
                        'label' => 'Duyệt tất cả',
                        'confirmation_message' => 'Bạn có chắc muốn duyệt tất cả yêu cầu tham gia đang chờ xử lý không?',
                    ],
                    'dismiss' => [
                        'label' => 'Từ chối',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Đóng biểu ngữ yêu cầu tham gia',
                    ],
                    'dismiss_all' => [
                        'label' => 'Từ chối tất cả',
                        'confirmation_message' => 'Bạn có chắc muốn từ chối tất cả yêu cầu tham gia đang chờ xử lý không?',
                    ],
                    'load_more' => [
                        'label' => 'Xem thêm',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Không thể duyệt :count yêu cầu vì nhóm đã đầy hoặc liên kết mời không còn hiệu lực.',
                    'invite_inactive' => 'Không thể duyệt yêu cầu vì liên kết mời này không còn hiệu lực.',
                    'approved_success' => 'Đã duyệt yêu cầu tham gia.',
                    'approved_all_success' => 'Đã duyệt :count yêu cầu tham gia.',
                    'dismissed_success' => 'Đã từ chối yêu cầu tham gia.',
                    'dismissed_all_success' => 'Đã từ chối :count yêu cầu tham gia.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Tham gia nhóm',
                ],
                'labels' => [
                    'default_group_name' => 'Nhóm',
                    'members_count' => ':count thành viên',
                    'more_members' => ':count thành viên khác',
                    'already_member' => 'Bạn đã là thành viên của nhóm này.',
                    'join_blocked' => 'Hiện bạn không thể dùng lời mời này để tham gia nhóm.',
                    'pending_review' => 'Bạn đã gửi yêu cầu tham gia và đang chờ quản trị viên xem xét.',
                    'requires_approval' => 'Thành viên mới cần được quản trị viên phê duyệt trước khi tham gia nhóm này.',
                    'open_access' => 'Bạn có thể tham gia nhóm này ngay.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Hủy',
                    ],
                    'open_group' => [
                        'label' => 'Mở nhóm',
                    ],
                    'request_pending' => [
                        'label' => 'Đang chờ duyệt',
                    ],
                    'request_to_join' => [
                        'label' => 'Yêu cầu tham gia',
                    ],
                    'join_group' => [
                        'label' => 'Tham gia nhóm',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'Liên kết mời này không còn hiệu lực.',
                    'join_blocked' => 'Hiện bạn không thể dùng lời mời này để tham gia nhóm.',
                    'pending_request' => 'Yêu cầu tham gia của bạn đã được gửi và đang chờ xử lý.',
                    'request_sent' => 'Đã gửi yêu cầu tham gia của bạn đến quản trị viên.',
                ],
            ],
        ],

        'past_members' => [
            'heading' => [
                'label' => 'Thành viên cũ',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Tìm thành viên cũ',
                ],
            ],
            'labels' => [
                'no_results' => 'Không tìm thấy thành viên cũ',
                'reason_left' => 'Đã rời nhóm',
                'reason_removed' => 'Đã bị quản trị viên xóa khỏi nhóm',
                'reason_blocked' => 'Đã bị quản trị viên cấm',
                'at' => ':time',
            ],
        ],

        'blocked_members' => [
            'heading' => [
                'label' => 'Thành viên bị cấm',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Tìm thành viên bị cấm',
                ],
            ],
            'labels' => [
                'no_results' => 'Không tìm thấy thành viên bị cấm',
                'helper' => 'Thành viên bị cấm không thể tham gia lại cho đến khi lệnh cấm được gỡ bỏ.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Gỡ lệnh cấm',
                    'confirmation_message' => 'Bạn có chắc muốn gỡ lệnh cấm đối với :member không?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member có thể tham gia lại qua liên kết mời vào nhóm.',
            ],
        ],

        'banned_members' => [
            'heading' => [
                'label' => 'Thành viên bị cấm',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Tìm thành viên bị cấm',
                ],
            ],
            'labels' => [
                'no_results' => 'Không tìm thấy thành viên bị cấm',
                'helper' => 'Thành viên bị cấm không thể tham gia lại cho đến khi lệnh cấm được gỡ bỏ.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Gỡ lệnh cấm',
                    'confirmation_message' => 'Bạn có chắc muốn gỡ lệnh cấm đối với :member không?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member có thể tham gia lại qua liên kết mời vào nhóm.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => 'Đang tải…',
        'unread_count' => 'Số tin nhắn chưa đọc',
        'unread_dot' => 'Dấu chấm báo chưa đọc',
        'disappearing' => 'Tin nhắn tự biến mất',
        'close' => 'Đóng',
        'back' => 'Quay lại',
        'message' => 'Tin nhắn',
        'chat_options' => 'Tùy chọn trò chuyện',
        'more_options' => 'Tùy chọn khác',
        'new_chat' => 'Cuộc trò chuyện mới',
        'home' => 'Trang chủ',
        'emoji' => 'Biểu tượng cảm xúc',
        'attach' => 'Đính kèm',
        'send' => 'Gửi',
        'send_like' => 'Gửi lượt thích',
        'remove_upload' => 'Gỡ :file',
        'cancel_reply' => 'Hủy trả lời',
        'play' => 'Phát',
        'pause' => 'Tạm dừng',
        'mute' => 'Tắt tiếng',
        'download' => 'Tải :file xuống',
        'add_media' => 'Thêm ảnh và video',
        'add_files' => 'Thêm tệp',
        'group_photo' => 'Ảnh nhóm',
        'delete_photo' => 'Xóa ảnh',
        'edit_group_name' => 'Chỉnh sửa tên nhóm',
        'save_group_name' => 'Lưu tên nhóm',
        'edit_description' => 'Chỉnh sửa mô tả',
        'save_description' => 'Lưu mô tả',
        'link_options' => 'Tùy chọn liên kết',
        'link_name' => 'Tên liên kết',
        'remove_member' => 'Bỏ chọn :member',
        'member_actions' => 'Thao tác với :member',
        'search_conversations' => 'Tìm cuộc trò chuyện',
    ],

    'recording' => [
        'delete_question' => 'Xóa bản ghi này?',
        'keep' => 'Giữ lại',
        'voice_message' => 'Tin nhắn thoại',
        'video_message' => 'Tin nhắn video',
        'record_voice' => 'Ghi tin nhắn thoại',
        'record_video' => 'Quay tin nhắn video',
        'recorder' => 'Trình ghi',
        'starting' => 'Cho phép truy cập để tiếp tục…',
        'recording' => 'Đang ghi',
        'paused' => 'Đã tạm dừng',
        'sending' => 'Đang gửi…',
        'start' => 'Bắt đầu ghi',
        'pause' => 'Tạm dừng',
        'resume' => 'Tiếp tục',
        'stop' => 'Dừng',
        'retake' => 'Ghi lại',
        'delete' => 'Xóa',
        'send' => 'Gửi',
        'preview' => 'Nghe hoặc xem trước khi gửi',
        'live_preview' => 'Hình ảnh từ camera',
        'camera_label' => 'Camera',
        'microphone_label' => 'Micrô',
        'camera' => 'Camera :number',
        'microphone' => 'Micrô :number',
        'seek' => 'Tua',
        'fullscreen' => 'Toàn màn hình',
        'audio_unsupported' => 'Trình duyệt không phát được âm thanh này.',
        'denied' => 'Quyền dùng camera hoặc micrô bị từ chối. Hãy cho phép trong cài đặt trình duyệt.',
        'no_device' => 'Không có camera hoặc micrô.',
        'unsupported' => 'Trình duyệt không hỗ trợ ghi âm, ghi hình.',
        'insecure' => 'Cần kết nối bảo mật (HTTPS) để ghi.',
        'failed' => 'Không gửi được bản ghi. Hãy thử lại.',
        'too_large' => 'Video lớn hơn :size MB.',
        'too_long' => 'Video dài hơn :seconds giây.',
        'unavailable' => 'Máy chủ này không thể nhận tin nhắn thoại hoặc video.',
    ],

    'drop' => [
        'here' => 'Thả tệp vào đây để đính kèm',
        'busy' => 'Hãy đợi lượt tải lên hiện tại hoàn tất.',
        'unavailable' => 'Bạn không thể đính kèm tệp ở đây.',
    ],
    'important' => [
        'mark' => 'Đánh dấu quan trọng',
        'unmark' => 'Bỏ đánh dấu',
        'badge' => 'Quan trọng',
        'title' => 'Tin nhắn quan trọng',
        'empty' => 'Tin nhắn bạn đánh dấu quan trọng sẽ xuất hiện ở đây. Chỉ bạn nhìn thấy.',
        'more' => 'Xem thêm',
    ],

    'pins' => [
        'title' => 'Tin nhắn đã ghim',
        'pin' => 'Ghim',
        'unpin' => 'Bỏ ghim',
        'all' => 'Các tin nhắn đã ghim',
        'close' => 'Đóng',
        'unpin_all' => 'Bỏ ghim tất cả',
        'heading' => 'Ghim tin nhắn này?',
        'also_for' => 'Ghim cả cho :name',
        'cancel' => 'Hủy',
        'you_pinned' => 'Bạn đã ghim một tin nhắn',
        'pinned_by' => ':name đã ghim một tin nhắn',
        'line' => 'Đã ghim một tin nhắn',
    ],

    'reactions' => [
        'more' => 'Thêm cảm xúc',
        'title' => 'Cảm xúc',
        'quick' => 'Cảm xúc khi nhấn đúp',
        'change' => 'Đổi',
        'choose' => 'Chọn cảm xúc khi nhấn đúp',
        'off' => 'Tắt',
        'close' => 'Đóng',
    ],

    'read_info' => [
        'today' => 'Đã đọc: hôm nay lúc :time',
        'yesterday' => 'Đã đọc: hôm qua lúc :time',
        'on' => 'Đã đọc: :date lúc :time',
        'read' => 'Đã đọc',
        'seen_by' => 'Đã xem: :count',
    ],

    'search' => [
        'title' => 'Tìm tin nhắn',
        'placeholder' => 'Tìm',
        'close' => 'Đóng',
        'older' => 'Kết quả cũ hơn',
        'newer' => 'Kết quả mới hơn',
        'counter' => ':current / :total',
        'none' => 'Không tìm thấy',
        'from' => 'Từ',
        'members' => 'Tìm thành viên',
        'anyone' => 'Tất cả mọi người',
        'calendar' => 'Đến ngày',
        'previous_month' => 'Tháng trước',
        'next_month' => 'Tháng sau',
        'list' => 'Hiện dạng danh sách',
        'more' => 'Tải thêm',
        'all' => 'Tất cả',
        'media' => 'Phương tiện',
        'files' => 'Tệp',
        'links' => 'Liên kết',
        'music' => 'Nhạc',
        'voice' => 'Thoại',
        'shared' => 'Nội dung đã chia sẻ',
        'date' => 'Ngày',
        'show_in_chat' => 'Xem trong đoạn chat',
        'download' => 'Tải xuống',
        'file_name' => 'Tìm theo tên tệp',
        'hint' => 'Nhập để tìm trong tin nhắn',
    ],

    'calendar' => [
        'choose_month' => 'Chọn tháng và năm',
        'previous_year' => 'Năm trước',
        'next_year' => 'Năm sau',
        'clear' => 'Xóa ngày',
    ],

    'chat_menu' => [
        'no_reply' => 'Không cần trả lời',
        'open' => 'Mở',
        'read' => 'Đánh dấu đã đọc',
        'unread' => 'Đánh dấu là chưa đọc',
        'info' => 'Thông tin',
        'cancel' => 'Hủy',
    ],

    'mute' => [
        'mute' => 'Tắt thông báo',
        'unmute' => 'Bật thông báo',
        'muted' => 'Đã tắt thông báo',
        'mentions' => 'Bạn vẫn được thông báo khi có người nhắc đến bạn.',
        'hour' => 'Trong 1 giờ',
        'hours' => 'Trong 8 giờ',
        'week' => 'Trong 1 tuần',
        'forever' => 'Đến khi tôi bật lại',
    ],

    'history' => [
        'unread' => 'Tin nhắn chưa đọc',
        'first_unread' => 'Tin nhắn chưa đọc đầu tiên',
        'latest' => 'Đến tin nhắn mới nhất',
        'latest_new' => 'Đến tin nhắn mới nhất (:count tin mới)',
    ],

    'reorder' => [
        'earlier' => 'Chuyển :file lên trước',
        'later' => 'Chuyển :file ra sau',
        'moved' => ':file đã chuyển đến vị trí :position/:total',
    ],

    'next_unread' => [
        'pull' => 'Kéo lên để đến cuộc trò chuyện chưa đọc tiếp theo',
        'release' => 'Thả để mở cuộc trò chuyện tiếp theo',
        'none' => 'Không còn cuộc trò chuyện chưa đọc nào',
    ],

    'mentions' => [
        'label' => 'Nhắc đến thành viên',
    ],
];
