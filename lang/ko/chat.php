<?php

return [

    'labels' => [
        'tampered' => '이 메시지는 표시할 수 없습니다. 보안 검사를 통과하지 못했습니다.',
        'self_read_only' => '저장한 메시지는 보관함입니다. 보관할 메시지를 여기로 전달하세요.',
        'writing_unavailable' => '이 화면에서는 아직 메시지를 쓸 수 없습니다.',
        'only_admins_can_send' => '관리자만 메시지를 보낼 수 있습니다',
        'video_unsupported' => '사용 중인 브라우저는 HTML5 동영상을 지원하지 않습니다',
        'validation_error' => '입력 오류: :error',
        'upload_failed' => '파일을 업로드하지 못했습니다.',
        'this_app' => '이 앱',
        'edited' => '수정됨',
        'message_actions' => '메시지 메뉴',
        'you_replied_to_yourself' => '내 메시지에 답장했습니다',
        'participant_replied_to_you' => ':sender님이 내 메시지에 답장했습니다',
        'participant_replied_to_themself' => ':sender님이 자신의 메시지에 답장했습니다',
        'participant_replied_other_participant' => ':sender의 답장 (받는 사람: :receiver)',
        'you' => '나',
        'user' => '사용자',
        'replying_to' => ':participant님에게 답장 중',
        'replying_to_yourself' => '내 메시지에 답장 중',
        'attachment' => '첨부 파일',
    ],

    'inputs' => [
        'message' => [
            'label' => '메시지',
            'placeholder' => '메시지 입력',
        ],
        'media' => [
            'label' => '미디어',
            'placeholder' => '미디어',
        ],
        'files' => [
            'label' => '파일',
            'placeholder' => '파일',
        ],
    ],

    'message_groups' => [
        'today' => '오늘',
        'yesterday' => '어제',
    ],

    'date_formats' => [
        'date' => 'Y년 n월 j일',
        'date_time' => 'Y년 n월 j일 H:i',
    ],

    'emoji_picker' => [
        'categoriesLabel' => '카테고리',
        'emojiUnsupportedMessage' => '사용 중인 브라우저는 컬러 이모지를 지원하지 않습니다.',
        'favoritesLabel' => '즐겨찾기',
        'loadingMessage' => '불러오는 중…',
        'networkErrorMessage' => '이모지를 불러오지 못했습니다.',
        'regionLabel' => '이모지 선택기',
        'searchDescription' => '검색 결과가 나오면 위아래 방향키로 이동하고 Enter 키로 선택하세요.',
        'searchLabel' => '검색',
        'searchResultsLabel' => '검색 결과',
        'skinToneDescription' => '목록을 펼친 후 위아래 방향키로 이동하고 Enter 키로 선택하세요.',
        'skinToneLabel' => '피부색 선택(현재 {skinTone})',
        'skinTonesLabel' => '피부색',
        'skinTones' => [
            '기본',
            '밝은 피부색',
            '약간 밝은 피부색',
            '중간 피부색',
            '약간 어두운 피부색',
            '어두운 피부색',
        ],
        'categories' => [
            'custom' => '사용자 지정',
            'smileys-emotion' => '표정과 감정',
            'people-body' => '사람과 신체',
            'animals-nature' => '동물과 자연',
            'food-drink' => '음식과 음료',
            'travel-places' => '여행과 장소',
            'activities' => '활동',
            'objects' => '사물',
            'symbols' => '기호',
            'flags' => '깃발',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => '복사',
            'success_message' => '메시지를 복사했습니다',
            'prompt' => '메시지 복사',
        ],
        'download_attachment' => [
            'label' => '다운로드',
        ],
        'edit_message' => [
            'label' => '수정',
            'heading' => '메시지 수정',
            'save' => '저장',
            'cancel' => '취소',
        ],
        'react' => [
            'label' => ':emoji 반응 남기기',
        ],
        'open_group_info' => [
            'label' => '그룹 정보',
        ],
        'open_chat_info' => [
            'label' => '채팅 정보',
        ],
        'close_chat' => [
            'label' => '채팅 닫기',
        ],
        'clear_chat' => [
            'label' => '채팅 기록 지우기',
            'confirmation_message' => '채팅 기록을 지울까요? 내 기록만 지워지며 다른 참여자의 기록은 그대로 남습니다.',
        ],
        'delete_chat' => [
            'label' => '채팅 삭제',
            'confirmation_message' => '이 채팅을 삭제할까요? 내 목록에서만 삭제되며 다른 참여자의 채팅은 그대로 남습니다.',
        ],
        'delete_for_everyone' => [
            'label' => '모든 참여자에게서 삭제',
            'confirmation_message' => '계속할까요?',
        ],
        'delete_for_me' => [
            'label' => '나에게서만 삭제',
            'confirmation_message' => '계속할까요?',
        ],
        'delete_message' => [
            'label' => '삭제',
            'heading' => '메시지를 삭제할까요?',
            'heading_many' => '선택한 메시지를 삭제할까요?',
            'also_for' => ':name님에게서도 삭제',
            'cancel' => '취소',
            'confirm' => '삭제',
            'deleted_quote' => '삭제된 메시지',
        ],
        'forward' => [
            'label' => '전달',
            'select' => '선택',
            'from' => '전달한 사람:',
            'heading' => '메시지 전달 (:count)',
            'search' => '채팅 및 사용자 검색',
            'saved' => '저장한 메시지',
            'hide_name' => '보낸 사람 이름 숨기기',
            'hide_captions' => '캡션 숨기기',
            'comment' => '댓글 추가',
            'send' => '보내기',
            'sent' => '전달했습니다. 채팅 수: :count',
            'file_failed' => '전달하지 않았습니다. 이 서버에서 파일 중 하나를 처리할 수 없었습니다.',
            'cancel' => '취소',
            'selected' => '선택됨:',
        ],
        'quote' => [
            'label' => '인용',
            'heading' => '인용할 부분을 선택하세요',
            'confirm' => '선택 부분 인용',
            'cancel' => '취소',
            'jump' => '인용한 메시지 보기',
        ],
        'reply' => [
            'label' => '답장',
        ],
        'exit_group' => [
            'label' => '그룹 나가기',
            'confirmation_message' => '이 그룹에서 나갈까요?',
        ],
        'upload_file' => [
            'label' => '파일',
        ],
        'upload_media' => [
            'label' => '사진 및 동영상',
        ],
    ],

    'messages' => [
        'cannot_exit_self_or_private_conversation' => '나와의 채팅이나 일대일 채팅에서는 나갈 수 없습니다.',
        'owner_cannot_exit_conversation' => '소유자는 채팅에서 나갈 수 없습니다.',
        'rate_limit' => '시도 횟수가 너무 많습니다. 잠시 후 다시 시도해 주세요.',
        'conversation_not_found' => '채팅을 찾을 수 없습니다.',
        'conversation_id_required' => '채팅 ID가 필요합니다.',
        'invalid_conversation_input' => '입력한 채팅 정보가 올바르지 않습니다.',
        'replies_unavailable' => '이 채팅에서는 메시지를 보낼 수 없습니다.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => '요청을 수락할 때까지 첨부 파일은 표시되지 않습니다.',
            'heading' => '메시지 요청',
            'description' => '답장하려면 채팅을 열고 요청을 수락하세요.',
            'outgoing_notice' => '이 메시지 요청은 아직 수락 대기 중입니다. 상대방은 참여하기 전에 대화 내용을 확인할 수 있습니다.',
        ],
        'actions' => [
            'accept' => [
                'label' => '수락',
            ],
            'dismiss' => [
                'label' => '거절',
            ],
        ],
        'messages' => [
            'accepted' => '메시지 요청을 수락했습니다.',
            'dismissed' => '메시지 요청을 거절했습니다.',
            'accept_required' => '메시지를 보내려면 먼저 이 메시지 요청을 수락하세요.',
            'unavailable' => '지금은 이 사용자에게 메시지 요청을 보낼 수 없습니다.',
            'pending_limit' => '요청이 수락되기 전에는 메시지를 :limit개까지 보낼 수 있습니다. 앞으로 :remaining개 더 보낼 수 있습니다.',
            'some_not_sent' => '지금은 메시지 요청을 보낼 수 없어 :count명에게 전송하지 못했습니다.',
        ],
    ],

    'info' => [
        'heading' => [
            'label' => '채팅 정보',
        ],
        'actions' => [
            'message' => ['label' => '메시지'],
            'search' => ['label' => '검색'],
            'more' => ['label' => '더보기'],
            'delete_chat' => [
                'label' => '채팅 삭제',
                'confirmation_message' => '이 채팅을 삭제할까요? 내 목록에서만 삭제되며 다른 참여자의 채팅은 그대로 남습니다.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => '일대일 채팅과 나와의 채팅에서만 사용할 수 있습니다.',
        ],
    ],

    'group' => [
        'verified' => '인증된 그룹',
        'announcement' => '공지',
        'invite_message' => [
            'labels' => [
                'type' => '그룹 채팅 초대',
            ],
            'actions' => [
                'view_group' => [
                    'label' => '그룹 보기',
                ],
            ],
        ],

        'info' => [
            'heading' => [
                'label' => '그룹 정보',
            ],
            'labels' => [
                'members' => '멤버',
                'add_description' => '그룹 설명 추가',
            ],
            'inputs' => [
                'name' => [
                    'label' => '그룹 이름',
                    'placeholder' => '이름 입력',
                ],
                'description' => [
                    'label' => '설명',
                    'placeholder' => '선택 사항',
                ],
                'photo' => [
                    'label' => '사진',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => '사진을 삭제할까요?',
                ],
                'delete_group' => [
                    'label' => '그룹 삭제',
                    'confirmation_message' => '이 그룹을 삭제할까요?',
                    'helper_text' => '그룹을 삭제하려면 먼저 모든 멤버를 내보내세요.',
                ],
                'add_members' => [
                    'label' => '멤버 추가',
                ],
                'group_permissions' => [
                    'label' => '그룹 권한',
                ],
                'invite_via_link' => [
                    'label' => '그룹 링크로 초대',
                ],
                'exit_group' => [
                    'label' => '그룹 나가기',
                    'confirmation_message' => '이 그룹에서 나갈까요?',
                ],
            ],
            'messages' => [
                'edit_not_allowed' => '이 그룹을 수정할 권한이 없습니다.',
                'invalid_conversation_type_error' => '그룹 채팅에서만 사용할 수 있습니다.',
            ],
        ],

        'members' => [
            'heading' => [
                'label' => '멤버',
            ],
            'inputs' => [
                'search' => [
                    'label' => '검색',
                    'placeholder' => '멤버 검색',
                ],
            ],
            'labels' => [
                'members' => '멤버',
                'owner' => '소유자',
                'admin' => '관리자',
                'no_members_found' => '멤버를 찾을 수 없습니다',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => '나에게 메시지 보내기',
                ],
                'send_message_to_member' => [
                    'label' => ':member님에게 메시지 보내기',
                ],
                'dismiss_admin' => [
                    'label' => '관리자 권한 해제',
                    'confirmation_message' => ':member님의 관리자 권한을 해제할까요?',
                ],
                'make_admin' => [
                    'label' => '관리자로 지정',
                    'confirmation_message' => ':member님을 관리자로 지정할까요?',
                ],
                'remove_from_group' => [
                    'label' => '내보내기',
                    'confirmation_message' => ':member님을 이 그룹에서 내보낼까요?',
                ],
                'block_member' => [
                    'label' => '멤버 참여 차단',
                    'confirmation_message' => ':member님을 그룹에서 내보내고 다시 참여하지 못하도록 차단할까요?',
                ],
                'ban_member' => [
                    'label' => '멤버 참여 차단',
                    'confirmation_message' => ':member님을 그룹에서 내보내고 다시 참여하지 못하도록 차단할까요?',
                ],
                'past_members' => [
                    'label' => '이전 멤버',
                ],
                'blocked_members' => [
                    'label' => '참여가 차단된 멤버',
                ],
                'banned_members' => [
                    'label' => '참여가 차단된 멤버',
                ],
                'load_more' => [
                    'label' => '더 보기',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => '그룹 채팅에서만 사용할 수 있습니다.',
            ],
        ],

        'add_members' => [
            'heading' => [
                'label' => '멤버 추가',
            ],
            'inputs' => [
                'search' => [
                    'label' => '검색',
                    'placeholder' => '검색',
                ],
            ],
            'labels' => [],
            'actions' => [
                'save' => [
                    'label' => '저장',
                ],
                'invite_via_link' => [
                    'label' => '링크로 그룹에 초대',
                ],
            ],
            'messages' => [
                'invalid_conversation_type_error' => '그룹 채팅에서만 사용할 수 있습니다.',
                'members_limit_error' => '멤버 수는 :count명을 초과할 수 없습니다.',
                'member_already_exists' => '이미 그룹에 추가된 멤버입니다',
                'member_blocked' => '이 그룹 참여가 차단된 상태입니다',
                'group_add_privacy_denied' => ':member님은 다른 사람이 자신을 그룹에 추가하는 것을 허용하지 않습니다.',
                'group_add_contacts_only' => ':member님과 아직 채팅한 적이 없어 추가할 수 없습니다.',
                'group_add_contacts_only_invite' => ':member님과 아직 채팅한 적이 없어 추가할 수 없습니다. 그룹 초대 링크를 보내 주세요.',
                'contacts_only_hint' => '채팅한 적이 있는 사람만 추가할 수 있습니다.',
                'contacts_only_hint_invite' => '채팅한 적이 있는 사람만 추가할 수 있습니다. 다른 사람은 초대 링크로 참여할 수 있습니다.',
                'contacts_only_hint_after_create' => '채팅한 적이 있는 사람만 추가할 수 있습니다. 그룹을 만든 다음 다른 사람에게 초대 링크를 공유하세요.',
                'contacts_only_label' => '아직 채팅한 적 없음',
            ],
        ],

        'permissions' => [
            'heading' => [
                'label' => '권한',
            ],
            'inputs' => [
                'search' => [
                    'label' => '검색',
                    'placeholder' => '검색',
                ],
            ],
            'labels' => [
                'members_can' => '멤버 권한',
                'admins_can' => '관리자 권한',
            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => '그룹 정보 수정',
                    'helper_text' => '이름, 아이콘, 설명이 포함됩니다',
                ],
                'send_messages' => [
                    'label' => '메시지 보내기',
                ],
                'add_other_members' => [
                    'label' => '다른 멤버 추가',
                ],
                'invite_others_via_link' => [
                    'label' => '링크로 다른 사람 초대',
                    'helper_text' => '멤버가 그룹의 기본 초대 링크를 복사하고 보낼 수 있도록 허용합니다',
                ],
                'admin_approval' => [
                    'label' => '새 멤버 승인',
                    'helper_text' => '초대 링크로 참여하려면 관리자의 승인을 받도록 합니다',
                ],
            ],
            'messages' => [],
        ],

        'invite_link' => [
            'heading' => [
                'label' => '초대 링크',
            ],
            'labels' => [
                'description' => '계정이 있는 사람은 누구나 이 링크를 열고 그룹 설정에 따라 참여할 수 있습니다.',
                'primary_link' => '기본 링크',
                'admin_approval_enabled' => '이 그룹에 참여하려면 관리자의 승인이 필요합니다.',
                'admin_approval_disabled' => '이 그룹에 참여할 때 관리자의 승인이 필요하지 않습니다.',
                'primary_link_usage_empty' => '아직 참여한 사람이 없습니다',
                'primary_link_usage_limited' => ':limit회 중 :usages회 사용',
                'primary_link_usage_total' => '지금까지 :usages명 참여',
                'group_access' => '그룹 참여 설정',
                'group_access_requires_approval' => '이 링크로 참여하려면 관리자의 승인이 필요합니다.',
                'group_access_open' => '이 링크를 열면 바로 참여할 수 있습니다.',
                'join_requests' => '참여 요청',
                'join_requests_helper' => '이 그룹에 참여를 신청한 사람을 확인하세요.',
                'additional_links' => '추가 링크',
                'additional_links_helper' => '유효 기간과 사용 횟수를 별도로 설정한 초대 링크를 추가할 수 있습니다.',
                'additional_link_usage_limited' => ':limit회 중 :usages회 사용',
                'additional_link_usage_total' => ':usages회 사용',
                'additional_link_expires' => ':time 만료',
                'additional_link_never_expires' => '만료일 없음',
                'additional_links_empty' => '아직 추가 링크가 없습니다. 기간 한정 행사, 임시 초대 또는 비공개 가입 안내에 사용할 링크를 만들어 보세요.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => '그룹 권한',
                ],
                'send_via_chat' => [
                    'label' => '채팅으로 링크 보내기',
                ],
                'copy_link' => [
                    'label' => '링크 복사',
                ],
                'reset_link' => [
                    'label' => '링크 재설정',
                ],
                'create_new_link' => [
                    'label' => '새 링크 만들기',
                ],
                'load_more' => [
                    'label' => '더 보기',
                ],
            ],
            'messages' => [
                'copied_success' => '초대 링크를 복사했습니다.',
                'copy_prompt' => '이 링크 복사',
                'reset_success' => '그룹 초대 링크를 재설정했습니다.',
            ],
            'create' => [
                'heading' => [
                    'label' => '새 초대 링크',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => '링크 이름(선택 사항)',
                        'helper_text' => '관리자만 이 이름을 볼 수 있습니다.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => '링크 유효 기간',
                    ],
                    'usage' => [
                        'label' => '참여 인원 제한',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1시간',
                        '1_day' => '1일',
                        '1_week' => '1주',
                        'never' => '기한 없음',
                    ],
                    'usage' => [
                        'unlimited' => '무제한',
                    ],
                ],
                'labels' => [
                    'approval_notice' => '승인 여부는 그룹 참여 설정을 따릅니다. 공개 그룹에는 바로 참여할 수 있고, 비공개 그룹이나 승인이 필요한 그룹에는 참여 요청이 전송됩니다.',
                ],
                'actions' => [
                    'create' => [
                        'label' => '링크 만들기',
                    ],
                ],
                'messages' => [
                    'created_success' => '초대 링크를 만들었습니다.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => '초대 링크',
                ],
                'labels' => [
                    'link' => '링크',
                    'created_by' => '링크를 만든 사람',
                    'unknown' => '알 수 없음',
                    'uses' => '사용 횟수',
                    'limit' => '한도',
                    'unlimited' => '무제한',
                    'expires' => '만료일',
                    'never' => '기한 없음',
                    'keep_current' => '현재 값 유지: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => '링크 편집',
                    ],
                    'save' => [
                        'label' => '변경 사항 저장',
                    ],
                    'copy_link' => [
                        'label' => '링크 복사',
                    ],
                    'share_link' => [
                        'label' => '링크 공유',
                    ],
                    'revoke' => [
                        'label' => '링크 폐기',
                    ],
                ],
                'messages' => [
                    'updated_success' => '초대 링크를 수정했습니다.',
                    'limit_too_low' => '지금까지의 사용 횟수(:count)보다 큰 한도를 선택하세요.',
                    'copied_success' => '초대 링크를 복사했습니다.',
                    'copy_prompt' => '이 링크 복사',
                    'revoke_confirmation' => '이 초대 링크를 폐기할까요?',
                    'revoked_success' => '초대 링크를 폐기했습니다.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => '초대 링크 보내기',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => '사용자 검색',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => '보내기',
                    ],
                ],
                'messages' => [
                    'invite_message' => '초대 링크를 열고 ‘:group’에 참여하세요. :url',
                    'unavailable_left' => ':member님은 이 그룹에서 나갔습니다. 다시 참여하려면 본인이 직접 초대 링크를 열어야 합니다.',
                    'unavailable_removed' => ':member님은 이 그룹에서 강제로 퇴장한 상태이므로 그룹 초대 링크를 받을 수 없습니다.',
                    'unavailable_blocked' => ':member님은 이 그룹 참여가 차단되어 그룹 초대 링크를 받을 수 없습니다.',
                    'sent_success' => '채팅 :count개에 초대 링크를 보냈습니다.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => '그룹에 초대받았습니다',
                    'group_fallback' => '그룹',
                    'invite_title' => '그룹 채팅 초대',
                    'members_count' => '멤버 :count명',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => '취소',
                    ],
                    'continue' => [
                        'label' => '계속',
                    ],
                    'join_group' => [
                        'label' => '그룹 참여',
                    ],
                    'request_to_join' => [
                        'label' => '참여 요청',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => ':app에서 이 그룹에 초대받았습니다.',
                    'join_directly' => '이 초대 링크로 그룹에 바로 참여할 수 있습니다.',
                    'request_required' => '새 멤버가 이 그룹에 참여하려면 관리자의 승인이 필요합니다.',
                    'request_pending' => '참여 요청이 관리자의 승인을 기다리고 있습니다.',
                    'request_submitted' => '그룹 관리자에게 참여 요청을 보냈습니다.',
                    'join_blocked' => '지금은 이 초대 링크로 그룹에 참여할 수 없습니다.',
                ],
            ],
        ],

        'join' => [
            'requests' => [
                'heading' => [
                    'label' => '참여 요청',
                ],
                'labels' => [
                    'description' => '초대 링크를 통해 접수된 그룹 참여 요청을 확인하고 처리하세요.',
                    'review' => '검토',
                    'summary' => '건의 참여 요청',
                    'unknown_user' => '알 수 없는 사용자',
                    'requested_at' => ':time 요청',
                    'via_invite_link' => '초대 링크를 통해',
                    'empty_state' => '현재 대기 중인 참여 요청이 없습니다.',
                    'count' => '참여 요청 :count건',
                ],
                'actions' => [
                    'approve' => [
                        'label' => '그룹에 추가',
                    ],
                    'approve_all' => [
                        'label' => '모두 승인',
                        'confirmation_message' => '대기 중인 참여 요청을 모두 승인할까요?',
                    ],
                    'dismiss' => [
                        'label' => '거절',
                    ],
                    'dismiss_banner' => [
                        'label' => '참여 요청 배너 닫기',
                    ],
                    'dismiss_all' => [
                        'label' => '모두 거절',
                        'confirmation_message' => '대기 중인 참여 요청을 모두 거절할까요?',
                    ],
                    'load_more' => [
                        'label' => '더 보기',
                    ],
                ],
                'messages' => [
                    'not_approved' => '요청 :count건을 승인하지 못했습니다. 그룹 정원이 찼거나 초대 링크가 더 이상 유효하지 않습니다.',
                    'invite_inactive' => '이 초대 링크가 더 이상 유효하지 않아 요청을 승인할 수 없습니다.',
                    'approved_success' => '참여 요청을 승인했습니다.',
                    'approved_all_success' => '참여 요청 :count건을 승인했습니다.',
                    'dismissed_success' => '참여 요청을 거절했습니다.',
                    'dismissed_all_success' => '참여 요청 :count건을 거절했습니다.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => '그룹 참여',
                ],
                'labels' => [
                    'default_group_name' => '그룹',
                    'members_count' => '멤버 :count명',
                    'more_members' => '외 :count명',
                    'already_member' => '이미 이 그룹의 멤버입니다.',
                    'join_blocked' => '지금은 이 초대로 그룹에 참여할 수 없습니다.',
                    'pending_review' => '이미 참여 요청을 보냈으며 관리자의 검토를 기다리고 있습니다.',
                    'requires_approval' => '새 멤버가 이 그룹에 참여하려면 관리자의 승인이 필요합니다.',
                    'open_access' => '이 그룹에 바로 참여할 수 있습니다.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => '취소',
                    ],
                    'open_group' => [
                        'label' => '그룹 열기',
                    ],
                    'request_pending' => [
                        'label' => '승인 대기 중',
                    ],
                    'request_to_join' => [
                        'label' => '참여 요청',
                    ],
                    'join_group' => [
                        'label' => '그룹 참여',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => '이 초대 링크는 더 이상 유효하지 않습니다.',
                    'join_blocked' => '지금은 이 초대로 그룹에 참여할 수 없습니다.',
                    'pending_request' => '이미 참여 요청을 보냈으며 승인을 기다리고 있습니다.',
                    'request_sent' => '관리자에게 참여 요청을 보냈습니다.',
                ],
            ],
        ],

        'past_members' => [
            'heading' => [
                'label' => '이전 멤버',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '이전 멤버 검색',
                ],
            ],
            'labels' => [
                'no_results' => '이전 멤버를 찾을 수 없습니다',
                'reason_left' => '그룹에서 나감',
                'reason_removed' => '관리자가 내보냄',
                'reason_blocked' => '관리자가 참여를 차단함',
                'at' => ':time',
            ],
        ],

        'blocked_members' => [
            'heading' => [
                'label' => '참여가 차단된 멤버',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '참여가 차단된 멤버 검색',
                ],
            ],
            'labels' => [
                'no_results' => '참여가 차단된 멤버를 찾을 수 없습니다',
                'helper' => '차단을 해제하기 전에는 해당 멤버가 다시 참여할 수 없습니다.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => '참여 차단 해제',
                    'confirmation_message' => ':member님의 참여 차단을 해제할까요?',
                ],
            ],
            'messages' => [
                'unblocked_success' => '이제 :member님은 그룹 초대 링크로 다시 참여할 수 있습니다.',
            ],
        ],

        'banned_members' => [
            'heading' => [
                'label' => '참여가 차단된 멤버',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => '참여가 차단된 멤버 검색',
                ],
            ],
            'labels' => [
                'no_results' => '참여가 차단된 멤버를 찾을 수 없습니다',
                'helper' => '차단을 해제하기 전에는 해당 멤버가 다시 참여할 수 없습니다.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => '참여 차단 해제',
                    'confirmation_message' => ':member님의 참여 차단을 해제할까요?',
                ],
            ],
            'messages' => [
                'unbanned_success' => '이제 :member님은 그룹 초대 링크로 다시 참여할 수 있습니다.',
            ],
        ],
    ],

    'accessibility' => [
        'loading' => '불러오는 중…',
        'unread_count' => '읽지 않은 메시지 수',
        'unread_dot' => '읽지 않음 표시',
        'disappearing' => '사라지는 메시지',
        'close' => '닫기',
        'back' => '뒤로',
        'message' => '메시지',
        'chat_options' => '채팅 옵션',
        'more_options' => '추가 옵션',
        'new_chat' => '새 채팅',
        'home' => '홈',
        'emoji' => '이모지',
        'attach' => '첨부',
        'send' => '보내기',
        'send_like' => '좋아요 보내기',
        'remove_upload' => ':file 삭제',
        'cancel_reply' => '답장 취소',
        'play' => '재생',
        'pause' => '일시정지',
        'mute' => '음소거',
        'download' => ':file 다운로드',
        'add_media' => '사진 및 동영상 추가',
        'add_files' => '파일 추가',
        'group_photo' => '그룹 사진',
        'delete_photo' => '사진 삭제',
        'edit_group_name' => '그룹 이름 수정',
        'save_group_name' => '그룹 이름 저장',
        'edit_description' => '설명 수정',
        'save_description' => '설명 저장',
        'link_options' => '링크 옵션',
        'link_name' => '링크 이름',
        'remove_member' => ':member님 선택 해제',
        'member_actions' => ':member님 관련 메뉴',
        'search_conversations' => '채팅 검색',
    ],

    'recording' => [
        'delete_question' => '이 녹음·녹화를 삭제할까요?',
        'keep' => '유지',
        'voice_message' => '음성 메시지',
        'video_message' => '영상 메시지',
        'record_voice' => '음성 메시지 녹음',
        'record_video' => '영상 메시지 녹화',
        'recorder' => '녹화기',
        'starting' => '계속하려면 접근을 허용하세요…',
        'recording' => '녹화 중',
        'paused' => '일시정지됨',
        'sending' => '보내는 중…',
        'start' => '녹화 시작',
        'pause' => '일시정지',
        'resume' => '다시 시작',
        'stop' => '정지',
        'retake' => '다시 녹화',
        'delete' => '삭제',
        'send' => '보내기',
        'preview' => '보내기 전에 확인하세요',
        'live_preview' => '카메라 미리보기',
        'camera_label' => '카메라',
        'microphone_label' => '마이크',
        'camera' => '카메라 :number',
        'microphone' => '마이크 :number',
        'seek' => '탐색',
        'fullscreen' => '전체 화면',
        'audio_unsupported' => '브라우저에서 이 오디오를 재생할 수 없습니다.',
        'denied' => '카메라 또는 마이크 접근이 거부되었습니다. 브라우저 설정에서 허용하세요.',
        'no_device' => '사용할 수 있는 카메라나 마이크가 없습니다.',
        'unsupported' => '브라우저가 녹화를 지원하지 않습니다.',
        'insecure' => '녹화하려면 보안 연결(HTTPS)이 필요합니다.',
        'failed' => '녹화를 보내지 못했습니다. 다시 시도하세요.',
        'too_large' => '영상이 :size MB보다 큽니다.',
        'too_long' => '영상이 :seconds초보다 깁니다.',
        'unavailable' => '이 서버는 음성 또는 영상 메시지를 받을 수 없습니다.',
    ],

    'drop' => [
        'here' => '첨부하려면 여기에 파일을 놓으세요',
        'busy' => '현재 업로드가 끝날 때까지 기다리세요.',
        'unavailable' => '여기에는 파일을 첨부할 수 없습니다.',
    ],
    'important' => [
        'mark' => '중요로 표시',
        'unmark' => '표시 해제',
        'badge' => '중요',
        'title' => '중요 메시지',
        'empty' => '중요로 표시한 메시지가 여기에 나타납니다. 나만 볼 수 있습니다.',
        'more' => '더 보기',
    ],

    'pins' => [
        'title' => '고정된 메시지',
        'pin' => '고정',
        'unpin' => '고정 해제',
        'all' => '고정된 메시지',
        'close' => '닫기',
        'unpin_all' => '모두 고정 해제',
        'heading' => '이 메시지를 고정할까요?',
        'also_for' => ':name님에게도 고정',
        'cancel' => '취소',
        'you_pinned' => '메시지를 고정했습니다',
        'pinned_by' => ':name님이 메시지를 고정했습니다',
        'line' => '메시지를 고정함',
    ],

    'reactions' => [
        'more' => '반응 더 보기',
        'title' => '반응',
        'quick' => '두 번 탭 반응',
        'change' => '변경',
        'choose' => '두 번 탭할 때의 반응 선택',
        'off' => '끔',
        'close' => '닫기',
    ],

    'read_info' => [
        'today' => '읽음: 오늘 :time',
        'yesterday' => '읽음: 어제 :time',
        'on' => '읽음: :date :time',
        'read' => '읽음',
        'seen_by' => '확인한 사람: :count',
    ],

    'search' => [
        'title' => '메시지 검색',
        'placeholder' => '검색',
        'close' => '닫기',
        'older' => '이전 결과',
        'newer' => '다음 결과',
        'counter' => ':current / :total',
        'none' => '결과 없음',
        'from' => '보낸 사람',
        'members' => '멤버 검색',
        'anyone' => '모두',
        'calendar' => '날짜로 이동',
        'previous_month' => '이전 달',
        'next_month' => '다음 달',
        'list' => '목록으로 보기',
        'more' => '더 보기',
        'all' => '전체',
        'media' => '미디어',
        'files' => '파일',
        'links' => '링크',
        'music' => '음악',
        'voice' => '음성',
        'shared' => '공유 미디어',
        'date' => '날짜',
        'show_in_chat' => '채팅에서 보기',
        'download' => '다운로드',
        'file_name' => '파일 이름 검색',
        'hint' => '입력하여 메시지 검색',
    ],

    'calendar' => [
        'choose_month' => '월과 연도 선택',
        'previous_year' => '이전 해',
        'next_year' => '다음 해',
        'clear' => '날짜 지우기',
    ],

    'chat_menu' => [
        'no_reply' => '답장 필요 없음',
        'open' => '열기',
        'read' => '읽음으로 표시',
        'unread' => '읽지 않음으로 표시',
        'info' => '정보',
        'cancel' => '취소',
    ],

    'mute' => [
        'mute' => '알림 끄기',
        'unmute' => '알림 켜기',
        'muted' => '알림 꺼짐',
        'mentions' => '나를 언급하면 계속 알려 드립니다.',
        'hour' => '1시간 동안',
        'hours' => '8시간 동안',
        'week' => '1주 동안',
        'forever' => '다시 켤 때까지',
    ],

    'history' => [
        'unread' => '읽지 않은 메시지',
        'first_unread' => '첫 번째 읽지 않은 메시지',
        'latest' => '최신 메시지로 이동',
        'latest_new' => '최신 메시지로 이동(새 메시지 :count개)',
    ],

    'reorder' => [
        'earlier' => ':file 앞으로 이동',
        'later' => ':file 뒤로 이동',
        'moved' => ':file을(를) :total개 중 :position번째로 옮겼습니다',
    ],

    'next_unread' => [
        'pull' => '위로 당겨 다음 읽지 않은 채팅 열기',
        'release' => '손을 떼면 다음 채팅이 열립니다',
        'none' => '읽지 않은 채팅이 더 없습니다',
    ],

    'mentions' => [
        'label' => '멤버 멘션',
    ],
];
