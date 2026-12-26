<?php

return [
    'chat' => [
        'labels' => [
            'heading' => '새 채팅',
            'you' => '나',
        ],
        'inputs' => [
            'search' => [
                'label' => '채팅 검색',
                'placeholder' => '검색',
            ],
        ],
        'actions' => [
            'new_group' => [
                'label' => '새 그룹',
            ],
        ],
        'messages' => [
            'empty_search_result' => '검색 조건에 맞는 사용자를 찾을 수 없습니다.',
        ],
    ],

    'group' => [
        'labels' => [
            'heading' => '새 채팅',
            'add_members' => '멤버 추가',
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
            'search' => [
                'label' => '검색',
                'placeholder' => '검색',
            ],
            'photo' => [
                'label' => '사진',
            ],
        ],
        'actions' => [
            'cancel' => [
                'label' => '취소',
            ],
            'next' => [
                'label' => '다음',
            ],
            'create' => [
                'label' => '만들기',
            ],
        ],
        'messages' => [
            'members_limit_error' => '멤버 수는 :count명을 초과할 수 없습니다.',
            'empty_search_result' => '검색 조건에 맞는 사용자를 찾을 수 없습니다.',
        ],
    ],
];
