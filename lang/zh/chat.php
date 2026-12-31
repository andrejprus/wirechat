<?php

return [

    'labels' => [
        'tampered' => '无法显示此消息：未通过安全检查。',
        'self_read_only' => '收藏夹仅用于保存：将消息转发到这里即可保留。',
        'writing_unavailable' => '此视图暂时无法输入消息。',
        'only_admins_can_send' => '仅管理员可发送消息',
        'video_unsupported' => '你的浏览器不支持 HTML5 视频',
        'validation_error' => '验证失败：:error',
        'upload_failed' => '文件上传失败。',
        'this_app' => '此应用',
        'edited' => '已编辑',
        'message_actions' => '消息操作',
        'you_replied_to_yourself' => '你回复了自己的消息',
        'participant_replied_to_you' => ':sender 回复了你',
        'participant_replied_to_themself' => ':sender 回复了自己的消息',
        'participant_replied_other_participant' => ':sender 回复了 :receiver',
        'you' => '你',
        'user' => '用户',
        'replying_to' => '正在回复 :participant',
        'replying_to_yourself' => '正在回复自己的消息',
        'attachment' => '附件',
    ],

    'inputs' => [
        'message' => [
            'label' => '消息',
            'placeholder' => '输入消息',
        ],
        'media' => [
            'label' => '媒体',
            'placeholder' => '媒体',
        ],
        'files' => [
            'label' => '文件',
            'placeholder' => '文件',
        ],
    ],

    'message_groups' => [
        'today' => '今天',
        'yesterday' => '昨天',
    ],

    'date_formats' => [
        'date' => 'Y年n月j日',
        'date_time' => 'Y年n月j日 H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => '分类',
        'emojiUnsupportedMessage' => '你的浏览器不支持彩色表情符号。',
        'favoritesLabel' => '收藏',
        'loadingMessage' => '正在加载…',
        'networkErrorMessage' => '无法加载表情符号。',
        'regionLabel' => '选择表情符号',
        'searchDescription' => '显示搜索结果后，按上下方向键选择，再按回车键确认。',
        'searchLabel' => '搜索',
        'searchResultsLabel' => '搜索结果',
        'skinToneDescription' => '展开后，按上下方向键选择，再按回车键确认。',
        'skinToneLabel' => '选择肤色（当前为{skinTone}）',
        'skinTonesLabel' => '肤色',
        'skinTones' => [
            '默认',
            '浅肤色',
            '中等偏浅肤色',
            '中等肤色',
            '中等偏深肤色',
            '深肤色',
        ],
        'categories' => [
            'custom' => '自定义',
            'smileys-emotion' => '笑脸和表情',
            'people-body' => '人物和身体',
            'animals-nature' => '动物和自然',
            'food-drink' => '食物和饮料',
            'travel-places' => '旅行和地点',
            'activities' => '活动',
            'objects' => '物品',
            'symbols' => '符号',
            'flags' => '旗帜',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => '复制',
            'success_message' => '消息已复制',
            'prompt' => '复制消息',
        ],
        'download_attachment' => [
            'label' => '下载',
        ],
        'edit_message' => [
            'label' => '编辑',
            'heading' => '编辑消息',
            'save' => '保存',
            'cancel' => '取消',
        ],
        'react' => [
            'label' => '用 :emoji 回应',
        ],
        'open_group_info' => [
            'label' => '群聊信息',
        ],
        'open_chat_info' => [
            'label' => '聊天信息',
        ],
        'close_chat' => [
            'label' => '关闭聊天',
        ],
        'clear_chat' => [
            'label' => '清空聊天记录',
            'confirmation_message' => '确定要清空聊天记录吗？只会清空你这边的记录，其他参与者的记录不受影响。',
        ],
        'delete_chat' => [
            'label' => '删除聊天',
            'confirmation_message' => '确定要删除此聊天吗？只会删除你这边的聊天，其他参与者仍可查看。',
        ],
        'delete_for_everyone' => [
            'label' => '为所有人删除消息',
            'confirmation_message' => '确定吗？',
        ],
        'delete_for_me' => [
            'label' => '仅在我这边删除',
            'confirmation_message' => '确定吗？',
        ],
        'delete_message' => [
            'label' => '删除',
            'heading' => '删除这条消息？',
            'heading_many' => '删除所选消息？',
            'also_for' => '同时为 :name 删除',
            'cancel' => '取消',
            'confirm' => '删除',
            'deleted_quote' => '消息已删除',
        ],
        'forward' => [
            'label' => '转发',
            'select' => '选择',
            'from' => '转发自',
            'heading' => '转发消息 (:count)',
            'search' => '搜索聊天和联系人',
            'saved' => '收藏夹',
            'hide_name' => '隐藏发送者名称',
            'hide_captions' => '隐藏说明文字',
            'comment' => '添加评论',
            'send' => '发送',
            'sent' => '已转发。聊天数：:count',
            'file_failed' => '未转发：此服务器无法处理其中一个文件。',
            'cancel' => '取消',
            'selected' => '已选择：',
        ],
        'quote' => [
            'label' => '引用',
            'heading' => '选择要引用的部分',
            'confirm' => '引用所选内容',
            'cancel' => '取消',
            'jump' => '查看被引用的消息',
        ],
        'reply' => [
            'label' => '回复',
        ],
        'exit_group' => [
            'label' => '退出群聊',
            'confirmation_message' => '确定要退出该群聊吗？',
        ],
        'upload_file' => [
            'label' => '文件',
        ],
        'upload_media' => [
            'label' => '照片和视频',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => '不能退出与自己的聊天或私聊。',
        'owner_cannot_exit_conversation' => '群主不能退出群聊。',
        'rate_limit' => '操作过于频繁，请稍后再试。',
        'conversation_not_found' => '未找到聊天。',
        'conversation_id_required' => '需要提供聊天 ID。',
        'invalid_conversation_input' => '输入的聊天信息无效。',
        'replies_unavailable' => '无法在此聊天中发送消息。',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => '接受此请求后才能查看附件。',
            'heading' => '消息请求',
            'description' => '请先打开聊天并接受请求，然后再回复。',
            'outgoing_notice' => '此消息请求仍在等待处理。对方可以先查看聊天记录，再决定是否加入。',
        ],
        'actions' => [
            'accept' => [
                'label' => '接受',
            ],
            'dismiss' => [
                'label' => '拒绝',
            ],
        ],
        'messages' => [
            'accepted' => '已接受消息请求。',
            'dismissed' => '已拒绝消息请求。',
            'accept_required' => '请先接受此消息请求，再发送消息。',
            'unavailable' => '目前无法向此人发送消息请求。',
            'pending_limit' => '请求被接受前最多可发送 :limit 条消息。你还可以发送 :remaining 条。',
            'some_not_sent' => '目前无法发送消息请求，因此未能发送给 :count 位收件人。',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => '聊天信息',
        ],
        'actions' => [
            'message' => ['label' => '消息'],
            'search' => ['label' => '搜索'],
            'more' => ['label' => '更多'],
            'delete_chat' => [
                'label' => '删除聊天',
                'confirmation_message' => '确定要删除此聊天吗？只会删除你这边的聊天，其他参与者仍可查看。',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => '仅支持私聊和与自己的聊天。',
        ],
    ],

    'group' => [
        'verified' => '已认证群组',
        'announcement' => '公告',
        'invite_message' => [
            'labels' => [
                'type' => '群聊邀请',
            ],
            'actions' => [
                'view_group' => [
                    'label' => '查看群聊',
                ],
            ],
        ],

        'info' => [
            'heading' => [
                'label' => '群聊信息',
            ],
            'labels' => [
                'members' => '群成员',
                'add_description' => '添加群简介',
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
                'photo' => [
                    'label' => '照片',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => '确定要删除这张照片吗？',
                ],
                'delete_group' => [
                    'label' => '解散群聊',
                    'confirmation_message' => '确定要解散该群聊吗？',
                    'helper_text' => '解散群聊前，请先移除所有群成员。',
                ],
                'add_members' => [
                    'label' => '添加成员',
                ],
                'group_permissions' => [
                    'label' => '群权限',
                ],
                'invite_via_link' => [
                    'label' => '通过群链接邀请',
                ],
                'exit_group' => [
                    'label' => '退出群聊',
                    'confirmation_message' => '确定要退出该群聊吗？',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => '你没有编辑该群信息的权限。',
                'invalid_conversation_type_error' => '仅支持群聊。',
            ],
        ],

        'members' => [
            'heading' => [
                'label' => '群成员',
            ],
            'inputs' => [
                'search' => [
                    'label' => '搜索',
                    'placeholder' => '搜索群成员',
                ],
            ],
            'labels' => [
                'members' => '群成员',
                'owner' => '群主',
                'admin' => '管理员',
                'no_members_found' => '未找到成员',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => '给自己发消息',
                ],
                'send_message_to_member' => [
                    'label' => '给 :member 发消息',
                ],
                'dismiss_admin' => [
                    'label' => '取消管理员资格',
                    'confirmation_message' => '确定要取消 :member 的管理员资格吗？',
                ],
                'make_admin' => [
                    'label' => '设为管理员',
                    'confirmation_message' => '确定要将 :member 设为管理员吗？',
                ],
                'remove_from_group' => [
                    'label' => '移出群聊',
                    'confirmation_message' => '确定要将 :member 移出该群聊吗？',
                ],
                'block_member' => [
                    'label' => '移出并禁止加入',
                    'confirmation_message' => '确定要将 :member 移出群聊并禁止其重新加入吗？',
                ],
                'ban_member' => [
                    'label' => '移出并禁止加入',
                    'confirmation_message' => '确定要将 :member 移出群聊并禁止其重新加入吗？',
                ],
                'past_members' => [
                    'label' => '历史成员',
                ],
                'blocked_members' => [
                    'label' => '禁止加入的成员',
                ],
                'banned_members' => [
                    'label' => '禁止加入的成员',
                ],
                'load_more' => [
                    'label' => '加载更多',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => '仅支持群聊。',
            ],
        ],

        'add_members' => [
            'heading' => [
                'label' => '添加成员',
            ],
            'inputs' => [
                'search' => [
                    'label' => '搜索',
                    'placeholder' => '搜索',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => '保存',
                ],
                'invite_via_link' => [
                    'label' => '通过链接邀请入群',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => '仅支持群聊。',
                'members_limit_error' => '群成员不能超过 :count 人。',
                'member_already_exists' => '已加入群聊',
                'member_blocked' => '已被禁止加入该群聊',
                'group_add_privacy_denied' => ':member 不允许他人将其添加到群聊。',
                'group_add_contacts_only' => '你还没有和 :member 聊过天，无法将其添加到群聊。',
                'group_add_contacts_only_invite' => '你还没有和 :member 聊过天，无法直接添加。请向对方发送群邀请链接。',
                'contacts_only_hint' => '只能添加与你聊过天的人。',
                'contacts_only_hint_invite' => '只能添加与你聊过天的人。其他人可以通过邀请链接加入。',
                'contacts_only_hint_after_create' => '只能添加与你聊过天的人。创建群聊后，请将邀请链接分享给其他人。',
                'contacts_only_label' => '尚未聊过天',
            ],
        ],

        'permissions' => [
            'heading' => [
                'label' => '权限',
            ],
            'inputs' => [
                'search' => [
                    'label' => '搜索',
                    'placeholder' => '搜索',
                ],
            ],
            'labels' => [
                'members_can' => '成员权限',
                'admins_can' => '管理员权限',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => '编辑群信息',
                    'helper_text' => '包括群名称、头像和简介',
                ],
                'send_messages' => [
                    'label' => '发送消息',
                ],
                'add_other_members' => [
                    'label' => '添加其他成员',
                ],
                'invite_others_via_link' => [
                    'label' => '通过链接邀请他人',
                    'helper_text' => '允许成员复制并发送群聊的主邀请链接',
                ],
                'admin_approval' => [
                    'label' => '审核新成员',
                    'helper_text' => '通过邀请链接加入的人需要管理员批准',
                ],
            ],
            'messages' => [],
        ],

        'invite_link' => [
            'heading' => [
                'label' => '邀请链接',
            ],
            'labels' => [
                'description' => '任何有账号的人都可以打开这些链接，并按你设置的入群条件加入群聊。',
                'primary_link' => '主链接',
                'admin_approval_enabled' => '加入该群聊需要管理员批准。',
                'admin_approval_disabled' => '加入该群聊无需管理员批准。',
                'primary_link_usage_empty' => '还没有人加入',
                'primary_link_usage_limited' => '已使用 :usages / :limit 次',
                'primary_link_usage_total' => '已有 :usages 人加入',
                'group_access' => '入群方式',
                'group_access_requires_approval' => '通过这些链接入群需要管理员批准。',
                'group_access_open' => '打开这些链接即可直接入群。',
                'join_requests' => '入群申请',
                'join_requests_helper' => '查看申请加入该群聊的人。',
                'additional_links' => '其他链接',
                'additional_links_helper' => '可创建更多邀请链接，并分别设置有效期和使用次数上限。',
                'additional_link_usage_limited' => '已使用 :usages / :limit 次',
                'additional_link_usage_total' => '已使用 :usages 次',
                'additional_link_expires' => ':time到期',
                'additional_link_never_expires' => '永久有效',
                'additional_links_empty' => '暂无其他链接。你可以为限时活动、临时邀请或特定人员入群创建专用链接。',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => '群权限',
                ],
                'send_via_chat' => [
                    'label' => '通过聊天发送链接',
                ],
                'copy_link' => [
                    'label' => '复制链接',
                ],
                'reset_link' => [
                    'label' => '重置链接',
                ],
                'create_new_link' => [
                    'label' => '创建新链接',
                ],
                'load_more' => [
                    'label' => '加载更多',
                ],
            ],
            'messages' => [
                'copied_success' => '已复制邀请链接。',
                'copy_prompt' => '复制此链接',
                'reset_success' => '已重置群邀请链接。',
            ],
            'create' => [
                'heading' => [
                    'label' => '新邀请链接',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => '链接名称（选填）',
                        'helper_text' => '仅管理员可见此名称。',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => '链接有效期',
                    ],
                    'usage' => [
                        'label' => '入群人数上限',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 小时',
                        '1_day' => '1 天',
                        '1_week' => '1 周',
                        'never' => '永不过期',
                    ],
                    'usage' => [
                        'unlimited' => '不限',
                    ],
                ],
                'labels' => [
                    'approval_notice' => '入群审批仍按群设置执行。公开群可以直接加入，私密群和开启入群审批的群需要先提交申请。',
                ],
                'actions' => [
                    'create' => [
                        'label' => '创建链接',
                    ],
                ],
                'messages' => [
                    'created_success' => '已创建邀请链接。',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => '邀请链接',
                ],
                'labels' => [
                    'link' => '链接',
                    'created_by' => '链接创建者',
                    'unknown' => '未知',
                    'uses' => '使用次数',
                    'limit' => '上限',
                    'unlimited' => '不限',
                    'expires' => '到期时间',
                    'never' => '永不过期',
                    'keep_current' => '保持不变：:value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => '编辑链接',
                    ],
                    'save' => [
                        'label' => '保存更改',
                    ],
                    'copy_link' => [
                        'label' => '复制链接',
                    ],
                    'share_link' => [
                        'label' => '分享链接',
                    ],
                    'revoke' => [
                        'label' => '撤销链接',
                    ],
                ],
                'messages' => [
                    'updated_success' => '邀请链接已更新。',
                    'limit_too_low' => '请选择大于目前使用次数（:count）的上限。',
                    'copied_success' => '已复制邀请链接。',
                    'copy_prompt' => '复制此链接',
                    'revoke_confirmation' => '确定要撤销此邀请链接吗？',
                    'revoked_success' => '已撤销邀请链接。',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => '发送邀请链接',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => '搜索用户',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => '发送',
                    ],
                ],
                'messages' => [
                    'invite_message' => '通过此邀请链接加入“:group”： :url',
                    'unavailable_left' => ':member 已退出该群聊，需要本人打开邀请链接才能重新加入。',
                    'unavailable_removed' => ':member 已被移出该群聊，无法接收群邀请链接。',
                    'unavailable_blocked' => ':member 已被禁止加入该群聊，无法接收群邀请链接。',
                    'sent_success' => '已将邀请链接发送至 :count 个会话。',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => '有人邀请你加入群聊',
                    'group_fallback' => '群聊',
                    'invite_title' => '群聊邀请',
                    'members_count' => ':count 名成员',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => '取消',
                    ],
                    'continue' => [
                        'label' => '继续',
                    ],
                    'join_group' => [
                        'label' => '加入群聊',
                    ],
                    'request_to_join' => [
                        'label' => '申请加入',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => '有人邀请你加入 :app 上的这个群聊。',
                    'join_directly' => '通过此邀请链接即可直接加入该群聊。',
                    'request_required' => '新成员需要管理员批准才能加入该群聊。',
                    'request_pending' => '你的入群申请正在等待管理员批准。',
                    'request_submitted' => '已将你的入群申请发送给群管理员。',
                    'join_blocked' => '目前无法通过此邀请链接加入该群聊。',
                ],
            ],
        ],

        'join' => [
            'requests' => [
                'heading' => [
                    'label' => '入群申请',
                ],
                'labels' => [
                    'description' => '查看并处理通过邀请链接提交的所有入群申请。',
                    'review' => '审核',
                    'summary' => '条入群申请',
                    'unknown_user' => '未知用户',
                    'requested_at' => ':time提交申请',
                    'via_invite_link' => '通过邀请链接',
                    'empty_state' => '目前没有待处理的入群申请。',
                    'count' => ':count 条入群申请',
                ],
                'actions' => [
                    'approve' => [
                        'label' => '添加到群聊',
                    ],
                    'approve_all' => [
                        'label' => '全部批准',
                        'confirmation_message' => '确定要批准所有待处理的入群申请吗？',
                    ],
                    'dismiss' => [
                        'label' => '拒绝',
                    ],
                    'dismiss_banner' => [
                        'label' => '关闭入群申请横幅',
                    ],
                    'dismiss_all' => [
                        'label' => '全部拒绝',
                        'confirmation_message' => '确定要拒绝所有待处理的入群申请吗？',
                    ],
                    'load_more' => [
                        'label' => '加载更多',
                    ],
                ],
                'messages' => [
                    'not_approved' => '有 :count 条申请未获批准。群人数已满或邀请链接已失效。',
                    'invite_inactive' => '此邀请链接已失效，无法批准申请。',
                    'approved_success' => '已批准入群申请。',
                    'approved_all_success' => '已批准 :count 条入群申请。',
                    'dismissed_success' => '已拒绝入群申请。',
                    'dismissed_all_success' => '已拒绝 :count 条入群申请。',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => '加入群聊',
                ],
                'labels' => [
                    'default_group_name' => '群聊',
                    'members_count' => ':count 名成员',
                    'more_members' => '另有 :count 名成员',
                    'already_member' => '你已经是该群成员。',
                    'join_blocked' => '目前无法通过此邀请加入该群聊。',
                    'pending_review' => '你已提交入群申请，正在等待管理员审核。',
                    'requires_approval' => '新成员需要管理员批准才能加入该群聊。',
                    'open_access' => '你可以直接加入该群聊。',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => '取消',
                    ],
                    'open_group' => [
                        'label' => '打开群聊',
                    ],
                    'request_pending' => [
                        'label' => '等待审核',
                    ],
                    'request_to_join' => [
                        'label' => '申请加入',
                    ],
                    'join_group' => [
                        'label' => '加入群聊',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => '此邀请链接已失效。',
                    'join_blocked' => '目前无法通过此邀请加入该群聊。',
                    'pending_request' => '你的入群申请已提交，正在等待处理。',
                    'request_sent' => '已将你的入群申请发送给管理员。',
                ],
            ],
        ],

        'past_members' => [
            'heading' => [
                'label' => '历史成员',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '搜索历史成员',
                ],
            ],
            'labels' => [
                'no_results' => '未找到历史成员',
                'reason_left' => '已退出群聊',
                'reason_removed' => '已被管理员移出群聊',
                'reason_blocked' => '已被管理员禁止加入',
                'at' => ':time',
            ],
        ],

        'blocked_members' => [
            'heading' => [
                'label' => '禁止加入的成员',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '搜索禁止加入的成员',
                ],
            ],
            'labels' => [
                'no_results' => '未找到禁止加入的成员',
                'helper' => '解除限制前，这些成员无法重新加入群聊。',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => '解除入群限制',
                    'confirmation_message' => '确定要解除对 :member 的入群限制吗？',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member 现在可以通过群邀请链接重新加入。',
            ],
        ],

        'banned_members' => [
            'heading' => [
                'label' => '禁止加入的成员',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '搜索禁止加入的成员',
                ],
            ],
            'labels' => [
                'no_results' => '未找到禁止加入的成员',
                'helper' => '解除限制前，这些成员无法重新加入群聊。',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => '解除入群限制',
                    'confirmation_message' => '确定要解除对 :member 的入群限制吗？',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member 现在可以通过群邀请链接重新加入。',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => '正在加载…',
        'unread_count' => '未读消息数',
        'unread_dot' => '未读标记',
        'disappearing' => '自动消失的消息',
        'close' => '关闭',
        'back' => '返回',
        'message' => '消息',
        'chat_options' => '聊天选项',
        'more_options' => '更多选项',
        'new_chat' => '新建聊天',
        'home' => '首页',
        'emoji' => '表情符号',
        'attach' => '添加附件',
        'send' => '发送',
        'send_like' => '点赞',
        'remove_upload' => '移除 :file',
        'cancel_reply' => '取消回复',
        'play' => '播放',
        'pause' => '暂停',
        'mute' => '静音',
        'download' => '下载 :file',
        'add_media' => '添加照片和视频',
        'add_files' => '添加文件',
        'group_photo' => '群头像',
        'delete_photo' => '删除照片',
        'edit_group_name' => '编辑群名称',
        'save_group_name' => '保存群名称',
        'edit_description' => '编辑简介',
        'save_description' => '保存简介',
        'link_options' => '链接选项',
        'link_name' => '链接名称',
        'remove_member' => '取消选择 :member',
        'member_actions' => '对 :member 的操作',
        'search_conversations' => '搜索聊天',
    ],

    'recording' => [
        'delete_question' => '删除这段录制内容？',
        'keep' => '保留',
        'voice_message' => '语音消息',
        'video_message' => '视频消息',
        'record_voice' => '录制语音消息',
        'record_video' => '录制视频消息',
        'recorder' => '录制器',
        'starting' => '请允许访问以继续…',
        'recording' => '正在录制',
        'paused' => '已暂停',
        'sending' => '正在发送…',
        'start' => '开始录制',
        'pause' => '暂停',
        'resume' => '继续',
        'stop' => '停止',
        'retake' => '重新录制',
        'delete' => '删除',
        'send' => '发送',
        'preview' => '发送前请试听或预览',
        'live_preview' => '摄像头预览',
        'camera_label' => '摄像头',
        'microphone_label' => '麦克风',
        'camera' => '摄像头 :number',
        'microphone' => '麦克风 :number',
        'seek' => '调整进度',
        'fullscreen' => '全屏',
        'audio_unsupported' => '您的浏览器无法播放此音频。',
        'denied' => '摄像头或麦克风的访问被拒绝。请在浏览器设置中允许。',
        'no_device' => '没有可用的摄像头或麦克风。',
        'unsupported' => '您的浏览器不支持录制。',
        'insecure' => '录制需要安全的 (HTTPS) 连接。',
        'failed' => '录制内容发送失败，请重试。',
        'too_large' => '视频超过 :size MB。',
        'too_long' => '视频超过 :seconds 秒。',
        'unavailable' => '此服务器无法接收语音或视频消息。',
    ],

    'drop' => [
        'here' => '将文件拖到此处即可添加',
        'busy' => '请等待当前上传完成。',
        'unavailable' => '无法在此添加文件。',
    ],
    'important' => [
        'mark' => '标记为重要',
        'unmark' => '取消标记',
        'badge' => '重要',
        'title' => '重要消息',
        'empty' => '您标记为重要的消息会显示在这里，仅您自己可见。',
        'more' => '显示更多',
    ],

    'pins' => [
        'title' => '置顶消息',
        'pin' => '置顶',
        'unpin' => '取消置顶',
        'all' => '置顶消息列表',
        'close' => '关闭',
        'unpin_all' => '全部取消置顶',
        'heading' => '置顶这条消息？',
        'also_for' => '同时为 :name 置顶',
        'cancel' => '取消',
        'you_pinned' => '你置顶了一条消息',
        'pinned_by' => ':name 置顶了一条消息',
        'line' => '置顶了一条消息',
    ],

    'reactions' => [
        'more' => '更多回应',
        'title' => '回应',
        'quick' => '双击回应',
        'change' => '更改',
        'choose' => '选择双击时的回应',
        'off' => '关闭',
        'close' => '关闭',
    ],

    'read_info' => [
        'today' => '已读：今天 :time',
        'yesterday' => '已读：昨天 :time',
        'on' => '已读：:date :time',
        'read' => '已读',
        'seen_by' => '已查看：:count',
    ],

    'search' => [
        'title' => '搜索消息',
        'placeholder' => '搜索',
        'close' => '关闭',
        'older' => '更早的结果',
        'newer' => '更新的结果',
        'counter' => ':current / :total',
        'none' => '未找到任何内容',
        'from' => '发送者',
        'members' => '搜索成员',
        'anyone' => '所有人',
        'calendar' => '跳转到日期',
        'previous_month' => '上个月',
        'next_month' => '下个月',
        'list' => '以列表显示',
        'more' => '加载更多',
        'all' => '全部',
        'media' => '媒体',
        'files' => '文件',
        'links' => '链接',
        'music' => '音乐',
        'voice' => '语音',
        'shared' => '共享媒体',
        'date' => '日期',
        'show_in_chat' => '在聊天中显示',
        'download' => '下载',
        'file_name' => '按文件名搜索',
        'hint' => '输入以搜索消息',
    ],

    'calendar' => [
        'choose_month' => '选择年月',
        'previous_year' => '上一年',
        'next_year' => '下一年',
        'clear' => '清除日期',
    ],

    'chat_menu' => [
        'no_reply' => '无需回复',
        'open' => '打开',
        'read' => '标为已读',
        'unread' => '标记为未读',
        'info' => '信息',
        'cancel' => '取消',
    ],

    'mute' => [
        'mute' => '将通知静音',
        'unmute' => '开启通知',
        'muted' => '已静音',
        'mentions' => '提及你时仍会通知。',
        'hour' => '1 小时',
        'hours' => '8 小时',
        'week' => '1 周',
        'forever' => '直到我开启',
    ],

    'history' => [
        'unread' => '未读消息',
        'first_unread' => '第一条未读消息',
        'latest' => '跳到最新消息',
        'latest_new' => '跳到最新消息（:count 条新消息）',
    ],

    'reorder' => [
        'earlier' => '将 :file 前移',
        'later' => '将 :file 后移',
        'moved' => ':file 已移到第 :position 位（共 :total 个）',
    ],

    'next_unread' => [
        'pull' => '上拉查看下一个未读聊天',
        'release' => '松开打开下一个聊天',
        'none' => '没有其他未读聊天',
    ],

    'mentions' => [
        'label' => '提及成员',
    ],
];
