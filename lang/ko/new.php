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
        'tabs' => [
            'label' => '검색 결과',
            'groups' => '그룹',
        ],

        'groups' => [
            'hint' => '이름을 입력해 그룹을 찾으세요.',
            'none_found' => '그룹을 찾을 수 없습니다',
            'public' => '공개',
            'full' => '이 그룹은 정원이 가득 찼습니다.',
            'unavailable' => '이 그룹은 더 이상 이용할 수 없습니다.',
        ],

        'actions' => [
            'new_group' => [
                'label' => '새 그룹',
            ],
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
        ],
    ],
];
