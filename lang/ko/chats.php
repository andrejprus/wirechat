<?php

return [
    'labels' => [
        'draft' => '임시 저장',
        'heading' => '채팅',
        'no_conversations_yet' => '아직 채팅이 없습니다. 준비되면 새 채팅을 시작하세요.',
        'no_conversations_found' => '채팅을 찾을 수 없습니다.',
        'you' => '나',
        'attachment' => '첨부 파일',
        'now' => '방금',
        'load_more' => '더 보기',
    ],

    'inputs' => [
        'search' => [
            'label' => '채팅 검색',
            'placeholder' => '검색',
        ],
    ],

    'requests' => [
        'heading' => '메시지 요청',
        'actions' => [
            'open' => [
                'label' => '요청',
            ],
            'close' => [
                'label' => '요청 닫기',
            ],
        ],
        'labels' => [
            'description' => '받은 요청을 검토하고 보낸 요청의 상태를 확인하세요.',
            'incoming' => '받은 요청',
            'outgoing' => '보낸 요청',
            'pending' => '대기 중',
            'no_message' => '아직 메시지가 없습니다',
            'empty_state' => '현재 대기 중인 메시지 요청이 없습니다.',
            'incoming_empty_state' => '현재 받은 메시지 요청이 없습니다.',
            'outgoing_empty_state' => '아직 답변을 기다리는 메시지 요청이 없습니다.',
        ],
    ],

    'settings' => [
        'search' => [
            'placeholder' => '설정 검색',
            'empty' => '검색된 설정이 없습니다',
            'clear' => '검색어 지우기',
        ],
        'edit_profile' => '프로필 편집',
        'appearance' => [
            'heading' => '화면 모드',
            'system' => '시스템',
            'light' => '라이트',
            'dark' => '다크',
        ],
        'heading' => '설정',
        'actions' => [
            'open' => [
                'label' => '설정',
            ],
            'close' => [
                'label' => '설정 닫기',
            ],
            'back' => [
                'label' => '뒤로',
            ],
        ],
        'labels' => [
            'profile' => '프로필',
        ],
        'general' => [
            'heading' => '일반',
            'profile' => [
                'description' => ':app에서 사용하는 내 프로필입니다.',
            ],
        ],
        'options' => [
            'chat_list' => [
                'label' => '채팅 목록',
                'description' => '답장 안 한 채팅, 자동 보관',
            ],
            'notifications' => [
                'label' => '알림',
                'description' => '메시지, 그룹, 미리보기, 소리',
            ],
            'security_privacy' => [
                'label' => '보안 및 개인정보 보호',
                'description' => '그룹, 읽음 확인',
            ],
        ],
        'chat_list' => [
            'heading' => '채팅 목록',
            'waiting' => [
                'label' => '답장 안 한 채팅을 맨 위로',
                'description' => '마지막 메시지가 상대의 것이고 이 시간 동안 답장하지 않으면 채팅이 맨 위로 돌아옵니다. 그룹은 멘션, 인용, 답장 요청을 받은 경우만 해당됩니다.',
                'off' => '끔',
                '1h' => '1시간 후',
                '4h' => '4시간 후',
                '24h' => '24시간 후',
                '3d' => '3일 후',
            ],
            'archive' => [
                'label' => '비활성 채팅 보관',
                'description' => '새 메시지가 없는 채팅은 보관함으로 이동합니다. 읽지 않았거나 답장 안 한 채팅, 임시 저장, 저장한 메시지가 있는 채팅은 남습니다.',
                'off' => '끔',
                '7d' => '7일 후',
                '30d' => '30일 후',
                '3m' => '3개월 후',
                '6m' => '6개월 후',
            ],
        ],
        'notifications' => [
            'heading' => '알림',
            'description' => ':app에서 새 소식을 알리는 방법을 선택하세요.',
            'options' => [
                'enabled' => [
                    'label' => '알림 허용',
                    'description' => '새 메시지 알림을 표시합니다.',
                ],
                'messages' => [
                    'label' => '메시지',
                    'description' => '새 일대일 메시지가 오면 알려 드립니다.',
                ],
                'groups' => [
                    'label' => '그룹',
                    'description' => '그룹에 새 활동이 있으면 알려 드립니다.',
                ],
                'sound' => [
                    'label' => '소리',
                    'description' => '새 알림이 오면 소리와 진동으로 알려 드립니다.',
                ],
            ],
            'allow_browser' => '이 브라우저에서 알림 허용',
            'blocked_browser' => '알림이 차단되어 있습니다. 브라우저 설정에서 이 사이트의 알림을 허용하세요.',
            'install_to_notify' => '알림을 받으려면 이 앱을 홈 화면에 추가하고 거기에서 여세요.',
            'content' => [
                'label' => '알림에 표시할 내용',
                'description' => '잠금 화면에도 적용됩니다.',
                'name_text' => '이름과 메시지',
                'name' => '이름만',
                'count' => '메시지 수만',
                'generic' => '‘새 메시지’만',
                'hidden' => '잠금 화면에서 숨기기',
                'hidden_hint' => 'Android 앱은 잠금 화면에 표시하지 않으며, 휴대전화 브라우저는 알림을 표시하지 않습니다.',
                'new_messages' => '새 메시지: :count',
            ],
            'preview_disabled' => [
                'private_title' => '새 메시지',
                'private_body' => ':sender님이 나에게 메시지를 보냈습니다',
                'group_body' => ':sender님이 메시지를 보냈습니다',
            ],
        ],
        'security_privacy' => [
            'heading' => '보안 및 개인정보 보호',
            'description' => '다른 사용자가 나와 소통하는 방식에 관한 개인정보 보호 설정을 관리하세요.',
            'options' => [
                'groups' => [
                    'label' => '그룹',
                    'description' => '나를 그룹에 추가할 수 있는 사람을 설정하세요.',
                ],
            ],
            'groups' => [
                'heading' => '그룹',
                'options' => [
                    'add_me' => [
                        'label' => '다른 사람이 나를 그룹에 추가하도록 허용',
                        'description' => '이 설정을 끄면 :app에서 다른 사람이 그룹 멤버를 검색할 때 내가 표시되지 않으며 나를 그룹에 추가할 수도 없습니다.',
                    ],
                ],
            ],
            'read_receipts' => [
                'heading' => '읽음 확인',
                'options' => [
                    'share' => [
                        'label' => '마지막으로 읽은 시간 공유',
                        'description' => '이 설정을 끄면 :app에서 내가 마지막으로 채팅을 읽은 시간이 다른 사람에게 전송되지 않습니다. 내가 읽지 않은 메시지 수는 그대로 표시됩니다.',
                    ],
                ],
            ],
            'typing_indicator' => [
                'heading' => '입력 중 표시',
                'options' => [
                    'share' => [
                        'label' => '입력 중일 때 표시',
                        'description' => '끄면 입력, 녹음·녹화 또는 업로드 중이라는 사실이 다른 사람에게 보이지 않습니다. 다른 사람의 상태는 계속 볼 수 있습니다.',
                    ],
                ],
            ],
        ],
    ],

    'actions' => [
        'new_group' => [
            'label' => '새 그룹',
        ],
    ],

    'reply_marks' => [
        'badge' => '답장 필요',
        'mark' => '답장 요청',
        'unmark' => '답장 표시 해제',
        'owed' => '내 답장을 기다리는 중',
    ],

    'waiting' => [
        'marker' => '답장을 기다리는 중',
    ],
];
